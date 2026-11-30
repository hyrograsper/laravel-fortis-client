<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use UnexpectedValueException;

final class InvalidFortisResponse extends UnexpectedValueException
{
    public static function notAnObject(string $method, string $path): self
    {
        return new self("The Fortis API response to {$method} {$path} is not a JSON object.");
    }

    public static function missingField(string $field): self
    {
        return new self("The Fortis API response is missing the field [{$field}].");
    }

    public static function voidNotConfirmed(string $transactionId): self
    {
        return new self("The Fortis API response did not confirm the void of transaction [{$transactionId}].");
    }
}
