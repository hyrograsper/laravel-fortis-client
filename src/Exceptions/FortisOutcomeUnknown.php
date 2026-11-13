<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A write may or may not have been processed by Fortis (a timeout after sending,
 * or a 5xx) and the client could not settle it. Reconcile before retrying, for
 * example with FindTransactionByApiId for a refund or GetTransaction for a capture.
 */
final class FortisOutcomeUnknown extends RuntimeException
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        Throwable $previous,
    ) {
        parent::__construct(
            "The outcome of Fortis API {$method} {$path} is unknown: it may or may not have been processed. Reconcile before retrying.",
            previous: $previous,
        );
    }
}
