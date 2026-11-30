<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Exceptions\ApiErrorKind;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisConnectionException;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Payload;
use Hyrograsper\Fortis\Http\RequestOutcome;
use Hyrograsper\Fortis\Tests\Support\ArrayLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Psr\Log\LoggerInterface;

function fortisClient(): FortisHttpClient
{
    return app(FortisHttpClient::class);
}

function catchFortisApiException(callable $callback): FortisApiException
{
    try {
        $callback();
    } catch (FortisApiException $exception) {
        return $exception;
    }

    throw new RuntimeException('Expected a FortisApiException.');
}

it('sends credentials and json to the sandbox api', function (): void {
    Http::fake(['api.sandbox.fortis.tech/v1/things' => Http::response(['data' => ['id' => 'abc']])]);

    $payload = fortisClient()->post('/v1/things', ['amount' => 100]);

    expect($payload->data()->string('id'))->toBe('abc');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.fortis.tech/v1/things'
        && $request->method() === 'POST'
        && $request->header('user-id') === ['test-user-id']
        && $request->header('user-api-key') === ['test-api-key-not-real']
        && $request->header('developer-id') === ['test-developer-id']
        && $request->header('Accept') === ['application/json']
        && $request->isJson()
        && $request->data() === ['amount' => 100]);
});

it('uses the production api when configured', function (): void {
    config()->set('fortis.environment', 'production');
    Http::fake(['api.fortis.tech/*' => Http::response(['data' => []])]);

    fortisClient()->get('/v1/things', ['page' => 2]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.fortis.tech/v1/things?page=2'
        && $request->method() === 'GET');
});

it('sends patch requests with a json body', function (): void {
    Http::fake(['*' => Http::response(['data' => []])]);

    fortisClient()->patch('/v1/things/abc', ['amount' => 5]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->data() === ['amount' => 5]);
});

it('sends put requests with a json body', function (): void {
    Http::fake(['*' => Http::response(['data' => []])]);

    fortisClient()->put('/v1/things/abc', ['amount' => 5]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->body() === '{"amount":5}');
});

it('sends an empty write body as a json object, not an array', function (string $method): void {
    Http::fake(['*' => Http::response(['data' => []])]);

    match ($method) {
        'POST' => fortisClient()->post('/v1/things', []),
        'PATCH' => fortisClient()->patch('/v1/things/abc', []),
        'PUT' => fortisClient()->put('/v1/things/abc'),
    };

    Http::assertSent(fn (Request $request): bool => $request->body() === '{}');
})->with(['POST', 'PATCH', 'PUT']);

it('applies the configured timeouts', function (): void {
    config()->set('fortis.timeout', 12);
    config()->set('fortis.connect_timeout', 4);

    $options = [];

    Http::fake(function (Request $request, array $requestOptions) use (&$options) {
        $options = $requestOptions;

        return Http::response(['data' => []]);
    });

    fortisClient()->get('/v1/things');

    expect($options['timeout'])->toBe(12)
        ->and($options['connect_timeout'])->toBe(4);
});

it('retries an allowlisted status and returns the later success', function (): void {
    Http::fakeSequence()
        ->push(['detail' => 'busy'], 503)
        ->push(['data' => ['id' => 'abc']]);

    $payload = fortisClient()->get('/v1/things');

    expect($payload->data()->string('id'))->toBe('abc');

    Http::assertSentCount(2);
});

it('waits the configured delay between attempts', function (): void {
    Sleep::fake();
    config()->set('fortis.retry', [...config('fortis.retry'), 'delay' => 200, 'max_delay' => 300, 'exponential_backoff' => true]);

    Http::fakeSequence()
        ->push([], 503)
        ->push([], 503)
        ->push(['data' => []]);

    fortisClient()->get('/v1/things');

    Sleep::assertSequence([
        Sleep::for(200)->milliseconds(),
        Sleep::for(300)->milliseconds(),
    ]);
});

it('sends a status outside the allowlist only once and keeps the error body', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Server exploded', 'extra' => ['x' => 1]], 500)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->status)->toBe(500)
        ->and($exception->kind)->toBe(ApiErrorKind::Server)
        ->and($exception->body)->toBe(['detail' => 'Server exploded', 'extra' => ['x' => 1]])
        ->and($exception->detail)->toBe('Server exploded')
        ->and($exception->method)->toBe('GET')
        ->and($exception->path)->toBe('/v1/things')
        ->and($exception->getMessage())->toBe('Fortis API GET /v1/things failed with HTTP 500: Server exploded');

    Http::assertSentCount(1);
});

it('gives up after the configured attempts with the last error body intact', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Still busy'], 503)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->status)->toBe(503)
        ->and($exception->detail)->toBe('Still busy');

    Http::assertSentCount(3);
});

