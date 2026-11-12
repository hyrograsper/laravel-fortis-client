<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\GetTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\AvsResponse;
use Hyrograsper\Fortis\Enums\CvvResponse;
use Hyrograsper\Fortis\Enums\ReasonCode;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Exceptions\ApiErrorKind;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('fetches a transaction by id and maps it to a typed transaction', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1' => Http::response(fortisFixture('transactions/auth-only-approved')),
    ]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction)->toEqual(new FortisTransaction(
        id: '0000000000000000000000a1',
        statusCode: 102,
        reasonCodeId: 1000,
        transactionAmount: 1500,
        authAmount: 1500,
        authCode: 'AB12CD',
        accountType: 'visa',
        lastFour: '1111',
        firstSix: '411111',
        accountHolderName: 'Test Holder',
        paymentMethod: 'cc',
        avs: 'GOOD',
        cvvResponse: 'M',
        verbiage: 'Test approval',
        transactionApiId: 'test-transaction-api-id',
        transactionBatchId: '0000000000000000000000b1',
        attributes: fortisFixture('transactions/auth-only-approved')['data'],
    ))
        ->and($transaction->status())->toBe(StatusCode::AuthOnly)
        ->and($transaction->reason())->toBe(ReasonCode::Approved)
        ->and($transaction->avsResult())->toBe(AvsResponse::Good)
        ->and($transaction->cvvResult())->toBe(CvvResponse::Match)
        ->and($transaction->isSuccessful())->toBeTrue()
        ->and($transaction->isCaptured())->toBeFalse();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a1');
});

it('reads empty strings for enum-like fields as absent', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/declined-empty-strings'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a3');

    expect($transaction->status())->toBe(StatusCode::Declined)
        ->and($transaction->reason())->toBe(ReasonCode::DoNotHonor)
        ->and($transaction->avs)->toBeNull()
        ->and($transaction->avsResult())->toBeNull()
        ->and($transaction->cvvResponse)->toBeNull()
        ->and($transaction->cvvResult())->toBeNull()
        ->and($transaction->authAmount)->toBeNull()
        ->and($transaction->authCode)->toBeNull()
        ->and($transaction->transactionApiId)->toBeNull()
        ->and($transaction->firstSix)->toBeNull()
        ->and($transaction->isSuccessful())->toBeFalse()
        ->and($transaction->isCaptured())->toBeFalse();
});

it('keeps unknown codes as raw values without throwing', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/unknown-codes'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a4');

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

it('reports a captured transaction', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/captured'))]);

    $transaction = app(GetTransaction::class)->handle('0000000000000000000000a1');

    expect($transaction->isCaptured())->toBeTrue()
        ->and($transaction->isSuccessful())->toBeTrue();
});

it('encodes the transaction id into the path', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/captured'))]);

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
