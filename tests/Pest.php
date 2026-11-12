<?php

declare(strict_types=1);

use Hyrograsper\Fortis\Tests\TestCase;

pest()->extend(TestCase::class)->in('Unit', 'Feature', 'Arch');

/**
 * @return array<string, mixed>
 */
function fortisTestConfig(array $overrides = []): array
{
    $config = array_replace_recursive([
        'environment' => 'sandbox',
        'user_id' => 'test-user-id',
        'api_key' => 'test-api-key-not-real',
        'developer_id' => 'test-developer-id',
        'location_id' => 'test-location-id',
        'product_transaction_id' => 'test-product-transaction-id',
        'terminal_product_transaction_id' => null,
        'timeout' => 30,
        'connect_timeout' => 10,
        'retry' => [
            'attempts' => 3,
            'delay' => 0,
            'exponential_backoff' => false,
            'max_delay' => 0,
            'on_connection_error' => true,
            'on_status_codes' => [429, 502, 503, 504],
        ],
        'debug' => false,
    ], $overrides);

    if (is_array($overrides['retry'] ?? null) && array_key_exists('on_status_codes', $overrides['retry'])) {
        $config['retry']['on_status_codes'] = $overrides['retry']['on_status_codes'];
    }

    return $config;
}

/**
 * @return array<string, mixed>
 */
function fortisFixture(string $name): array
{
    $contents = file_get_contents(__DIR__."/Fixtures/{$name}.json");

    if ($contents === false) {
        throw new RuntimeException("Fixture {$name} not found.");
    }

    $decoded = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

    if (! is_array($decoded)) {
        throw new RuntimeException("Fixture {$name} is not a JSON object.");
    }

    return $decoded;
}
