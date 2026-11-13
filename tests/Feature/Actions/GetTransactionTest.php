<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\GetTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Data\TransactionReference;
use Hyrograsper\Fortis\Enums\AvsResponse;
use Hyrograsper\Fortis\Enums\CvvResponse;
use Hyrograsper\Fortis\Enums\ReasonCode;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Enums\TransactionExpand;
use Hyrograsper\Fortis\Exceptions\ApiErrorKind;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('fetches a transaction by id and maps the real auth-only shape', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1' => Http::response(fortisFixture('transactions/auth-only')),
    ]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction)->toEqual(new FortisTransaction(
        id: '0000000000000000000000a1',
        statusCode: 102,
        reasonCodeId: 1000,
        typeId: 20,
        transactionAmount: 1500,
        authAmount: 1500,
        authCode: 'AB12CD',
        accountType: 'visa',
        lastFour: '1111',
        firstSix: '411111',
        accountHolderName: null,
        paymentMethod: 'cc',
        avs: null,
        cvvResponse: 'N',
        verbiage: 'Test 8836',
        transactionApiId: 'test-auth-0001',
        orderNumber: 'TEST-ORD-0001',
        locationId: 'test-location-id',
        batch: null,
        transactionBatchId: null,
        entryModeId: 'K',
        refundable: null,
        voidable: null,
        completable: null,
        settled: null,
        transactionReferences: [],
        attributes: fortisFixture('transactions/auth-only')['data'],
    ))
        ->and($transaction->status())->toBe(StatusCode::AuthOnly)
        ->and($transaction->reason())->toBe(ReasonCode::Approved)
        ->and($transaction->avsResult())->toBeNull()
        ->and($transaction->cvvResult())->toBe(CvvResponse::NoMatch)
        ->and($transaction->isSuccessful())->toBeTrue()
        ->and($transaction->isCaptured())->toBeFalse()
        ->and($transaction->isRefunded())->toBeFalse()
        ->and($transaction->isDeclined())->toBeFalse();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1');
});

it('reads a sale with a numeric string batch', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/sale'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a4');

    expect($transaction->status())->toBe(StatusCode::Approved)
        ->and($transaction->batch)->toBe('1')
        ->and($transaction->transactionBatchId)->toBe('0000000000000000000000b1')
        ->and($transaction->isCaptured())->toBeTrue();
});

it('reads an approved refund as refunded', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refund-approved'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a2');

    expect($transaction->typeId)->toBe(30)
        ->and($transaction->isRefunded())->toBeTrue()
        ->and($transaction->isDeclined())->toBeFalse()
        ->and($transaction->isSuccessful())->toBeFalse();
});

it('reads a declined refund with a blank auth code', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refund-declined'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a3');

    expect($transaction->isDeclined())->toBeTrue()
        ->and($transaction->isRefunded())->toBeFalse()
        ->and($transaction->reason())->toBe(ReasonCode::GenericDecline)
        ->and($transaction->authCode)->toBeNull()
        ->and($transaction->attributes['serviceErrors'])->toBe('Test 1306');
});

it('reads empty strings for enum-like fields as absent', function (): void {
    $data = [
        ...fortisFixture('transactions/auth-only')['data'],
        'status_code' => '',
        'reason_code_id' => '',
        'type_id' => '',
        'auth_amount' => '',
        'auth_code' => '',
        'avs' => '',
        'cvv_response' => '',
        'transaction_api_id' => '',
        'entry_mode_id' => '',
    ];
    Http::fake(['*' => Http::response(['data' => $data])]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction->statusCode)->toBeNull()
        ->and($transaction->status())->toBeNull()
        ->and($transaction->reason())->toBeNull()
        ->and($transaction->typeId)->toBeNull()
        ->and($transaction->avsResult())->toBeNull()
        ->and($transaction->cvvResult())->toBeNull()
        ->and($transaction->authAmount)->toBeNull()
        ->and($transaction->authCode)->toBeNull()
        ->and($transaction->transactionApiId)->toBeNull()
        ->and($transaction->entryModeId)->toBeNull()
        ->and($transaction->isSuccessful())->toBeFalse()
        ->and($transaction->isRefunded())->toBeFalse()
        ->and($transaction->isDeclined())->toBeFalse();
});

