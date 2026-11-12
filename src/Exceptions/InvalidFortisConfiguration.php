<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use InvalidArgumentException;

final class InvalidFortisConfiguration extends InvalidArgumentException
{
    public static function missing(string $key): self
    {
        return new self("The Fortis configuration value [fortis.{$key}] is required.");
    }

    public static function invalid(string $key, string $expectation): self
    {
        return new self("The Fortis configuration value [fortis.{$key}] must be {$expectation}.");
    }
}
