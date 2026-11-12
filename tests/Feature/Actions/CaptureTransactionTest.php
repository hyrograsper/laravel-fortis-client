<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\CaptureTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('completes an authorized transaction', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/auth-complete' => Http::response(fortisFixture('transactions/captured')),
    ]);

    $transaction = app(CaptureTransaction::class)->handle('0000000000000000000000a1', 1500);

    expect($transaction->id)->toBe('0000000000000000000000a1')
        ->and($transaction->isCaptured())->toBeTrue()
        ->and($transaction->transactionAmount)->toBe(1500);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/auth-complete'
        && $request->data() === ['location_id' => 'test-location-id', 'transaction_amount' => 1500]);
});

it('sends an order number and customer id when given', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/captured'))]);

    app(CaptureTransaction::class)->handle('0000000000000000000000a1', 900, orderNumber: 'ORD-123', customerId: '456');

    Http::assertSent(fn (Request $request): bool => $request->data() === [
        'location_id' => 'test-location-id',
        'transaction_amount' => 900,
        'order_number' => 'ORD-123',
        'customer_id' => '456',
    ]);
});

it('accepts the smallest amount of one', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/captured'))]);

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