it('keeps unknown codes as raw values without throwing', function (): void {
    $data = [
        ...fortisFixture('transactions/auth-only')['data'],
        'status_code' => 999,
        'reason_code_id' => 1999,
        'transaction_amount' => '1500',
        'avs' => 'Q',
        'cvv_response' => 'Z',
    ];
    Http::fake(['*' => Http::response(['data' => $data])]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction->statusCode)->toBe(999)
        ->and($transaction->status())->toBeNull()
        ->and($transaction->reasonCodeId)->toBe(1999)
        ->and($transaction->reason())->toBeNull()
        ->and($transaction->avs)->toBe('Q')
        ->and($transaction->avsResult())->toBeNull()
        ->and($transaction->cvvResponse)->toBe('Z')
        ->and($transaction->cvvResult())->toBeNull()
        ->and($transaction->transactionAmount)->toBe(1500)
        ->and($transaction->isSuccessful())->toBeFalse()
        ->and($transaction->isCaptured())->toBeFalse();
});

it('reads a known avs code', function (): void {
    Http::fake(['*' => Http::response(['data' => [...fortisFixture('transactions/auth-only')['data'], 'avs' => 'GOOD']])]);

    expect(app(GetTransaction::class)->handle('0000000000000000000000a1')->avsResult())->toBe(AvsResponse::Good);
});

it('reports a captured transaction', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/capture'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction->isCaptured())->toBeTrue()
        ->and($transaction->reason())->toBe(ReasonCode::AuthCompleted)
        ->and($transaction->transactionAmount)->toBe(1000)
        ->and($transaction->authAmount)->toBe(1800);
});

it('asks for expansions as one comma separated parameter', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/sale-expanded'))]);

    app(GetTransaction::class)->handle(
        '0000000000000000000000a4',
        TransactionExpand::TransactionReferences,
        TransactionExpand::IsRefundable,
        TransactionExpand::IsVoidable,
        TransactionExpand::IsCompletable,
        TransactionExpand::IsSettled,
        TransactionExpand::IsRefundable,
    );

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a4'
        .'?expand=transaction_references%2Cis_refundable%2Cis_voidable%2Cis_completable%2Cis_settled');
});

it('maps expanded references and flags', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/sale-expanded'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a4', TransactionExpand::TransactionReferences);

    expect($transaction->refundable)->toBeFalse()
        ->and($transaction->voidable)->toBeTrue()
        ->and($transaction->completable)->toBeFalse()
        ->and($transaction->settled)->toBeFalse()
        ->and($transaction->transactionReferences)->toEqual([
            new TransactionReference(
                id: '0000000000000000000000c1',
                transactionId: '0000000000000000000000a2',
                previousTransactionId: '0000000000000000000000a4',
                transactionAmount: 700,
                previousTransactionAmount: 3000,
                referenceType: 'refund',
                createdTs: 1700000060,
            ),
            new TransactionReference(
                id: '0000000000000000000000c2',
                transactionId: '0000000000000000000000a5',
                previousTransactionId: '0000000000000000000000a4',
                transactionAmount: 2300,
                previousTransactionAmount: 3000,
                referenceType: 'refund',
                createdTs: 1700000120,
            ),
        ]);
});

it('skips malformed reference rows and non-boolean flags', function (): void {
    $data = [
        ...fortisFixture('transactions/sale')['data'],
        'transaction_references' => ['not-a-row', ['transaction_id' => '0000000000000000000000a2']],
        'is_refundable' => 'yes',
    ];
    Http::fake(['*' => Http::response(['data' => $data])]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a4');

    expect($transaction->transactionReferences)->toEqual([
        new TransactionReference(null, '0000000000000000000000a2', null, null, null, null, null),
    ])
        ->and($transaction->refundable)->toBeNull();
});

it('encodes the transaction id into the path', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/capture'))]);

    app(GetTransaction::class)->handle('a/b?c');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/a%2Fb%3Fc');
});

it('rejects an empty transaction id before calling Fortis', function (string $id): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(GetTransaction::class)->handle($id))
        ->toThrow(InvalidArgumentException::class, 'transaction id');

    Http::assertNothingSent();
})->with(['', '   ']);

it('throws a not found error for an unknown transaction', function (): void {
    Http::fake(['*' => Http::response(['detail' => 'Not found'], 404)]);

    expect(fn (): FortisTransaction => app(GetTransaction::class)->handle('0000000000000000000000a1'))
        ->toThrow(function (FortisApiException $exception): void {
            expect($exception->kind)->toBe(ApiErrorKind::NotFound);
        });
});

it('rejects a response without transaction data', function (): void {
    Http::fake(['*' => Http::response(['type' => 'Transaction'])]);

    expect(fn (): FortisTransaction => app(GetTransaction::class)->handle('0000000000000000000000a1'))
        ->toThrow(InvalidFortisResponse::class, '[data]');
});

it('rejects a transaction without an id', function (): void {
    Http::fake(['*' => Http::response(['data' => ['status_code' => 101, 'id' => '']])]);

    expect(fn (): FortisTransaction => app(GetTransaction::class)->handle('0000000000000000000000a1'))
        ->toThrow(InvalidFortisResponse::class, '[id]');
});
