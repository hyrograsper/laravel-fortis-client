<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use RuntimeException;
use Throwable;

final class FortisConnectionException extends RuntimeException
{
    public static function during(string $method, string $path, Throwable $previous): self
    {
        return new self("Could not reach the Fortis API ({$method} {$path}).", previous: $previous);
    }
}
