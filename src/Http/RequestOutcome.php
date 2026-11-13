<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

/**
 * What a failed request tells us about whether Fortis acted on it.
 */
enum RequestOutcome: string
{
    /** Fortis did not act on the request (refused before sending, or rate limited). Safe to send again. */
    case NotProcessed = 'not_processed';

    /** The request may or may not have been processed (timeout after sending, 5xx). */
    case Unknown = 'unknown';

    /** Fortis answered with a definitive error. Sending it again will not help. */
    case Rejected = 'rejected';

    public static function fromStatus(int $status): self
    {
        if ($status === 429) {
            return self::NotProcessed;
        }

        if ($status >= 500) {
            return self::Unknown;
        }

        return self::Rejected;
    }
}
