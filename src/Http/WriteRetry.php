<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

use Closure;
use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Config\WriteRetryMode;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisConnectionException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Illuminate\Support\Sleep;

/**
 * Sends a write and resends it only when that is provably safe:
 * - Fortis did not process the failed attempt (429, refused before sending); or
 * - the outcome is unknown (timeout after sending, 5xx) and the operation can
 *   detect a replay, in which case a definitive rejection of a resend is handed
 *   to $resolveReplay, which looks up what the earlier attempt did.
 *
 * Once any attempt may have been processed, a failure that cannot be settled is
 * thrown as FortisOutcomeUnknown.
 */
final readonly class WriteRetry
{
    public function __construct(private FortisConfig $config) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $send
     * @param  ?Closure(FortisApiException): ?TResult  $resolveReplay  null when the operation cannot detect replays
     * @return TResult
     */
    public function run(string $method, string $path, Closure $send, ?Closure $resolveReplay = null): mixed
    {
        $maybeProcessed = false;

        for ($attempt = 1; ; $attempt++) {
            try {
                return $send();
            } catch (FortisApiException $exception) {
                $failure = $exception;
                $outcome = $exception->outcome();

                if ($outcome === RequestOutcome::Rejected) {
                    return $this->rejected($method, $path, $exception, $maybeProcessed ? $resolveReplay : null);
                }
            } catch (FortisConnectionException $exception) {
                $failure = $exception;
                $outcome = $exception->outcome;
            }

            $maybeProcessed = $maybeProcessed || $outcome === RequestOutcome::Unknown;

            if (! $this->mayResend($failure, $outcome, $attempt, $resolveReplay instanceof Closure)) {
                throw $maybeProcessed ? new FortisOutcomeUnknown($method, $path, $failure) : $failure;
            }

            Sleep::for($this->config->retry->delayForAttempt($attempt))->milliseconds();
        }
    }

    /**
     * @template TResult
     *
     * @param  ?Closure(FortisApiException): ?TResult  $resolveReplay
     * @return TResult
     */
    private function rejected(string $method, string $path, FortisApiException $rejection, ?Closure $resolveReplay): mixed
    {
        if (! $resolveReplay instanceof Closure) {
            throw $rejection;
        }

        try {
            $resolved = $resolveReplay($rejection);
        } catch (FortisApiException|FortisConnectionException $lookupFailure) {
            throw new FortisOutcomeUnknown($method, $path, $lookupFailure);
        }

        return $resolved ?? throw $rejection;
    }

    private function mayResend(
        FortisApiException|FortisConnectionException $failure,
        RequestOutcome $outcome,
        int $attempt,
        bool $detectsReplays,
    ): bool {
        $policy = $this->config->retry;

        if ($policy->writes === WriteRetryMode::Off) {
            return false;
        }

        if ($attempt >= $policy->attempts) {
            return false;
        }

        if ($outcome === RequestOutcome::Unknown && ! $detectsReplays) {
            return false;
        }

        if ($failure instanceof FortisConnectionException) {
            return $policy->onConnectionError;
        }

        return $policy->retriesStatus($failure->status);
    }
}
