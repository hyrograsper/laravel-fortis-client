<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis;

use Hyrograsper\Fortis\Config\FortisConfig;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Override;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class FortisServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-fortis-client')
            ->hasConfigFile('fortis');
    }

    #[Override]
    public function packageRegistered(): void
    {
        $this->app->bind(
            FortisConfig::class,
            static function (Application $app): FortisConfig {
                $config = $app->make(Repository::class)->get('fortis', []);

                return FortisConfig::fromArray(is_array($config) ? $config : []);
            },
        );
    }
}
