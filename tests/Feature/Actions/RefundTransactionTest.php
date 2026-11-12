<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\RefundTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('refunds a previous transaction and returns the refund transaction', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/refund' => Http::response(fortisFixture('transactions/refunded')),
    ]);

    $refund = app(RefundTransaction::class)->handle('0000000000000000000000a1', 500);

    expect($refund->id)->toBe('0000000000000000000000a2')
        ->and($refund->status())->toBe(StatusCode::Refunded)
        ->and($refund->transactionAmount)->toBe(500);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1/refund'
        && $request->data() === ['transaction_amount' => 500, 'location_id' => 'test-location-id']);
});

it('accepts the smallest amount of one', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refunded'))]);

    app(RefundTransaction::class)->handle('0000000000000000000000a1', 1);

    Http::assertSent(fn (Request $request): bool => $request['transaction_amount'] === 1);
});

it('rejects an amount below one before calling Fortis', function (int $amount): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(RefundTransaction::class)->handle('0000000000000000000000a1', $amount))
        ->toThrow(InvalidArgumentException::class, 'amount');

    Http::assertNothingSent();
})->with([0, -1]);

it('rejects an empty transaction id', function (): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(RefundTransaction::class)->handle(' ', 100))
        ->toThrow(InvalidArgumentException::class, 'transaction id');
});

it('surfaces a privilege error as a named case', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('errors/privilege'), 403)]);

    expect(fn (): FortisTransaction => app(RefundTransaction::class)->handle('0000000000000000000000a1', 100))
        ->toThrow(function (FortisApiException $exception): void {
            expect($exception->isPrivilegeError())->toBeTrue()
                ->and($exception->status)->toBe(403);
        });
});
