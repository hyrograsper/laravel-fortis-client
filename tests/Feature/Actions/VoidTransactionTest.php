<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\VoidTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const VOID_URL = 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/void';
const VOID_GET_URL = 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1';

function voidHold(string $transactionId = '0000000000000000000000a1'): FortisTransaction
{
    return app(VoidTransaction::class)->handle($transactionId);
}

it('voids an authorization with an empty json object', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/void'))]);

    $transaction = voidHold();

    expect($transaction->id)->toBe('0000000000000000000000a1')
        ->and($transaction->statusCode)->toBe(201)
        ->and($transaction->transactionAmount)->toBe(0)
        ->and($transaction->authAmount)->toBe(100);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
        && $request->url() === VOID_URL
        && $request->body() === '{}');
});

it('rejects an empty transaction id before calling Fortis', function (): void {
    Http::fake();

    expect(fn (): FortisTransaction => voidHold(''))->toThrow(InvalidArgumentException::class, 'transaction id');

    Http::assertNothingSent();
});

it('refuses a response that does not confirm the void', function (array $transaction): void {
    Http::fake(['*' => Http::response(['type' => 'Transaction', 'data' => $transaction])]);

    expect(fn (): FortisTransaction => voidHold())
        ->toThrow(InvalidFortisResponse::class, 'did not confirm the void of transaction [0000000000000000000000a1]');
})->with(fn (): array => [
    'another transaction' => [[...fortisFixture('transactions/void')['data'], 'id' => '0000000000000000000000a2']],
    'still auth only' => [[...fortisFixture('transactions/void')['data'], 'status_code' => 102]],
    'no status' => [[...fortisFixture('transactions/void')['data'], 'status_code' => null]],
]);

it('accepts a numeric-string status code', function (): void {
    Http::fake(['*' => Http::response(['data' => [...fortisFixture('transactions/void')['data'], 'status_code' => '201']])]);

    expect(voidHold()->statusCode)->toBe(201);
});

it('surfaces a rejection of the first attempt without reading the transaction', function (): void {
    $requests = fakeFortisSteps([Http::response(fortisFixture('errors/not-voidable'), 422)]);

    expect(fn (): FortisTransaction => voidHold())->toThrow(
        function (FortisApiException $exception): void {
            expect($exception->hasFieldError('action', 'not voidable'))->toBeTrue();
        },
    )->and($requests)->toHaveCount(1);
});

it('resends a void after a timeout', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('transactions/void'))]);

    expect(voidHold()->statusCode)->toBe(201)
        ->and(fortisRequestLines($requests))->toBe(['PUT '.VOID_URL, 'PUT '.VOID_URL]);
});

it('resolves an earlier void that went through by reading the transaction', function (): void {
    $requests = fakeFortisSteps([
        28,
        Http::response(fortisFixture('errors/not-voidable'), 422),
        Http::response(fortisFixture('transactions/void')),
    ]);

    expect(voidHold()->statusCode)->toBe(201)
        ->and(fortisRequestLines($requests))->toBe(['PUT '.VOID_URL, 'PUT '.VOID_URL, 'GET '.VOID_GET_URL]);
});

it('rethrows the rejection when the transaction read after a replay is not voided', function (array $transaction): void {
    fakeFortisSteps([
        Http::response(['detail' => 'Service Unavailable'], 503),
        Http::response(fortisFixture('errors/not-voidable'), 422),
        Http::response(['data' => $transaction]),
    ]);

    expect(fn (): FortisTransaction => voidHold())->toThrow(
        function (FortisApiException $exception): void {
            expect($exception->hasFieldError('action', 'not voidable'))->toBeTrue();
        },
    );
})->with(fn (): array => [
    'captured instead' => [fortisFixture('transactions/capture')['data']],
    'still auth only' => [fortisFixture('transactions/auth-only')['data']],
]);

it('rethrows another rejection of a resend without reading the transaction', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('errors/capture-not-auth-only'), 422)]);

    expect(fn (): FortisTransaction => voidHold())->toThrow(FortisApiException::class)
        ->and($requests)->toHaveCount(2);
});

it('reports an unknown outcome when the void cannot be settled', function (): void {
    fakeFortisSteps([28, 28, 28]);

    expect(fn (): FortisTransaction => voidHold())->toThrow(FortisOutcomeUnknown::class, 'PUT /v1/transactions/0000000000000000000000a1/void');
});
