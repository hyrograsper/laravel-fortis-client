<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

use Hyrograsper\Fortis\Support\Scalar;

enum CvvResponse: string
{
    case Match = 'M';
    case NoMatch = 'N';
    case NotProcessed = 'P';
    case Unreadable = 'S';
    case IssuerNotParticipating = 'U';
    case NoResponse = 'X';

    public static function tryFromNullable(mixed $value): ?self
    {
        $code = is_string($value) ? Scalar::string($value) : null;

        return $code === null ? null : self::tryFrom($code);
    }

    public function failed(): bool
    {
        return $this === self::NoMatch;
    }

    public function label(): string
    {
        return match ($this) {
            self::Match => 'Match',
            self::NoMatch => 'No Match',
            self::NotProcessed => 'Not Processed',
            self::Unreadable => 'Unreadable',
            self::IssuerNotParticipating => 'Unknown, Issuer does not participate',
            self::NoResponse => 'Service Provider did not respond',
        };
    }
}
