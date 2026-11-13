<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use Hyrograsper\Fortis\Http\ConnectionFailure;
use Hyrograsper\Fortis\Http\RequestOutcome;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

final class FortisConnectionException extends RuntimeException
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly RequestOutcome $outcome,
        ConnectionException $previous,
    ) {
        parent::__construct("Could not reach the Fortis API ({$method} {$path}).", previous: $previous);
    }

    public static function during(string $method, string $path, ConnectionException $previous): self
    {
        return new self($method, $path, ConnectionFailure::outcome($previous), $previous);
    }
}
