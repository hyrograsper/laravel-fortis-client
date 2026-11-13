<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\FindTransactionByApiId;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('finds a transaction by its transaction_api_id', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/list-one'))]);

    $transaction = app(FindTransactionByApiId::class)->handle('test-refund-0001');

    expect($transaction?->id)->toBe('0000000000000000000000a2')
        ->and($transaction?->isRefunded())->toBeTrue();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions?filter%5Btransaction_api_id%5D=test-refund-0001');
});

it('returns null when no transaction has the id', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/list-empty'))]);

    expect(app(FindTransactionByApiId::class)->handle('test-refund-0009'))->toBeNull();
});

it('ignores transactions of another location, since ids are unique per location only', function (): void {
    $list = fortisFixture('transactions/list-one');
    $other = [...$list['list'][0], 'id' => '0000000000000000000000a3', 'location_id' => 'other-location-id'];
    Http::fake(['*' => Http::response([...$list, 'list' => [$other, 'not-a-row', $list['list'][0]]])]);

    expect(app(FindTransactionByApiId::class)->handle('test-refund-0001')?->id)->toBe('0000000000000000000000a2');
});

it('returns null when only other locations have the id', function (): void {
    $list = fortisFixture('transactions/list-one');
    Http::fake(['*' => Http::response([...$list, 'list' => [[...$list['list'][0], 'location_id' => 'other-location-id']]])]);

    expect(app(FindTransactionByApiId::class)->handle('test-refund-0001'))->toBeNull();
});

it('rejects a response without a list', function (): void {
    Http::fake(['*' => Http::response(['pagination' => []])]);

    expect(fn (): ?FortisTransaction => app(FindTransactionByApiId::class)->handle('test-refund-0001'))
        ->toThrow(InvalidFortisResponse::class, '[list]');
});

it('validates the id before calling Fortis', function (): void {
    Http::fake();

    expect(fn (): ?FortisTransaction => app(FindTransactionByApiId::class)->handle('bad id'))
        ->toThrow(InvalidArgumentException::class, 'transaction_api_id');

    Http::assertNothingSent();
});
