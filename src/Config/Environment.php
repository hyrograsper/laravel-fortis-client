<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Config;

enum Environment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';

    public function baseUrl(): string
    {
        return match ($this) {
            self::Sandbox => 'https://api.sandbox.fortis.tech',
            self::Production => 'https://api.fortis.tech',
        };
    }
}
