<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

use Hyrograsper\Fortis\Support\Scalar;

enum StatusCode: int
{
    case Approved = 101;
    case AuthOnly = 102;
    case Refunded = 111;
    case Settled = 191;
    case Voided = 201;
    case Declined = 301;
    case ChargeBack = 331;

    public static function tryFromNullable(mixed $value): ?self
    {
        $code = Scalar::integer($value);

        return $code === null ? null : self::tryFrom($code);
    }

    public function isSuccessful(): bool
    {
        return in_array($this, [self::Approved, self::AuthOnly, self::Settled], true);
    }

    public function isCaptured(): bool
    {
        return in_array($this, [self::Approved, self::Settled], true);
    }
}
