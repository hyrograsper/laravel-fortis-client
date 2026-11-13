<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Config\Environment;
use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Config\WriteRetryMode;
use Hyrograsper\Fortis\Exceptions\InvalidFortisConfiguration;

it('builds a sandbox config from the config array', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig());

    expect($config->environment)->toBe(Environment::Sandbox)
        ->and($config->baseUrl())->toBe('https://api.sandbox.fortis.tech')
        ->and($config->userId)->toBe('test-user-id')
        ->and($config->apiKey())->toBe('test-api-key-not-real')
        ->and($config->developerId)->toBe('test-developer-id')
        ->and($config->locationId)->toBe('test-location-id')
        ->and($config->productTransactionId)->toBe('test-product-transaction-id')
        ->and($config->terminalProductTransactionId)->toBeNull()
        ->and($config->timeoutSeconds)->toBe(30)
        ->and($config->connectTimeoutSeconds)->toBe(10)
        ->and($config->debug)->toBeFalse()
        ->and($config->retry->attempts)->toBe(3)
        ->and($config->retry->onConnectionError)->toBeTrue()
        ->and($config->retry->statusCodes)->toBe([429, 502, 503, 504]);
});

it('uses the production base url for the production environment', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['environment' => 'production']));

    expect($config->environment)->toBe(Environment::Production)
        ->and($config->baseUrl())->toBe('https://api.fortis.tech');
});

it('keeps an optional terminal product transaction id', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['terminal_product_transaction_id' => 'test-terminal-product']));

    expect($config->terminalProductTransactionId)->toBe('test-terminal-product');
});

it('treats an empty terminal product transaction id as absent', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['terminal_product_transaction_id' => '']));

    expect($config->terminalProductTransactionId)->toBeNull();
});

it('rejects a missing or empty required value and names only the key', function (string $key, mixed $value): void {
    $values = fortisTestConfig();
    $values[$key] = $value;

    expect(fn (): FortisConfig => FortisConfig::fromArray($values))
        ->toThrow(InvalidFortisConfiguration::class, "fortis.{$key}");
})->with([
    ['user_id', null],
    ['user_id', ''],
    ['api_key', null],
    ['api_key', '   '],
    ['developer_id', null],
    ['location_id', null],
    ['product_transaction_id', null],
    ['product_transaction_id', 123],
]);

it('never puts a credential value in a configuration error', function (): void {
    $values = fortisTestConfig(['environment' => 'staging']);

    try {
        FortisConfig::fromArray($values);
    } catch (InvalidFortisConfiguration $exception) {
        expect($exception->getMessage())
            ->toContain('fortis.environment')
            ->not->toContain('staging')
            ->not->toContain('test-api-key-not-real');

        return;
    }

    $this->fail('Expected an InvalidFortisConfiguration exception.');
});

it('keeps the api key out of dumps and json', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig());

    expect(print_r($config, true))->not->toContain('test-api-key-not-real')
        ->and(json_encode($config, JSON_THROW_ON_ERROR))->not->toContain('test-api-key-not-real')
        ->and($config->__debugInfo())->toMatchArray(['apiKey' => '[redacted]', 'locationId' => 'test-location-id']);
});

it('parses numeric strings from the environment', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig([
        'timeout' => '45',
        'connect_timeout' => '5',
        'retry' => ['attempts' => '2', 'delay' => '250', 'max_delay' => '1000', 'on_status_codes' => '429, 503'],
    ]));

    expect($config->timeoutSeconds)->toBe(45)
        ->and($config->connectTimeoutSeconds)->toBe(5)
        ->and($config->retry->attempts)->toBe(2)
        ->and($config->retry->delayMilliseconds)->toBe(250)
        ->and($config->retry->maxDelayMilliseconds)->toBe(1000)
        ->and($config->retry->statusCodes)->toBe([429, 503]);
});

it('rejects invalid numbers', function (array $overrides, string $key): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig($overrides)))
        ->toThrow(InvalidFortisConfiguration::class, $key);
})->with([
    'non numeric timeout' => [['timeout' => 'soon'], 'fortis.timeout'],
    'zero timeout' => [['timeout' => 0], 'fortis.timeout'],
    'zero connect timeout' => [['connect_timeout' => 0], 'fortis.connect_timeout'],
    'zero attempts' => [['retry' => ['attempts' => 0]], 'fortis.retry.attempts'],
    'negative delay' => [['retry' => ['delay' => -1]], 'fortis.retry.delay'],
    'float delay' => [['retry' => ['delay' => 1.5]], 'fortis.retry.delay'],
    'non numeric status code' => [['retry' => ['on_status_codes' => '429,abc']], 'fortis.retry.on_status_codes'],
    'status code out of range' => [['retry' => ['on_status_codes' => [99]]], 'fortis.retry.on_status_codes'],
    'status code too large' => [['retry' => ['on_status_codes' => [600]]], 'fortis.retry.on_status_codes'],
]);

