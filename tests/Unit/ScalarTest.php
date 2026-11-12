<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Support\Scalar;

it('reads integers from ints and trimmed numeric strings', function (mixed $value, ?int $expected): void {
    expect(Scalar::integer($value))->toBe($expected);
})->with([
    [42, 42],
    ['42', 42],
    [' 42 ', 42],
    ['-7', -7],
    ['', null],
    ['4.2', null],
    ['42abc', null],
    [4.2, null],
    [null, null],
    [false, null],
]);

it('reads non empty strings and keeps their original value', function (mixed $value, ?string $expected): void {
    expect(Scalar::string($value))->toBe($expected);
})->with([
    ['abc', 'abc'],
    [' abc ', ' abc '],
    [1234, '1234'],
    ['', null],
    ['   ', null],
    [null, null],
    [1.5, null],
    [true, null],
]);
