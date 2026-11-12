<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Facades\Fortis as FortisFacade;
use Hyrograsper\Fortis\Fortis;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('composes the actions', function (): void {
    Http::fake([
        '*/v1/elements/transaction/intention' => Http::response(fortisFixture('elements/intention')),
        '*/v1/transactions/0000000000000000000000a1/auth-complete' => Http::response(fortisFixture('transactions/captured')),
        '*/v1/transactions/0000000000000000000000a1/refund' => Http::response(fortisFixture('transactions/refunded')),
        '*/v1/transactions/0000000000000000000000a1' => Http::response(fortisFixture('transactions/auth-only-approved')),
    ]);

    $fortis = app(Fortis::class);

    expect($fortis->createClientToken(1500, ElementsAction::AuthOnly))->toEqual(new ClientToken('fake-client-token'))
        ->and($fortis->getTransaction('0000000000000000000000a1')->statusCode)->toBe(102)
        ->and($fortis->captureTransaction('0000000000000000000000a1', 1500, 'ORD-1', '7')->statusCode)->toBe(101)
        ->and($fortis->refundTransaction('0000000000000000000000a1', 500)->id)->toBe('0000000000000000000000a2');

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/auth-complete')
        && $request['order_number'] === 'ORD-1'
        && $request['customer_id'] === '7');
});

it('is reachable through the facade', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/auth-only-approved'))]);

    expect(FortisFacade::getTransaction('0000000000000000000000a1')->id)->toBe('0000000000000000000000a1');
});
