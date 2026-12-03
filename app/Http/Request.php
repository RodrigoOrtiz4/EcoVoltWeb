<?php

declare(strict_types=1);

namespace App\Http;

use App\Support\Config;

/**
 * Solicitud del navegador. Calcula la carpeta base donde vive la web
 * (p. ej. "/EcoVolt/web") para que funcione en cualquier ruta de Apache.
 */
final class Request
{
    private static ?string $base = null;

    /** @var array<string, string> */
    private array $parametros = [];

    private function __construct(
        public readonly string $metodo,
        public readonly string $ruta,
        private readonly array $consulta,
        private readonly array $formulario,
        public readonly string $ip
    ) {
    }

    public static function desdeGlobales(): self
    {
        $ruta = rawurldecode(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $base = self::base();
        if ($base !== '' && str_starts_with($ruta, $base)) {
            $ruta = substr($ruta, strlen($base));
        }
        $ruta = '/' . trim($ruta, '/');

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $ruta,
            $_GET,
            $_POST,
            self::ipNavegador()
        );
    }

    /**
     * IP del navegador. Detrás del proxy de un hosting (Railway) REMOTE_ADDR es la del proxy:
     * con ENCABEZADO_IP=X-Real-IP se toma de ese encabezado, que el proxy escribe.
     */
    private static function ipNavegador(): string
    {
        $remota = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $encabezado = Config::texto('ENCABEZADO_IP', '');
        if ($encabezado === '') {
            return $remota;
        }
        $valor = trim((string) ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $encabezado))] ?? ''));
        return filter_var($valor, FILTER_VALIDATE_IP) !== false ? $valor : $remota;
    }

    /** Carpeta base sin codificar, p. ej. "/EcoVolt/web" (SCRIPT_NAME = base/public/index.php). */
    public static function base(): string
    {
        if (self::$base === null) {
            $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
            $base = dirname($script, 2);
            $base = str_replace('\\', '/', $base); // en Windows dirname('/index.php', 2) da "\"
            self::$base = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');
        }
        return self::$base;
    }

    public function esPost(): bool
    {
        return $this->metodo === 'POST';
    }

    public function consulta(string $clave, string $porDefecto = ''): string
    {
        $valor = $this->consulta[$clave] ?? $porDefecto;
        return is_string($valor) ? trim($valor) : $porDefecto;
    }

    public function entrada(string $clave, string $porDefecto = ''): string
    {
        $valor = $this->formulario[$clave] ?? $porDefecto;
        return is_string($valor) ? $valor : $porDefecto;
    }

    /**
     * Campo que llega como lista (name="grupos[]"); solo valores de texto.
     *
     * @return list<string>
     */
    public function entradaLista(string $clave): array
    {
        $valor = $this->formulario[$clave] ?? [];
        return is_array($valor) ? array_values(array_filter($valor, 'is_string')) : [];
    }

    /**
     * Varios campos del formulario a la vez (sin recortar contraseñas).
     *
     * @param list<string> $campos
     * @return array<string, string>
     */
    public function soloEntradas(array $campos): array
    {
        $datos = [];
        foreach ($campos as $campo) {
            $datos[$campo] = $this->entrada($campo);
        }
        return $datos;
    }

    /** @param array<string, string> $parametros */
    public function conParametros(array $parametros): self
    {
        $copia = clone $this;
        $copia->parametros = $parametros;
        return $copia;
    }

    public function parametro(string $nombre): string
    {
        $valor = $this->parametros[$nombre] ?? '';
        return is_string($valor) ? $valor : '';
    }

    public function parametroEntero(string $nombre): int
    {
        $valor = $this->parametros[$nombre] ?? '';
        return ctype_digit($valor) ? (int) $valor : 0;
    }
}