it('maps error statuses to a kind', function (int $status, ApiErrorKind $kind): void {
    Http::fake(['*' => Http::response(['detail' => 'nope'], $status)]);
    config()->set('fortis.retry.on_status_codes', []);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->kind)->toBe($kind)
        ->and($exception->status)->toBe($status);
})->with([
    [400, ApiErrorKind::Client],
    [401, ApiErrorKind::Unauthenticated],
    [403, ApiErrorKind::Privilege],
    [404, ApiErrorKind::NotFound],
    [422, ApiErrorKind::Validation],
    [429, ApiErrorKind::RateLimited],
    [502, ApiErrorKind::Server],
]);

it('distinguishes a privilege error', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Missing privilege'], 403)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->patch('/v1/terminals/abc', []));

    expect($exception->isPrivilegeError())->toBeTrue()
        ->and($exception->isValidationError())->toBeFalse();
});

it('distinguishes a validation error', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Invalid amount'], 422)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->post('/v1/things', []));

    expect($exception->isValidationError())->toBeTrue()
        ->and($exception->isPrivilegeError())->toBeFalse()
        ->and($exception->getMessage())->toContain('Invalid amount');
});

it('keeps an error without a json body', function (): void {
    Http::fake(['*' => Http::response('Bad gateway page', 400)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->body)->toBe([])
        ->and($exception->detail)->toBeNull()
        ->and($exception->getMessage())->toBe('Fortis API GET /v1/things failed with HTTP 400.');
});

it('retries connection failures and then throws a typed exception', function (): void {
    $attempts = 0;
    Http::fake(function () use (&$attempts): never {
        $attempts++;

        throw new ConnectionException('cURL error 28');
    });

    expect(fn (): Payload => fortisClient()->get('/v1/things'))
        ->toThrow(FortisConnectionException::class, 'Could not reach the Fortis API (GET /v1/things).')
        ->and($attempts)->toBe(3);
});

it('does not retry connection failures when disabled', function (): void {
    config()->set('fortis.retry.on_connection_error', false);
    $attempts = 0;
    Http::fake(function () use (&$attempts): never {
        $attempts++;

        throw new ConnectionException('cURL error 28');
    });

    expect(fn (): Payload => fortisClient()->get('/v1/things'))->toThrow(FortisConnectionException::class)
        ->and($attempts)->toBe(1);
});

it('does not retry an unexpected exception', function (): void {
    $attempts = 0;
    Http::fake(function () use (&$attempts): never {
        $attempts++;

        throw new LogicException('Unexpected');
    });

    expect(fn (): Payload => fortisClient()->get('/v1/things'))->toThrow(LogicException::class, 'Unexpected')
        ->and($attempts)->toBe(1);
});

it('rejects a successful response that is not a json object', function (): void {
    Http::fake(['*' => Http::response('<html></html>')]);

    expect(fn (): Payload => fortisClient()->get('/v1/things'))
        ->toThrow(InvalidFortisResponse::class, 'GET /v1/things');
});

it('defeats caches when polling', function (): void {
    Http::fake(['*' => Http::response(['data' => []])]);

    fortisClient()->getUncached('/v1/async/status/abc');
    fortisClient()->getUncached('/v1/async/status/abc');

    $nonces = [];

    Http::assertSent(function (Request $request) use (&$nonces): bool {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
        $nonces[] = $query['_'] ?? null;

        return $request->header('Cache-Control') === ['no-cache']
            && $request->header('Pragma') === ['no-cache']
            && str_starts_with($request->url(), 'https://api.sandbox.fortis.tech/v1/async/status/abc?_=');
    });

    expect($nonces)->toHaveCount(2)
        ->and($nonces[0])->toMatch('/^[a-f0-9]{16}$/')
        ->and($nonces[0])->not->toBe($nonces[1]);
});

it('does not log when debug is off', function (): void {
    $logger = new ArrayLogger;
    app()->instance(LoggerInterface::class, $logger);
    Http::fake(['*' => Http::response(['data' => []])]);

    fortisClient()->get('/v1/things');

    expect($logger->records)->toBe([]);
});

it('logs method, path and status without secrets when debug is on', function (): void {
    $logger = new ArrayLogger;
    app()->instance(LoggerInterface::class, $logger);
    config()->set('fortis.debug', true);
    Http::fake(['*' => Http::response(['data' => ['secret_field' => 'card-data']], 200)]);

    fortisClient()->post('/v1/things', ['amount' => 100]);

    expect($logger->records)->toBe([[
        'level' => 'debug',
        'message' => 'Fortis API request',
        'context' => ['method' => 'POST', 'path' => '/v1/things', 'status' => 200],
    ]])
        ->and($logger->dump())->not->toContain('test-api-key-not-real')
        ->and($logger->dump())->not->toContain('card-data');
});

it('logs failed requests when debug is on', function (): void {
    $logger = new ArrayLogger;
    app()->instance(LoggerInterface::class, $logger);
    config()->set('fortis.debug', true);
    Http::fake(['*' => Http::response(['detail' => 'nope'], 404)]);

    catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($logger->records[0]['context'])->toBe(['method' => 'GET', 'path' => '/v1/things', 'status' => 404]);
});

it('sends a write only once, even for an allowlisted status', function (string $method): void {
    Http::fake(['*' => Http::response(['detail' => 'busy'], 503)]);

    $exception = catchFortisApiException(fn (): Payload => $method === 'POST'
        ? fortisClient()->post('/v1/things', [])
        : ($method === 'PATCH' ? fortisClient()->patch('/v1/things/abc', []) : fortisClient()->put('/v1/things/abc')));

    expect($exception->status)->toBe(503)
        ->and($exception->outcome())->toBe(RequestOutcome::Unknown);

    Http::assertSentCount(1);
})->with(['POST', 'PATCH', 'PUT']);

it('sends a write only once on a connection failure and says whether it was sent', function (int $errno, RequestOutcome $outcome): void {
    $attempts = 0;
    Http::fake(function () use (&$attempts, $errno): never {
        $attempts++;

        throw fortisConnectionFailure($errno);
    });

    expect(fn (): Payload => fortisClient()->patch('/v1/things/abc', []))
        ->toThrow(function (FortisConnectionException $exception) use ($outcome): void {
            expect($exception->outcome)->toBe($outcome)
                ->and($exception->getMessage())->toBe('Could not reach the Fortis API (PATCH /v1/things/abc).');
        })
        ->and($attempts)->toBe(1);
})->with([
    'refused' => [7, RequestOutcome::NotProcessed],
    'timed out' => [28, RequestOutcome::Unknown],
]);

it('marks an exhausted read connection failure with its outcome', function (): void {
    Http::fake(fn (): never => throw fortisConnectionFailure(6));

    expect(fn (): Payload => fortisClient()->get('/v1/things'))
        ->toThrow(function (FortisConnectionException $exception): void {
            expect($exception->outcome)->toBe(RequestOutcome::NotProcessed);
        });
});

it('says whether Fortis processed a failed request from its status', function (int $status, RequestOutcome $outcome): void {
    Http::fake(['*' => Http::response(['detail' => 'nope'], $status)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->patch('/v1/things/abc', []));

    expect($exception->outcome())->toBe($outcome);
})->with([
    [429, RequestOutcome::NotProcessed],
    [500, RequestOutcome::Unknown],
    [502, RequestOutcome::Unknown],
    [599, RequestOutcome::Unknown],
    [499, RequestOutcome::Rejected],
    [422, RequestOutcome::Rejected],
    [400, RequestOutcome::Rejected],
]);

it('exposes the field errors of a real validation error', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('errors/duplicate-api-id'), 422)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->patch('/v1/things/abc', []));

    expect($exception->detail)->toBe('Data Validation Failed.')
        ->and($exception->fieldErrors())->toBe(['transaction_api_id' => ['transaction_api_id already exists in this location']])
        ->and($exception->hasFieldError('transaction_api_id', 'already exists'))->toBeTrue()
        ->and($exception->hasFieldError('transaction_api_id', 'cannot refund'))->toBeFalse()
        ->and($exception->hasFieldError('action', 'already exists'))->toBeFalse();
});

it('reads no field errors from a precondition error or a malformed body', function (array $body): void {
    Http::fake(['*' => Http::response($body, 412)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->fieldErrors())->toBe([]);
})->with([
    'precondition' => [fortisFixture('errors/precondition')],
    'errors not an object' => [['meta' => ['errors' => 'bad']]],
    'meta not an object' => [['meta' => 'bad']],
]);

it('keeps only string messages of field errors', function (): void {
    Http::fake(['*' => Http::response(['meta' => ['errors' => [
        3 => ['numeric key'],
        'action' => [7, ['nested'], 'Cannot do that'],
        'amount' => 'not a list',
    ]]], 422)]);

    $exception = catchFortisApiException(fn (): Payload => fortisClient()->get('/v1/things'));

    expect($exception->fieldErrors())->toBe(['action' => ['Cannot do that'], 'amount' => []]);
});

it('sends nested query parameters with encoded brackets', function (): void {
    Http::fake(['*' => Http::response(['list' => []])]);

    fortisClient()->get('/v1/things', ['filter' => ['transaction_api_id' => 'abc']]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.fortis.tech/v1/things?filter%5Btransaction_api_id%5D=abc');
});
