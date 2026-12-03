<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Http\Request;

/**
 * Inicio de sesión con Google en la web: flujo de "código de autorización" con PKCE,
 * todo del lado del servidor (no se carga ningún script de Google en el navegador).
 *
 *   1. /auth/google           guarda state, nonce y verificador en la sesión y manda a Google.
 *   2. Google regresa a /auth/google/regreso?code=...&state=...
 *   3. Aquí se canjea el código por el ID token (con el secreto del cliente web).
 *   4. El ID token se manda a la API, que es quien lo verifica y abre la sesión.
 */
final class GoogleOAuth
{
    private const URL_AUTORIZACION = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const URL_TOKEN = 'https://oauth2.googleapis.com/token';

    private function __construct()
    {
    }

    public static function configurado(): bool
    {
        return Config::texto('GOOGLE_CLIENTE_WEB', '') !== '' && Config::texto('GOOGLE_SECRETO_WEB', '') !== '';
    }

    /** Dirección absoluta a la que regresa Google; debe estar registrada tal cual en Google Cloud. */
    public static function urlRegreso(): string
    {
        $configurada = Config::texto('GOOGLE_URL_REGRESO', '');
        if ($configurada !== '') {
            return $configurada;
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('/auth/google/regreso');
    }

    /**
     * Prepara el viaje a Google. `$para`: "entrar", "vincular" o "solicitar" (cuenta nueva).
     * @return string dirección de Google a la que se redirige
     */
    public static function iniciar(string $para): string
    {
        $verificador = self::aleatorio(48);
        $datos = ['state' => self::aleatorio(24), 'nonce' => self::aleatorio(24), 'verificador' => $verificador, 'para' => $para, 'creado' => time()];
        Sesion::guardar('google', $datos);

        return self::URL_AUTORIZACION . '?' . http_build_query([
            'client_id'             => Config::texto('GOOGLE_CLIENTE_WEB'),
            'redirect_uri'          => self::urlRegreso(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $datos['state'],
            'nonce'                 => $datos['nonce'],
            'code_challenge'        => rtrim(strtr(base64_encode(hash('sha256', $verificador, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt'                => 'select_account',
        ]);
    }

    /**
     * Revisa el regreso de Google y canjea el código.
     * @return array{idToken: string, nonce: string, para: string}|string datos, o el mensaje de error
     */
    public static function terminar(Request $request): array|string
    {
        $guardado = Sesion::leer('google');
        Sesion::olvidar('google');
        $state = $request->consulta('state');
        if (!is_array($guardado) || $state === '' || !hash_equals($guardado['state'], $state) || time() - $guardado['creado'] > 600) {
            return 'El inicio con Google tardó demasiado o no es válido. Intenta de nuevo.';
        }
        if ($request->consulta('error') !== '') {
            return $request->consulta('error') === 'access_denied'
                ? 'Cancelaste el inicio con Google.'
                : 'Google no pudo completar el inicio de sesión. Intenta de nuevo.';
        }

        $curl = curl_init(self::URL_TOKEN);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $request->consulta('code'),
                'client_id'     => Config::texto('GOOGLE_CLIENTE_WEB'),
                'client_secret' => Config::texto('GOOGLE_SECRETO_WEB'),
                'redirect_uri'  => self::urlRegreso(),
                'grant_type'    => 'authorization_code',
                'code_verifier' => $guardado['verificador'],
            ]),
        ]);
        $respuesta = json_decode((string) curl_exec($curl), true);
        curl_close($curl);
        if (!is_array($respuesta) || !is_string($respuesta['id_token'] ?? null)) {
            return 'No pudimos comunicarnos con Google. Intenta de nuevo o entra con tu contraseña.';
        }
        return ['idToken' => $respuesta['id_token'], 'nonce' => $guardado['nonce'], 'para' => $guardado['para']];
    }

    /**
     * Nombre y correo que trae el ID token, solo para llenar el formulario de solicitud.
     * No se confía en ellos: la API vuelve a verificar el token al enviar la solicitud.
     *
     * @return array{correo: string, nombre: string, apellido: string}
     */
    public static function datosDe(string $idToken): array
    {
        $partes = explode('.', $idToken);
        $datos = json_decode((string) base64_decode(strtr($partes[1] ?? '', '-_', '+/')), true);
        $datos = is_array($datos) ? $datos : [];
        $corto = static fn (mixed $t): string => mb_substr(trim(is_string($t) ? $t : ''), 0, 30);
        return [
            'correo'   => mb_strtolower(is_string($datos['email'] ?? null) ? $datos['email'] : ''),
            'nombre'   => $corto($datos['given_name'] ?? ($datos['name'] ?? '')),
            'apellido' => $corto($datos['family_name'] ?? ''),
        ];
    }

    private static function aleatorio(int $bytes): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }
}