it('accepts boundary status codes', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['retry' => ['on_status_codes' => [100, 599]]]));

    expect($config->retry->statusCodes)->toBe([100, 599]);
});

it('rejects non boolean flags', function (array $overrides, string $key): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig($overrides)))
        ->toThrow(InvalidFortisConfiguration::class, $key);
})->with([
    'debug' => [['debug' => 'yes'], 'fortis.debug'],
    'exponential backoff' => [['retry' => ['exponential_backoff' => 1]], 'fortis.retry.exponential_backoff'],
    'connection retry' => [['retry' => ['on_connection_error' => 'true']], 'fortis.retry.on_connection_error'],
]);

it('reads boolean flags', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig([
        'debug' => true,
        'retry' => ['exponential_backoff' => true, 'on_connection_error' => false],
    ]));

    expect($config->debug)->toBeTrue()
        ->and($config->retry->exponentialBackoff)->toBeTrue()
        ->and($config->retry->onConnectionError)->toBeFalse();
});

it('uses a fixed retry delay without backoff', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['retry' => ['delay' => 200, 'max_delay' => 300]]));

    expect($config->retry->delayForAttempt(1))->toBe(200)
        ->and($config->retry->delayForAttempt(4))->toBe(200);
});

it('grows the retry delay with backoff up to the maximum', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig([
        'retry' => ['delay' => 200, 'max_delay' => 500, 'exponential_backoff' => true],
    ]));

    expect($config->retry->delayForAttempt(1))->toBe(200)
        ->and($config->retry->delayForAttempt(2))->toBe(400)
        ->and($config->retry->delayForAttempt(3))->toBe(500);
});

it('decides which statuses are retried', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['retry' => ['on_status_codes' => [503]]]));

    expect($config->retry->retriesStatus(503))->toBeTrue()
        ->and($config->retry->retriesStatus(500))->toBeFalse();
});

it('accepts the lowest allowed numbers', function (): void {
    $config = FortisConfig::fromArray(fortisTestConfig([
        'timeout' => 1,
        'connect_timeout' => 1,
        'retry' => ['attempts' => 1, 'delay' => 0, 'max_delay' => 0],
    ]));

    expect($config->timeoutSeconds)->toBe(1)
        ->and($config->connectTimeoutSeconds)->toBe(1)
        ->and($config->retry->attempts)->toBe(1)
        ->and($config->retry->delayMilliseconds)->toBe(0)
        ->and($config->retry->maxDelayMilliseconds)->toBe(0);
});

it('requires an environment', function (): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig(['environment' => null])))
        ->toThrow(InvalidFortisConfiguration::class, 'fortis.environment');
});

it('rejects a negative max delay', function (): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig(['retry' => ['max_delay' => -1]])))
        ->toThrow(InvalidFortisConfiguration::class, 'fortis.retry.max_delay');
});

it('rejects a retry section that is not an array', function (): void {
    $values = fortisTestConfig();
    $values['retry'] = 'often';

    expect(fn (): FortisConfig => FortisConfig::fromArray($values))
        ->toThrow(InvalidFortisConfiguration::class, 'fortis.retry');
});

it('rejects status codes that are neither a list nor a string', function (): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig(['retry' => ['on_status_codes' => 503]])))
        ->toThrow(InvalidFortisConfiguration::class, 'fortis.retry.on_status_codes');
});

it('retries writes only when it is safe by default', function (): void {
    $retry = fortisTestConfig()['retry'];
    unset($retry['writes']);

    $config = FortisConfig::fromArray([...fortisTestConfig(), 'retry' => $retry]);

    expect($config->retry->writes)->toBe(WriteRetryMode::Safe)
        ->and((require dirname(__DIR__, 2).'/config/fortis.php')['retry']['writes'])->toBe('safe');
});

it('reads the write retry mode', function (string $value, WriteRetryMode $mode): void {
    $config = FortisConfig::fromArray(fortisTestConfig(['retry' => ['writes' => $value]]));

    expect($config->retry->writes)->toBe($mode);
})->with([
    ['off', WriteRetryMode::Off],
    ['safe', WriteRetryMode::Safe],
]);

it('rejects an unknown write retry mode', function (mixed $value): void {
    expect(fn (): FortisConfig => FortisConfig::fromArray(fortisTestConfig(['retry' => ['writes' => $value]])))
        ->toThrow(InvalidFortisConfiguration::class, 'The Fortis configuration value [fortis.retry.writes] must be one of: safe, off.');
})->with(['always', true]);
