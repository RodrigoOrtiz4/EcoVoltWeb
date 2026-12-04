<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Http\SesionExpirada;

/**
 * Cliente HTTP hacia la API REST (RI-006): la web NUNCA toca la base de datos.
 *
 * Envía el token de la sesión y la IP real del navegador (X-Forwarded-For)
 * para que el bloqueo por intentos de la API funcione por persona.
 */
final class ApiClient
{
    /**
     * Rutas en las que la API manda un correo antes de responder (solicitudes, aceptar o rechazar,
     * código de recuperación, Google vinculado). Con Gmail eso puede tardar varios segundos, así
     * que a estas se les espera más para no mostrar un error cuando la acción sí se hizo.
     */
    private const RUTAS_CON_CORREO = '#^/(cuentas/(google/)?solicitudes|usuarios/\d+/(aceptar|rechazar)|auth/codigo-recuperacion|auth/google(/vincular)?)$#';

    /** Restaurar un respaldo copia y reemplaza todos los datos de la institución: puede tardar minutos. */
    private const RUTAS_LARGAS = '#^/respaldos/[a-z0-9_-]+/restaurar$#';

    private readonly string $base;
    private readonly int $tiempoEspera;

    /** En esta petición alguna llamada no obtuvo respuesta de la API (caída o respuesta inválida). */
    private static bool $sinServidor = false;

    /** Las listas usan esto para no decir "Aún no tienes…" cuando en realidad no se pudieron cargar. */
    public static function sinServidor(): bool
    {
        return self::$sinServidor;
    }

    public function __construct(private readonly string $ipCliente)
    {
        $this->base = rtrim(Config::texto('API_URL'), '/');
        $this->tiempoEspera = Config::entero('API_TIEMPO_ESPERA', 5);
    }

    public function get(string $ruta, array $consulta = []): ApiRespuesta
    {
        $consulta = array_filter($consulta, static fn ($v): bool => $v !== null && $v !== '');
        return $this->llamar('GET', $ruta . ($consulta !== [] ? '?' . http_build_query($consulta) : ''));
    }

    public function post(string $ruta, array $cuerpo = []): ApiRespuesta
    {
        return $this->llamar('POST', $ruta, $cuerpo);
    }

    public function put(string $ruta, array $cuerpo = []): ApiRespuesta
    {
        return $this->llamar('PUT', $ruta, $cuerpo);
    }

    public function delete(string $ruta): ApiRespuesta
    {
        return $this->llamar('DELETE', $ruta);
    }

    /**
     * Descarga un archivo privado de la API (p. ej. la foto de un reporte).
     *
     * @return array{contenido: string, tipo: string}|null null si no existe o no hay permiso
     */
    public function archivo(string $ruta): ?array
    {
        $encabezados = $this->encabezadosProxy();
        $token = Sesion::token();
        if ($token !== null) {
            $encabezados[] = 'Authorization: Bearer ' . $token;
        }
        $ch = curl_init($this->base . $ruta);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => $this->tiempoEspera,
            CURLOPT_HTTPHEADER     => $encabezados,
        ]);
        $contenido = curl_exec($ch);
        $estado = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $tipo = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($estado !== 200 || !is_string($contenido)) {
            return null;
        }
        return ['contenido' => $contenido, 'tipo' => $tipo];
    }

    /**
     * IP real del navegador. Si la web está en otro servidor que la API, la clave CLAVE_PROXY
     * (la misma que en api/.env) hace que la API le crea; en el mismo servidor basta 127.0.0.1.
     *
     * @return list<string>
     */
    private function encabezadosProxy(): array
    {
        $encabezados = ['X-Forwarded-For: ' . $this->ipCliente];
        $clave = Config::texto('CLAVE_PROXY', '');
        if ($clave !== '') {
            $encabezados[] = 'X-Clave-Proxy: ' . $clave;
        }
        return $encabezados;
    }

    /** @throws SesionExpirada si la API rechaza el token de una sesión abierta */
    private function llamar(string $metodo, string $ruta, ?array $cuerpo = null): ApiRespuesta
    {
        $encabezados = ['Accept: application/json', ...$this->encabezadosProxy()];
        $token = Sesion::token();
        if ($token !== null) {
            $encabezados[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($this->base . $ruta);
        $opciones = [
            CURLOPT_CUSTOMREQUEST  => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => match (true) {
                preg_match(self::RUTAS_LARGAS, $ruta) === 1     => max($this->tiempoEspera, 320),
                preg_match(self::RUTAS_CON_CORREO, $ruta) === 1 => max($this->tiempoEspera, 30),
                default                                         => $this->tiempoEspera,
            },
        ];
        if ($cuerpo !== null) {
            $encabezados[] = 'Content-Type: application/json';
            $opciones[CURLOPT_POSTFIELDS] = json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
        }
        $opciones[CURLOPT_HTTPHEADER] = $encabezados;
        curl_setopt_array($ch, $opciones);

        $crudo = curl_exec($ch);
        $estado = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($crudo === false || $estado === 0) {
            self::$sinServidor = true;
            return new ApiRespuesta(false, 0, null, 'SERVIDOR_NO_DISPONIBLE', texto('mensaje', 'servidor_no_disponible'));
        }

        $json = json_decode((string) $crudo, true);
        if (!is_array($json) || !array_key_exists('ok', $json)) {
            if ($estado === 204) {
                return new ApiRespuesta(true, 204, null);
            }
            self::$sinServidor = true;
            return new ApiRespuesta(false, $estado, null, 'RESPUESTA_INVALIDA',
                'El servidor respondió algo inesperado. Intenta de nuevo; si continúa, avisa al administrador.');
        }

        if ($json['ok'] === true) {
            return new ApiRespuesta(true, $estado, $json['datos'] ?? null);
        }

        $error = $json['error'] ?? [];
        if ($estado === 401 && $token !== null && ($error['codigo'] ?? '') === 'NO_AUTENTICADO') {
            throw new SesionExpirada();
        }
        return new ApiRespuesta(
            false,
            $estado,
            null,
            (string) ($error['codigo'] ?? 'ERROR'),
            (string) ($error['mensaje'] ?? 'Ocurrió un error. Intenta de nuevo.'),
            is_array($error['campos'] ?? null) ? $error['campos'] : []
        );
    }
}
