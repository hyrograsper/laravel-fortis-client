<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Tests;

use Hyrograsper\Fortis\FortisServiceProvider;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;
use Override;

abstract class TestCase extends Orchestra
{
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [FortisServiceProvider::class];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        $app['config']->set('fortis', fortisTestConfig());
    }
}
