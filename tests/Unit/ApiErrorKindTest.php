<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Exceptions\ApiErrorKind;

it('classifies statuses', function (int $status, ApiErrorKind $kind): void {
    expect(ApiErrorKind::fromStatus($status))->toBe($kind);
})->with([
    [301, ApiErrorKind::Unexpected],
    [399, ApiErrorKind::Unexpected],
    [400, ApiErrorKind::Client],
    [401, ApiErrorKind::Unauthenticated],
    [403, ApiErrorKind::Privilege],
    [404, ApiErrorKind::NotFound],
    [409, ApiErrorKind::Client],
    [422, ApiErrorKind::Validation],
    [429, ApiErrorKind::RateLimited],
    [499, ApiErrorKind::Client],
    [500, ApiErrorKind::Server],
    [599, ApiErrorKind::Server],
    [600, ApiErrorKind::Unexpected],
]);
