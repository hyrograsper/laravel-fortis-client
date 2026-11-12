<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Support;

use InvalidArgumentException;

final class Amount
{
    public static function atLeast(int $amount, int $minimum): int
    {
        if ($amount < $minimum) {
            throw new InvalidArgumentException("The Fortis amount must be at least {$minimum}.");
        }

        return $amount;
    }
}
