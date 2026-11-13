<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Support;

use InvalidArgumentException;

/**
 * A caller-chosen transaction_api_id. Fortis keeps it unique per location, which
 * makes a replayed refund detectable.
 */
final class TransactionApiId
{
    public static function validate(string $value): string
    {
        if (preg_match('/\A[A-Za-z0-9._-]{1,36}\z/', $value) !== 1) {
            throw new InvalidArgumentException('The Fortis transaction_api_id must be 1 to 36 letters, digits, ".", "_" or "-".');
        }

        return $value;
    }
}
