<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\CaptureTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const CAPTURE_URL = 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/auth-complete';
const CAPTURE_GET_URL = 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1';

function capture(int $amount = 1000): FortisTransaction
{
    return app(CaptureTransaction::class)->handle('0000000000000000000000a1', $amount);
}

it('completes an authorized transaction', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/auth-complete' => Http::response(fortisFixture('transactions/capture')),
    ]);

    $transaction = app(CaptureTransaction::class)->handle('0000000000000000000000a1', 1000);

    expect($transaction->id)->toBe('0000000000000000000000a1')
        ->and($transaction->isCaptured())->toBeTrue()
        ->and($transaction->transactionAmount)->toBe(1000)
        ->and($transaction->authAmount)->toBe(1800);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === CAPTURE_URL
        && $request->data() === ['location_id' => 'test-location-id', 'transaction_amount' => 1000]);
});

it('sends an order number and customer id when given', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/capture'))]);

    app(CaptureTransaction::class)->handle('0000000000000000000000a1', 900, orderNumber: 'ORD-123', customerId: '456');

    Http::assertSent(fn (Request $request): bool => $request->data() === [
        'location_id' => 'test-location-id',
        'transaction_amount' => 900,
        'order_number' => 'ORD-123',
        'customer_id' => '456',
    ]);
});

it('accepts the smallest amount of one', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/capture'))]);

    app(CaptureTransaction::class)->handle('0000000000000000000000a1', 1);

    Http::assertSent(fn (Request $request): bool => $request['transaction_amount'] === 1);
});

it('rejects an amount below one before calling Fortis', function (int $amount): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(CaptureTransaction::class)->handle('0000000000000000000000a1', $amount))
        ->toThrow(InvalidArgumentException::class, 'amount');

    Http::assertNothingSent();
})->with([0, -100]);

it('rejects an empty transaction id', function (): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(CaptureTransaction::class)->handle('', 100))
        ->toThrow(InvalidArgumentException::class, 'transaction id');
});

it('surfaces a Fortis error', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Action Not Allowed in Current State'], 400)]);

    expect(fn (): FortisTransaction => app(CaptureTransaction::class)->handle('0000000000000000000000a1', 100))
        ->toThrow(FortisApiException::class, 'Action Not Allowed in Current State');
});

it('resends a capture after a timeout', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('transactions/capture'))]);

    expect(capture()->isCaptured())->toBeTrue()
        ->and(fortisRequestLines($requests))->toBe(['PATCH '.CAPTURE_URL, 'PATCH '.CAPTURE_URL]);
});

it('resolves an already completed auth on a resend by reading the transaction', function (): void {
    $requests = fakeFortisSteps([
        28,
        Http::response(fortisFixture('errors/capture-not-auth-only'), 422),
        Http::response(fortisFixture('transactions/capture')),
    ]);

    $transaction = capture();

    expect($transaction->isCaptured())->toBeTrue()
        ->and($transaction->transactionAmount)->toBe(1000)
        ->and(fortisRequestLines($requests))->toBe(['PATCH '.CAPTURE_URL, 'PATCH '.CAPTURE_URL, 'GET '.CAPTURE_GET_URL]);
});

it('rethrows when the transaction read after a replay is not captured', function (array $transaction, int $amount): void {
    fakeFortisSteps([
        Http::response(['detail' => 'Service Unavailable'], 503),
        Http::response(fortisFixture('errors/capture-not-auth-only'), 422),
        Http::response(['data' => $transaction]),
    ]);

    expect(fn (): FortisTransaction => capture($amount))->toThrow(
        function (FortisApiException $exception): void {
            expect($exception->hasFieldError('action', 'non-auth-only'))->toBeTrue();
        },
    );
})->with(fn (): array => [
    'still auth only' => [fortisFixture('transactions/auth-only')['data'], 1500],
    'settled is not status 101' => [[...fortisFixture('transactions/capture')['data'], 'status_code' => 191], 1000],
    'captured for another amount' => [fortisFixture('transactions/capture')['data'], 1200],
]);

it('does not read the transaction when the first attempt is not capturable', function (): void {
    $requests = fakeFortisSteps([Http::response(fortisFixture('errors/capture-not-auth-only'), 422)]);

    expect(fn (): FortisTransaction => capture())->toThrow(FortisApiException::class)
        ->and($requests)->toHaveCount(1);
});

it('rethrows another rejection of a resend without reading the transaction', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('errors/over-refund'), 422)]);

    expect(fn (): FortisTransaction => capture())->toThrow(FortisApiException::class)
        ->and($requests)->toHaveCount(2);
});

it('reports an unknown outcome when the capture cannot be settled', function (): void {
    fakeFortisSteps([28, 28, 28]);

    expect(fn (): FortisTransaction => capture())->toThrow(FortisOutcomeUnknown::class, 'PATCH /v1/transactions/0000000000000000000000a1/auth-complete');
});
