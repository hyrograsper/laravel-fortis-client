<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

enum ApiErrorKind: string
{
    case Unauthenticated = 'unauthenticated';
    case Privilege = 'privilege';
    case NotFound = 'not_found';
    case Validation = 'validation';
    case RateLimited = 'rate_limited';
    case Client = 'client';
    case Server = 'server';
    case Unexpected = 'unexpected';

    public static function fromStatus(int $status): self
    {
        return match (true) {
            $status < 400 || $status > 599 => self::Unexpected,
            $status === 401 => self::Unauthenticated,
            $status === 403 => self::Privilege,
            $status === 404 => self::NotFound,
            $status === 422 => self::Validation,
            $status === 429 => self::RateLimited,
            $status >= 500 => self::Server,
            default => self::Client,
        };
    }
}
