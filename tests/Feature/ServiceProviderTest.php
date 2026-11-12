<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\FortisServiceProvider;
use Illuminate\Support\ServiceProvider;

it('publishes the config file', function (): void {
    $paths = ServiceProvider::pathsToPublish(FortisServiceProvider::class, 'fortis-client-config');

    expect(array_values($paths))->toBe([config_path('fortis.php')]);
});

it('resolves a fresh config object from the current configuration', function (): void {
    $first = app(FortisConfig::class);

    config()->set('fortis.location_id', 'changed-location-id');

    $second = app(FortisConfig::class);

    expect($first->locationId)->toBe('test-location-id')
        ->and($second->locationId)->toBe('changed-location-id')
        ->and($second)->not->toBe($first);
});
