<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Tests\Support\FixtureLint;

it('keeps every committed fixture free of real ids, keys, emails and card numbers', function (): void {
    $files = glob(__DIR__.'/../Fixtures/*/*.json') ?: [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        expect(FixtureLint::violations((string) file_get_contents($file)))
            ->toBe([], basename(dirname($file)).'/'.basename($file));
    }
});

it('flags a 24-hex id that is not on the allow-list', function (): void {
    expect(FixtureLint::violations('{"id": "5f1d3c2b9a8e7d6c5b4a3f2e"}'))
        ->toBe(['24-hex id not on the allow-list: 5f1d3c2b9a8e7d6c5b4a3f2e']);
});

it('allows a listed fake id in any case', function (): void {
    expect(FixtureLint::violations('{"id": "0000000000000000000000A1"}'))->toBe([]);
});

it('flags an email address', function (): void {
    expect(FixtureLint::violations('{"email": "buyer@example.com"}'))->toBe(['email address: buyer@example.com']);
});

it('flags card-number-shaped digits', function (): void {
    expect(FixtureLint::violations('{"account_number": "4111111111111111"}'))
        ->toBe(['card-number-shaped digits: 4111111111111111']);
});

it('flags key-shaped strings', function (string $value): void {
    expect(FixtureLint::violations("{\"key\": \"{$value}\"}"))->toBe(["key-shaped string: {$value}"]);
})->with([
    'api key' => ['a1b2c3d4e5f6g7h8i9j0k1l2'],
    'token' => ['live_Zx8Qw2Er4Ty6Ui8Op0As'],
    'jwt' => ['eyJhbGciOiJIUzI1NiJ9.e30.abc'],
]);

it('allows ordinary words and short codes', function (): void {
    expect(FixtureLint::violations('{"verbiage": "Test approval message", "auth_code": "AB12CD", "zip": "12345"}'))
        ->toBe([]);
});
