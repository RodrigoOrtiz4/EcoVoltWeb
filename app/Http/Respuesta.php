<?php

declare(strict_types=1);

namespace App\Http;

/** Respuesta HTML, redirección, imagen (p. ej. la foto de un reporte, que llega de la API) o JSON para fetch. */
final class Respuesta
{
    private function __construct(
        private readonly int $estado,
        private readonly string $cuerpo,
        private readonly ?string $redireccion = null,
        private readonly ?string $tipoArchivo = null
    ) {
    }

    /** Solo para imágenes ya validadas; se envía sin que el navegador adivine el tipo. */
    public static function imagen(string $contenido, string $tipo): self
    {
        return new self(200, $contenido, null, $tipo);
    }

    /** Para peticiones con fetch (p. ej. subir la imagen de un bloque de una lección). */
    public static function json(array $datos, int $estado = 200): self
    {
        return new self($estado, (string) json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'application/json; charset=utf-8');
    }

    public static function html(string $cuerpo, int $estado = 200): self
    {
        return new self($estado, $cuerpo);
    }

    /** Redirección a otro sitio (solo direcciones fijas del código, p. ej. la de Google). */
    public static function externa(string $url): self
    {
        return new self(303, '', $url);
    }

    /** @param string $ruta ruta interna, p. ej. "/login" */
    public static function redirigir(string $ruta): self
    {
        return new self(303, '', url($ruta));
    }

    public function enviar(): void
    {
        http_response_code($this->estado);
        if ($this->redireccion !== null) {
            header('Location: ' . $this->redireccion);
            return;
        }
        if ($this->tipoArchivo !== null) {
            header('Content-Type: ' . $this->tipoArchivo);
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: ' . (str_starts_with($this->tipoArchivo, 'image/') ? 'private, max-age=3600' : 'no-store'));
            echo $this->cuerpo;
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        echo $this->cuerpo;
    }
}
