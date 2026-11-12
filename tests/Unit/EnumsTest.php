<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Enums\AvsResponse;
use Hyrograsper\Fortis\Enums\CvvResponse;
use Hyrograsper\Fortis\Enums\ReasonCode;
use Hyrograsper\Fortis\Enums\StatusCode;

describe('StatusCode', function (): void {
    it('reads known codes from ints and numeric strings', function (): void {
        expect(StatusCode::tryFromNullable(101))->toBe(StatusCode::Approved)
            ->and(StatusCode::tryFromNullable('102'))->toBe(StatusCode::AuthOnly);
    });

    it('returns null for empty, null and unknown values instead of throwing', function (mixed $value): void {
        expect(StatusCode::tryFromNullable($value))->toBeNull();
    })->with([null, '', ' ', 999, '999', 'abc', '101abc', 1.5, true, [[[]]]]);

    it('treats approved, auth only and settled as successful', function (StatusCode $code, bool $successful): void {
        expect($code->isSuccessful())->toBe($successful);
    })->with([
        [StatusCode::Approved, true],
        [StatusCode::AuthOnly, true],
        [StatusCode::Settled, true],
        [StatusCode::Refunded, false],
        [StatusCode::Voided, false],
        [StatusCode::Declined, false],
        [StatusCode::ChargeBack, false],
    ]);

    it('treats approved and settled as captured', function (StatusCode $code, bool $captured): void {
        expect($code->isCaptured())->toBe($captured);
    })->with([
        [StatusCode::Approved, true],
        [StatusCode::Settled, true],
        [StatusCode::AuthOnly, false],
        [StatusCode::Refunded, false],
        [StatusCode::Declined, false],
    ]);
});

describe('ReasonCode', function (): void {
    it('reads known codes and keeps a label per code', function (): void {
        expect(ReasonCode::tryFromNullable(1000))->toBe(ReasonCode::Approved)
            ->and(ReasonCode::tryFromNullable('1001'))->toBe(ReasonCode::AuthCompleted)
            ->and(ReasonCode::Approved->label())->toBe('CC - Approved')
            ->and(ReasonCode::DoNotHonor->label())->toBe('Do Not Honor');
    });

    it('keeps codes with the same label apart', function (): void {
        expect(ReasonCode::tryFromNullable(1500))->toBe(ReasonCode::GenericDecline)
            ->and(ReasonCode::tryFromNullable(1601))->toBe(ReasonCode::ProcessorGenericDecline)
            ->and(ReasonCode::GenericDecline->label())->toBe(ReasonCode::ProcessorGenericDecline->label());
    });

    it('returns null for empty, null and unknown values', function (mixed $value): void {
        expect(ReasonCode::tryFromNullable($value))->toBeNull();
    })->with([null, '', 1999, '1999', 'decline']);

    it('has a non empty label for every case', function (): void {
        foreach (ReasonCode::cases() as $case) {
            expect($case->label())->not->toBe('');
        }
    });
});

describe('AvsResponse', function (): void {
    it('reads the wire values Fortis sends', function (): void {
        expect(AvsResponse::tryFromNullable('GOOD'))->toBe(AvsResponse::Good)
            ->and(AvsResponse::tryFromNullable('BAD'))->toBe(AvsResponse::Bad)
            ->and(AvsResponse::tryFromNullable('STREET'))->toBe(AvsResponse::Street)
            ->and(AvsResponse::tryFromNullable('ZIP'))->toBe(AvsResponse::Zip);
    });

    it('returns null for empty, null and unknown values', function (mixed $value): void {
        expect(AvsResponse::tryFromNullable($value))->toBeNull();
    })->with([null, '', 'good', 'Y', 12]);

    it('only passes when street and zip both match', function (AvsResponse $response, bool $passes): void {
        expect($response->passes())->toBe($passes);
    })->with([
        [AvsResponse::Good, true],
        [AvsResponse::Bad, false],
        [AvsResponse::Street, false],
        [AvsResponse::Zip, false],
    ]);

    it('labels each response', function (): void {
        expect(AvsResponse::Good->label())->toBe('Street or zip are both good (if provided)')
            ->and(AvsResponse::Bad->label())->toBe('Both street and zip do not match')
            ->and(AvsResponse::Street->label())->toBe('Street does not match')
            ->and(AvsResponse::Zip->label())->toBe('Zip does not match');
    });
});

describe('CvvResponse', function (): void {
    it('reads the wire values Fortis sends', function (string $value, CvvResponse $expected): void {
        expect(CvvResponse::tryFromNullable($value))->toBe($expected);
    })->with([
        ['M', CvvResponse::Match],
        ['N', CvvResponse::NoMatch],
        ['P', CvvResponse::NotProcessed],
        ['S', CvvResponse::Unreadable],
        ['U', CvvResponse::IssuerNotParticipating],
        ['X', CvvResponse::NoResponse],
    ]);

    it('returns null for empty, null and unknown values', function (mixed $value): void {
        expect(CvvResponse::tryFromNullable($value))->toBeNull();
    })->with([null, '', 'm', 'Z', 1]);

    it('only fails on an explicit mismatch', function (CvvResponse $response, bool $failed): void {
        expect($response->failed())->toBe($failed);
    })->with([
        [CvvResponse::Match, false],
        [CvvResponse::NoMatch, true],
        [CvvResponse::NotProcessed, false],
        [CvvResponse::Unreadable, false],
        [CvvResponse::IssuerNotParticipating, false],
        [CvvResponse::NoResponse, false],
    ]);

    it('labels each response', function (): void {
        expect(CvvResponse::Match->label())->toBe('Match')
            ->and(CvvResponse::NoMatch->label())->toBe('No Match')
            ->and(CvvResponse::NotProcessed->label())->toBe('Not Processed')
            ->and(CvvResponse::Unreadable->label())->toBe('Unreadable')
            ->and(CvvResponse::IssuerNotParticipating->label())->toBe('Unknown, Issuer does not participate')
            ->and(CvvResponse::NoResponse->label())->toBe('Service Provider did not respond');
    });
});
