<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\RefundTransaction;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const REFUND_URL = 'https://api.sandbox.fortis.tech/v1/transactions/0000000000000000000000a4/refund';
const REFUND_LOOKUP_URL = 'https://api.sandbox.fortis.tech/v1/transactions?filter%5Btransaction_api_id%5D=test-refund-0001';

function refund(int $amount = 700, string $transactionApiId = 'test-refund-0001'): FortisTransaction
{
    return app(RefundTransaction::class)->handle('0000000000000000000000a4', $amount, $transactionApiId);
}

it('refunds a previous transaction with the caller transaction_api_id', function (): void {
    Http::fake([REFUND_URL => Http::response(fortisFixture('transactions/refund-approved'))]);

    $refund = refund();

    expect($refund->id)->toBe('0000000000000000000000a2')
        ->and($refund->status())->toBe(StatusCode::Refunded)
        ->and($refund->isRefunded())->toBeTrue()
        ->and($refund->transactionApiId)->toBe('test-refund-0001')
        ->and($refund->transactionAmount)->toBe(700);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
        && $request->url() === REFUND_URL
        && $request->data() === [
            'transaction_amount' => 700,
            'location_id' => 'test-location-id',
            'transaction_api_id' => 'test-refund-0001',
        ]);
});

it('returns a declined refund that Fortis answers with HTTP 200 instead of treating it as success', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refund-declined'))]);

    $refund = refund(500, 'test-refund-0002');

    expect($refund->isDeclined())->toBeTrue()
        ->and($refund->isRefunded())->toBeFalse()
        ->and($refund->statusCode)->toBe(301)
        ->and($refund->reasonCodeId)->toBe(1500);
});

it('accepts the smallest amount of one', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refund-approved'))]);

    refund(1);

    Http::assertSent(fn (Request $request): bool => $request['transaction_amount'] === 1);
});

it('rejects an amount below one before calling Fortis', function (int $amount): void {
    Http::fake();

    expect(fn (): FortisTransaction => refund($amount))->toThrow(InvalidArgumentException::class, 'amount');

    Http::assertNothingSent();
})->with([0, -1]);

it('rejects an invalid transaction_api_id before calling Fortis', function (string $transactionApiId): void {
    Http::fake();

    expect(fn (): FortisTransaction => refund(700, $transactionApiId))
        ->toThrow(InvalidArgumentException::class, 'transaction_api_id');

    Http::assertNothingSent();
})->with(['', 'has space', str_repeat('a', 37)]);

it('rejects an empty transaction id', function (): void {
    Http::fake();

    expect(fn (): FortisTransaction => app(RefundTransaction::class)->handle(' ', 100, 'test-refund-0001'))
        ->toThrow(InvalidArgumentException::class, 'transaction id');
});

it('resends the same refund after a timeout', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('transactions/refund-approved'))]);

    expect(refund()->id)->toBe('0000000000000000000000a2')
        ->and(fortisRequestLines($requests))->toBe(['PATCH '.REFUND_URL, 'PATCH '.REFUND_URL])
        ->and($requests[1]->data())->toBe($requests[0]->data());
});

it('resolves a duplicate key on a resend by looking up the refund the first attempt made', function (): void {
    $requests = fakeFortisSteps([
        28,
        Http::response(fortisFixture('errors/duplicate-api-id'), 422),
        Http::response(fortisFixture('transactions/list-one')),
    ]);

    $refund = refund();

    expect($refund->id)->toBe('0000000000000000000000a2')
        ->and($refund->isRefunded())->toBeTrue()
        ->and(fortisRequestLines($requests))->toBe(['PATCH '.REFUND_URL, 'PATCH '.REFUND_URL, 'GET '.REFUND_LOOKUP_URL]);
});

it('returns a declined refund found after a replay', function (): void {
    $list = fortisFixture('transactions/list-one');
    $declined = fortisFixture('transactions/refund-declined')['data'];
    unset($declined['serviceErrors']);

    fakeFortisSteps([
        Http::response(['detail' => 'Gateway timeout'], 504),
        Http::response(fortisFixture('errors/duplicate-api-id'), 422),
        Http::response([...$list, 'list' => [$declined]]),
    ]);

    expect(refund(500)->isDeclined())->toBeTrue();
});

it('rethrows the duplicate key when the lookup finds nothing', function (): void {
    fakeFortisSteps([
        28,
        Http::response(fortisFixture('errors/duplicate-api-id'), 422),
        Http::response(fortisFixture('transactions/list-empty')),
    ]);

    expect(fn (): FortisTransaction => refund())->toThrow(FortisApiException::class, 'HTTP 422');
});

it('rethrows the duplicate key when the found transaction has another amount', function (): void {
    fakeFortisSteps([
        28,
        Http::response(fortisFixture('errors/duplicate-api-id'), 422),
        Http::response(fortisFixture('transactions/list-one')),
    ]);

    expect(fn (): FortisTransaction => refund(701))->toThrow(FortisApiException::class, 'HTTP 422');
});

it('does not look anything up when the first attempt hits a duplicate key', function (): void {
    $requests = fakeFortisSteps([Http::response(fortisFixture('errors/duplicate-api-id'), 422)]);

    expect(fn (): FortisTransaction => refund())->toThrow(
        function (FortisApiException $exception): void {
            expect($exception->hasFieldError('transaction_api_id', 'already exists'))->toBeTrue();
        },
    )
        ->and(fortisRequestLines($requests))->toBe(['PATCH '.REFUND_URL]);
});

it('rethrows another validation error on a resend without a lookup', function (): void {
    $requests = fakeFortisSteps([28, Http::response(fortisFixture('errors/over-refund'), 422)]);

    expect(fn (): FortisTransaction => refund())->toThrow(FortisApiException::class)
        ->and($requests)->toHaveCount(2);
});

it('reports an unknown outcome when every attempt may have been processed', function (): void {
    $requests = fakeFortisSteps([28, 28, 28]);

    expect(fn (): FortisTransaction => refund())->toThrow(
        function (FortisOutcomeUnknown $exception): void {
            expect($exception->method)->toBe('PATCH')
                ->and($exception->path)->toBe('/v1/transactions/0000000000000000000000a4/refund');
        },
    )
        ->and($requests)->toHaveCount(3);
});

it('sends the refund once when write retries are off', function (): void {
    config()->set('fortis.retry.writes', 'off');
    $requests = fakeFortisSteps([28]);

    expect(fn (): FortisTransaction => refund())->toThrow(FortisOutcomeUnknown::class)
        ->and($requests)->toHaveCount(1);
});

it('surfaces a privilege error as a named case', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('errors/privilege'), 403)]);

    expect(fn (): FortisTransaction => refund())
        ->toThrow(function (FortisApiException $exception): void {
            expect($exception->isPrivilegeError())->toBeTrue()
                ->and($exception->status)->toBe(403);
        });
});

it('surfaces a fully refunded parent as a field error without resending', function (): void {
    $requests = fakeFortisSteps([Http::response(fortisFixture('errors/already-refunded'), 422)]);

    expect(fn (): FortisTransaction => refund())->toThrow(function (FortisApiException $exception): void {
        expect($exception->isValidationError())->toBeTrue()
            ->and($exception->hasFieldError('previous_transaction_id', 'already been fully refunded'))->toBeTrue();
    })
        ->and($requests)->toHaveCount(1);
});
