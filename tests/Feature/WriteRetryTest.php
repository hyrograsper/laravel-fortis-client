<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Exceptions\ApiErrorKind;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisConnectionException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Hyrograsper\Fortis\Http\WriteRetry;
use Illuminate\Support\Sleep;

function apiFailure(int $status): FortisApiException
{
    return new FortisApiException('PATCH', '/v1/w', $status, ApiErrorKind::fromStatus($status), [], "HTTP {$status}");
}

function connectionFailure(int $errno): FortisConnectionException
{
    return FortisConnectionException::during('PATCH', '/v1/w', fortisConnectionFailure($errno));
}

/**
 * A send callback that throws the given failures in order, then returns 'sent'.
 *
 * @param  list<Throwable>  $failures
 * @return object{calls: int, send: Closure(): string}
 */
function scriptedSend(array $failures): object
{
    $script = new class
    {
        public int $calls = 0;

        /** @var list<Throwable> */
        public array $failures = [];

        public function send(): string
        {
            $this->calls++;

            $failure = array_shift($this->failures);

            if ($failure !== null) {
                throw $failure;
            }

            return 'sent';
        }
    };
    $script->failures = $failures;

    return $script;
}

function writeRetry(): WriteRetry
{
    return app(WriteRetry::class);
}

function catchOutcomeUnknown(callable $callback): FortisOutcomeUnknown
{
    try {
        $callback();
    } catch (FortisOutcomeUnknown $exception) {
        return $exception;
    }

    throw new RuntimeException('Expected FortisOutcomeUnknown.');
}

beforeEach(function (): void {
    Sleep::fake();
});

it('sends once when the first attempt succeeds', function (): void {
    $script = scriptedSend([]);

    expect(writeRetry()->run('PATCH', '/v1/w', $script->send(...)))->toBe('sent')
        ->and($script->calls)->toBe(1);

    Sleep::assertNeverSlept();
});

it('resends a write Fortis did not process, waiting the configured delay', function (): void {
    config()->set('fortis.retry.delay', 150);
    $script = scriptedSend([apiFailure(429), connectionFailure(7)]);

    expect(writeRetry()->run('POST', '/v1/w', $script->send(...)))->toBe('sent')
        ->and($script->calls)->toBe(3);

    Sleep::assertSequence([Sleep::for(150)->milliseconds(), Sleep::for(150)->milliseconds()]);
});

it('rethrows the last failure when no attempt was processed', function (Throwable $failure): void {
    $script = scriptedSend([apiFailure(429), connectionFailure(6), $failure]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...)))->toThrow($failure::class)
        ->and($script->calls)->toBe(3);
})->with(fn (): array => [
    'rate limited' => [apiFailure(429)],
    'refused' => [connectionFailure(7)],
]);

it('does not resend a maybe processed write that cannot detect replays', function (Throwable $failure): void {
    $script = scriptedSend([$failure]);

    $exception = catchOutcomeUnknown(fn (): string => writeRetry()->run('POST', '/v1/w', $script->send(...)));

    expect($exception->method)->toBe('POST')
        ->and($exception->path)->toBe('/v1/w')
        ->and($exception->getPrevious())->toBe($failure)
        ->and($exception->getMessage())->toBe('The outcome of Fortis API POST /v1/w is unknown: it may or may not have been processed. Reconcile before retrying.')
        ->and($script->calls)->toBe(1);
})->with(fn (): array => [
    'timed out' => [connectionFailure(28)],
    'bad gateway' => [apiFailure(502)],
]);

it('resends a maybe processed write that can detect replays', function (): void {
    $script = scriptedSend([connectionFailure(28), apiFailure(503)]);

    expect(writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): string => 'resolved'))->toBe('sent')
        ->and($script->calls)->toBe(3);
});

it('stays unknown once any attempt may have been processed', function (): void {
    $script = scriptedSend([connectionFailure(28), apiFailure(429), $last = apiFailure(429)]);

    $exception = catchOutcomeUnknown(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): null => null));

    expect($exception->getPrevious())->toBe($last)
        ->and($script->calls)->toBe(3);
});

it('rethrows a rejection of the first attempt without resolving it', function (): void {
    $resolved = 0;
    $script = scriptedSend([$rejection = apiFailure(422)]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), function () use (&$resolved): string {
        $resolved++;

        return 'resolved';
    }))->toThrow(function (FortisApiException $exception) use ($rejection): void {
        expect($exception)->toBe($rejection);
    })
        ->and($resolved)->toBe(0)
        ->and($script->calls)->toBe(1);
});

it('resolves a rejection of a resend after an unknown outcome', function (): void {
    $script = scriptedSend([connectionFailure(28), $rejection = apiFailure(422)]);
    $seen = null;

    $result = writeRetry()->run('PATCH', '/v1/w', $script->send(...), function (FortisApiException $exception) use (&$seen): string {
        $seen = $exception;

        return 'resolved';
    });

    expect($result)->toBe('resolved')
        ->and($seen)->toBe($rejection);
});

it('rethrows the rejection when the replay cannot be resolved', function (): void {
    $script = scriptedSend([apiFailure(503), $rejection = apiFailure(422)]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): null => null))
        ->toThrow(function (FortisApiException $exception) use ($rejection): void {
            expect($exception)->toBe($rejection);
        });
});

it('reports an unknown outcome when resolving the replay fails', function (Throwable $lookupFailure): void {
    $script = scriptedSend([connectionFailure(28), apiFailure(422)]);

    $exception = catchOutcomeUnknown(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): never => throw $lookupFailure));

    expect($exception->getPrevious())->toBe($lookupFailure);
})->with(fn (): array => [
    'lookup timed out' => [connectionFailure(28)],
    'lookup failed' => [apiFailure(500)],
]);

it('sends every write once when write retries are off', function (Throwable $failure, string $expected): void {
    config()->set('fortis.retry.writes', 'off');
    $script = scriptedSend([$failure]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): string => 'resolved'))->toThrow($expected)
        ->and($script->calls)->toBe(1);
})->with(fn (): array => [
    'not processed' => [apiFailure(429), FortisApiException::class],
    'unknown' => [connectionFailure(28), FortisOutcomeUnknown::class],
]);

it('only resends allowlisted statuses', function (Throwable $failure, string $expected): void {
    config()->set('fortis.retry.on_status_codes', [503]);
    $script = scriptedSend([$failure]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): string => 'resolved'))->toThrow($expected)
        ->and($script->calls)->toBe(1);
})->with(fn (): array => [
    'rate limited' => [apiFailure(429), FortisApiException::class],
    'server error' => [apiFailure(500), FortisOutcomeUnknown::class],
]);

it('does not resend connection failures when disabled', function (): void {
    config()->set('fortis.retry.on_connection_error', false);
    $script = scriptedSend([connectionFailure(7)]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...)))->toThrow(FortisConnectionException::class)
        ->and($script->calls)->toBe(1);
});

it('stops after the configured attempts', function (int $attempts): void {
    config()->set('fortis.retry.attempts', $attempts);
    $script = scriptedSend(array_fill(0, 5, apiFailure(429)));

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...)))->toThrow(FortisApiException::class)
        ->and($script->calls)->toBe($attempts);
})->with([1, 2]);

it('lets other exceptions through untouched', function (): void {
    $script = scriptedSend([InvalidFortisResponse::missingField('data')]);

    expect(fn (): string => writeRetry()->run('PATCH', '/v1/w', $script->send(...), fn (): string => 'resolved'))
        ->toThrow(InvalidFortisResponse::class)
        ->and($script->calls)->toBe(1);
});
