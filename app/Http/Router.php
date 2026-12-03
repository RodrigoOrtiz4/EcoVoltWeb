<?php

declare(strict_types=1);

namespace App\Http;

use App\Services\Csrf;
use App\Services\Sesion;

/**
 * Enrutador de la web con control de acceso en cada página (Guía 9.8).
 *
 * Tipos de acceso:
 *   'publico'  -> cualquiera
 *   'invitado' -> solo sin sesión (login, recuperar...); con sesión redirige a /inicio
 *   list<rol>  -> sesión abierta y uno de esos roles
 */
final class Router
{
    /** @var list<array{metodo: string, regex: string, destino: array{0: class-string, 1: string}, acceso: string|array}> */
    private array $rutas = [];

    /** @param string|list<string> $acceso */
    public function get(string $patron, array $destino, string|array $acceso): void
    {
        $this->agregar('GET', $patron, $destino, $acceso);
    }

    /** @param string|list<string> $acceso */
    public function post(string $patron, array $destino, string|array $acceso): void
    {
        $this->agregar('POST', $patron, $destino, $acceso);
    }

    private function agregar(string $metodo, string $patron, array $destino, string|array $acceso): void
    {
        // Los parámetros son números, salvo {archivo}: un nombre de archivo (p. ej. la imagen de una lección).
        $regex = '#^' . preg_replace_callback('#\{([a-zA-Z]+)\}#', static fn (array $m): string => $m[1] === 'archivo'
            ? '(?P<archivo>[A-Za-z0-9_-]+\.[a-z0-9]+)' : '(?P<' . $m[1] . '>[0-9]+)', $patron) . '$#';
        $this->rutas[] = compact('metodo', 'regex', 'destino', 'acceso');
    }

    public function despachar(Request $request): Respuesta
    {
        $existeOtroMetodo = false;
        foreach ($this->rutas as $ruta) {
            if (!preg_match($ruta['regex'], $request->ruta, $m)) {
                continue;
            }
            if ($ruta['metodo'] !== $request->metodo) {
                $existeOtroMetodo = true;
                continue;
            }

            $bloqueo = $this->verificarAcceso($request, $ruta['acceso']);
            if ($bloqueo !== null) {
                return $bloqueo;
            }
            if ($request->esPost() && !Csrf::valido($_POST['_csrf'] ?? null)) {
                Sesion::flash('amber', texto('mensaje', 'formulario_caducado'));
                return Respuesta::redirigir($request->ruta);
            }

            $request = $request->conParametros(array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
            [$clase, $metodo] = $ruta['destino'];
            return (new $clase($request))->{$metodo}($request);
        }

        if ($existeOtroMetodo) {
            // Ruta que solo acepta POST abierta con GET (p. ej. al recargar tras un error): volver al inicio.
            return Respuesta::redirigir('/');
        }
        return Errores::pagina(404);
    }

    private function verificarAcceso(Request $request, string|array $acceso): ?Respuesta
    {
        if ($acceso === 'publico') {
            return null;
        }
        if ($acceso === 'invitado') {
            return Sesion::autenticado() ? Respuesta::redirigir('/inicio') : null;
        }

        if (!Sesion::autenticado()) {
            return Respuesta::redirigir('/login');
        }
        if (!in_array(Sesion::rol(), $acceso, true)) {
            return Errores::pagina(403);
        }
        return null;
    }
}
