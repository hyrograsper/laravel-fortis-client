<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Support\TransactionApiId;

it('accepts letters, digits, dot, underscore and dash up to 36 characters', function (string $value): void {
    expect(TransactionApiId::validate($value))->toBe($value);
})->with([
    'one character' => ['a'],
    'mixed' => ['Refund_42.attempt-1'],
    'thirty six' => [str_repeat('a', 36)],
]);

it('rejects anything else', function (string $value): void {
    expect(fn (): string => TransactionApiId::validate($value))->toThrow(
        InvalidArgumentException::class,
        'The Fortis transaction_api_id must be 1 to 36 letters, digits, ".", "_" or "-".',
    );
})->with([
    'empty' => [''],
    'thirty seven' => [str_repeat('a', 37)],
    'space' => ['refund 1'],
    'slash' => ['refund/1'],
    'trailing newline' => ["refund-1\n"],
    'leading newline' => ["\nrefund-1"],
    'non ascii' => ['refünd'],
]);
