<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

use InvalidArgumentException;

final class Path
{
    public static function segment(string $value, string $name): string
    {
        if (mb_trim($value) === '') {
            throw new InvalidArgumentException("The Fortis {$name} must not be empty.");
        }

        return rawurlencode($value);
    }
}
