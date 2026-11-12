<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Support;

final class Scalar
{
    public static function integer(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = mb_trim($value);

        if (preg_match('/^-?\d+$/', $value) !== 1) {
            return null;
        }

        return (int) $value;
    }

    public static function string(mixed $value): ?string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        return mb_trim($value) === '' ? null : $value;
    }
}
