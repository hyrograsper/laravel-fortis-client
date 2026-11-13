<?php

declare(strict_types=1);

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Hyrograsper\Fortis\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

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
            'writes' => 'safe',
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

/**
 * A connection failure as Laravel raises it from Guzzle 8: the cURL errno is only
 * in the message.
 */
function fortisConnectionFailure(int $errno): ConnectionException
{
    $message = "cURL error {$errno}: test failure (see https://curl.se/libcurl/c/libcurl-errors.html)";

    return new ConnectionException(
        $message,
        0,
        new ConnectException($message, new PsrRequest('PATCH', '/v1/test')),
    );
}

/**
 * Fakes Fortis with one step per request, in order. An int step fails the request
 * with that cURL errno; any other step is the response. Returns every request,
 * including the ones that failed to connect (Http::recorded() skips those).
 *
 * @param  list<mixed>  $steps
 * @return ArrayObject<int, Request>
 */
function fakeFortisSteps(array $steps): ArrayObject
{
    /** @var ArrayObject<int, Request> $requests */
    $requests = new ArrayObject;

    Http::fake(function (Request $request) use (&$steps, $requests): mixed {
        $requests[] = $request;

        if ($steps === []) {
            throw new RuntimeException('No more fake Fortis steps.');
        }

        $step = array_shift($steps);

        if (is_int($step)) {
            throw fortisConnectionFailure($step);
        }

        return $step;
    });

    return $requests;
}

/**
 * @param  ArrayObject<int, Request>  $requests
 * @return list<string>
 */
function fortisRequestLines(ArrayObject $requests): array
{
    return array_map(
        static fn (Request $request): string => "{$request->method()} {$request->url()}",
        array_values($requests->getArrayCopy()),
    );
}
