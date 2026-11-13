<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Config;

final readonly class RetryPolicy
{
    /**
     * @param  list<int>  $statusCodes
     */
    public function __construct(
        public int $attempts,
        public int $delayMilliseconds,
        public bool $exponentialBackoff,
        public int $maxDelayMilliseconds,
        public bool $onConnectionError,
        public array $statusCodes,
        public WriteRetryMode $writes,
    ) {}

    public static function fromReader(ConfigReader $reader): self
    {
        return new self(
            attempts: $reader->integer('attempts', 1),
            delayMilliseconds: $reader->integer('delay', 0),
            exponentialBackoff: $reader->boolean('exponential_backoff'),
            maxDelayMilliseconds: $reader->integer('max_delay', 0),
            onConnectionError: $reader->boolean('on_connection_error'),
            statusCodes: $reader->statusCodes('on_status_codes'),
            writes: $reader->choice('writes', WriteRetryMode::Safe),
        );
    }

    public function delayForAttempt(int $attempt): int
    {
        if (! $this->exponentialBackoff) {
            return $this->delayMilliseconds;
        }

        return min($this->delayMilliseconds * $attempt, $this->maxDelayMilliseconds);
    }

    public function retriesStatus(int $status): bool
    {
        return in_array($status, $this->statusCodes, true);
    }
}
