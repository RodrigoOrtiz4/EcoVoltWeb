<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

/** La API rechazó el token: se cierra la sesión web y se vuelve al login. */
final class SesionExpirada extends RuntimeException
{
}
