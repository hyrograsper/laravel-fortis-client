<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Http\ConnectionFailure;
use Hyrograsper\Fortis\Http\RequestOutcome;
use Illuminate\Http\Client\ConnectionException;

it('reads the errno from the cURL message and maps pre-send failures to not processed', function (int $errno): void {
    $exception = fortisConnectionFailure($errno);

    expect(ConnectionFailure::errno($exception))->toBe($errno)
        ->and(ConnectionFailure::outcome($exception))->toBe(RequestOutcome::NotProcessed);
})->with([5, 6, 7, 35, 51, 60, 83, 90, 91, 96, 97, 98, 101]);

it('maps a timeout and mid-transfer failures to an unknown outcome', function (int $errno): void {
    expect(ConnectionFailure::outcome(fortisConnectionFailure($errno)))->toBe(RequestOutcome::Unknown);
})->with([
    'operation timed out' => [28],
    'got nothing' => [52],
    'send error' => [55],
    'receive error' => [56],
    'http2 stream' => [92],
    'unlisted' => [8],
]);

it('treats a failure without an errno as an unknown outcome', function (string $message): void {
    $exception = new ConnectionException($message);

    expect(ConnectionFailure::errno($exception))->toBeNull()
        ->and(ConnectionFailure::outcome($exception))->toBe(RequestOutcome::Unknown);
})->with([
    'no errno' => ['Connection refused'],
    'errno not at the start' => ['Proxy said: cURL error 7: refused'],
    'no colon' => ['cURL error 7 refused'],
]);

/*
 * Guzzle 7 exceptions expose getHandlerContext(); the stubs are plain exceptions so the
 * test does not depend on the installed Guzzle major.
 */
it('prefers the errno from a Guzzle 7 handler context', function (): void {
    $guzzle7 = new class('cURL error 28: timed out') extends RuntimeException
    {
        /**
         * @return array<string, mixed>
         */
        public function getHandlerContext(): array
        {
            return ['errno' => 7];
        }
    };

    $exception = new ConnectionException('cURL error 28: timed out', 0, $guzzle7);

    expect(ConnectionFailure::errno($exception))->toBe(7)
        ->and(ConnectionFailure::outcome($exception))->toBe(RequestOutcome::NotProcessed);
});

it('falls back to the message when the handler context has no integer errno', function (mixed $context): void {
    $guzzle7 = new class('cURL error 6: no host') extends RuntimeException
    {
        public mixed $context = null;

        public function getHandlerContext(): mixed
        {
            return $this->context;
        }
    };
    $guzzle7->context = $context;

    expect(ConnectionFailure::errno(new ConnectionException('cURL error 6: no host', 0, $guzzle7)))->toBe(6);
})->with([
    'missing errno' => [[]],
    'string errno' => [['errno' => '28']],
    'not an array' => ['errno 28'],
]);
