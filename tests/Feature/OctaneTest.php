<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Actions\Transactions\GetTransaction;
use Hyrograsper\Fortis\Actions\Transactions\RefundTransaction;
use Hyrograsper\Fortis\Facades\Fortis as FortisFacade;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
 * A long-lived worker keeps the container between requests. These tests run the
 * same code twice in one process with changed configuration and assert that the
 * second call sees the new values, so nothing is snapshotted in a shared instance.
 */

it('uses the new environment and credentials on the next resolution of an action', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/captured'))]);

    app(GetTransaction::class)->handle('0000000000000000000000a1');

    config()->set('fortis.environment', 'production');
    config()->set('fortis.api_key', 'rotated-test-key');

    app(GetTransaction::class)->handle('0000000000000000000000a1');

    $recorded = Http::recorded()->map(fn (array $pair): Request => $pair[0])->values();

    expect($recorded[0]->url())->toStartWith('https://api.sandbox.fortis.tech/')
        ->and($recorded[0]->header('user-api-key'))->toBe(['test-api-key-not-real'])
        ->and($recorded[1]->url())->toStartWith('https://api.fortis.tech/')
        ->and($recorded[1]->header('user-api-key'))->toBe(['rotated-test-key']);
});

it('uses the new location on the next call through the facade', function (): void {
    Http::fake(['*' => Http::response(fortisFixture('transactions/refunded'))]);

    FortisFacade::refundTransaction('0000000000000000000000a1', 100);

    config()->set('fortis.location_id', 'second-location-id');

    FortisFacade::refundTransaction('0000000000000000000000a1', 100);

    $locations = Http::recorded()->map(fn (array $pair): mixed => $pair[0]['location_id'])->values()->all();

    expect($locations)->toBe(['test-location-id', 'second-location-id']);
});

it('resolves a new action instance every time', function (): void {
    expect(app(RefundTransaction::class))->not->toBe(app(RefundTransaction::class));
});
