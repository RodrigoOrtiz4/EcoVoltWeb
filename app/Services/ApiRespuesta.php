<?php

declare(strict_types=1);

namespace App\Services;

/** Resultado de una llamada a la API, con la forma { ok, datos } / { ok, error }. */
final class ApiRespuesta
{
    /** @param array<string, string> $campos */
    public function __construct(
        public readonly bool $ok,
        public readonly int $estado,
        public readonly mixed $datos,
        public readonly ?string $codigo = null,
        public readonly ?string $mensaje = null,
        public readonly array $campos = []
    ) {
    }
}
