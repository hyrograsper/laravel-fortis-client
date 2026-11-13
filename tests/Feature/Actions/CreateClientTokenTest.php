<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Elements\CreateClientToken;
use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisOutcomeUnknown;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('creates an elements transaction intention and returns its client token', function (): void {
    Http::fake([
        'api.sandbox.fortis.tech/v1/elements/transaction/intention' => Http::response(fortisFixture('elements/intention')),
    ]);

    $token = app(CreateClientToken::class)->handle(1500, ElementsAction::AuthOnly);

    expect($token)->toEqual(new ClientToken('fake-client-token'));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://api.sandbox.fortis.tech/v1/elements/transaction/intention'
        && $request->data() === [
            'action' => 'auth-only',
            'digitalWalletsOnly' => false,
            'methods' => [
                ['type' => 'cc', 'product_transaction_id' => 'test-product-transaction-id'],
            ],
            'amount' => 1500,
            'location_id' => 'test-location-id',
        ]);
});

it('requests a sale intention', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('elements/intention'))]);

    app(CreateClientToken::class)->handle(0, ElementsAction::Sale);

    Http::assertSent(fn (Request $request): bool => $request['action'] === 'sale' && $request['amount'] === 0);
});

it('rejects a negative amount before calling Fortis', function (): void {
    Http::fake();

    expect(fn (): ClientToken => app(CreateClientToken::class)->handle(-1, ElementsAction::AuthOnly))
        ->toThrow(InvalidArgumentException::class, 'amount');

    Http::assertNothingSent();
});

it('surfaces a validation error with the Fortis detail', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('errors/over-refund'), 422)]);

    expect(fn (): ClientToken => app(CreateClientToken::class)->handle(1500, ElementsAction::AuthOnly))
        ->toThrow(function (FortisApiException $exception): void {
            expect($exception->isValidationError())->toBeTrue()
                ->and($exception->detail)->toBe('Data Validation Failed.')
                ->and($exception->fieldErrors())->toBe(['transaction_amount' => ['Cannot refund more than the original amount']]);
        });
});

it('rejects a response without a client token', function (): void {
    Http::fake(['*' => Http::response(['data' => ['client_token' => '']])]);

    expect(fn (): ClientToken => app(CreateClientToken::class)->handle(1500, ElementsAction::AuthOnly))
        ->toThrow(InvalidFortisResponse::class, '[client_token]');
});

it('keeps the client token out of dumps', function (): void {
    $token = new ClientToken('fake-client-token');

    expect(print_r($token, true))->not->toContain('fake-client-token')
        ->and($token->__debugInfo())->toBe(['value' => '[redacted]'])
        ->and($token->value())->toBe('fake-client-token');
});

it('resends an intention Fortis did not process', function (): void {
    $requests = fakeFortisSteps([7, Http::response(['detail' => 'Too Many Requests'], 429), Http::response(fortisFixture('elements/intention'))]);

    expect(app(CreateClientToken::class)->handle(1300, ElementsAction::Sale)->value())->toBe('fake-client-token')
        ->and($requests)->toHaveCount(3);
});

it('does not resend an intention that timed out', function (): void {
    $requests = fakeFortisSteps([28]);

    expect(fn (): ClientToken => app(CreateClientToken::class)->handle(1300, ElementsAction::Sale))
        ->toThrow(FortisOutcomeUnknown::class, 'POST /v1/elements/transaction/intention')
        ->and($requests)->toHaveCount(1);
});

it('does not resend an intention that got a bad gateway', function (): void {
    $requests = fakeFortisSteps([Http::response(['detail' => 'Bad Gateway'], 502)]);

    expect(fn (): ClientToken => app(CreateClientToken::class)->handle(1300, ElementsAction::Sale))
        ->toThrow(FortisOutcomeUnknown::class)
        ->and($requests)->toHaveCount(1);
});
