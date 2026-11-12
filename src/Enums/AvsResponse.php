<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

use Hyrograsper\Fortis\Support\Scalar;

enum AvsResponse: string
{
    case Good = 'GOOD';
    case Bad = 'BAD';
    case Street = 'STREET';
    case Zip = 'ZIP';

    public static function tryFromNullable(mixed $value): ?self
    {
        $code = is_string($value) ? Scalar::string($value) : null;

        return $code === null ? null : self::tryFrom($code);
    }

    public function passes(): bool
    {
        return $this === self::Good;
    }

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Street or zip are both good (if provided)',
            self::Bad => 'Both street and zip do not match',
            self::Street => 'Street does not match',
            self::Zip => 'Zip does not match',
        };
    }
}
