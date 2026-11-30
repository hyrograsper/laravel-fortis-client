<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Http;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\FortisConnectionException;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

final readonly class FortisHttpClient
{
    public function __construct(
        private Factory $http,
        private FortisConfig $config,
        private LoggerInterface $logger,
    ) {}

    /**
     * A read, retried on the configured connection errors and statuses.
     *
     * @param  array<string, scalar|array<string, scalar>>  $query
     */
    public function get(string $path, array $query = []): Payload
    {
        return $this->send('GET', $path, $this->retrying($this->request()), ['query' => $query]);
    }

    /**
     * A write, sent exactly once. Whether it may be sent again is the caller's
     * decision (see WriteRetry); failures say whether Fortis may have processed it.
     *
     * @param  array<string, mixed>  $body
     */
    public function post(string $path, array $body): Payload
    {
        return $this->send('POST', $path, $this->request(), ['json' => $this->jsonObject($body)]);
    }

    /**
     * A write, sent exactly once. See post().
     *
     * @param  array<string, mixed>  $body
     */
    public function patch(string $path, array $body): Payload
    {
        return $this->send('PATCH', $path, $this->request(), ['json' => $this->jsonObject($body)]);
    }

    /**
     * A write, sent exactly once. See post().
     *
     * @param  array<string, mixed>  $body
     */
    public function put(string $path, array $body = []): Payload
    {
        return $this->send('PUT', $path, $this->request(), ['json' => $this->jsonObject($body)]);
    }

    /**
     * A GET that intermediaries must not answer from a cache, for polling endpoints.
     */
    public function getUncached(string $path): Payload
    {
        $request = $this->retrying($this->request())->withHeaders([
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
        ]);

        return $this->send('GET', $path, $request, ['query' => ['_' => bin2hex(random_bytes(8))]]);
    }

    /**
     * Fortis expects a JSON object; an empty PHP array would encode as [].
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>|stdClass
     */
    private function jsonObject(array $body): array|stdClass
    {
        return $body === [] ? new stdClass : $body;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function send(string $method, string $path, PendingRequest $request, array $options): Payload
    {
        try {
            $response = $request->send($method, $path, $options);
        } catch (ConnectionException $exception) {
            throw FortisConnectionException::during($method, $path, $exception);
        }

        $this->log($method, $path, $response);

        if (! $response->successful()) {
            throw FortisApiException::fromResponse($method, $path, $response);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw InvalidFortisResponse::notAnObject($method, $path);
        }

        return new Payload($body);
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->createPendingRequest()
            ->baseUrl($this->config->baseUrl())
            ->withHeaders([
                'user-id' => $this->config->userId,
                'user-api-key' => $this->config->apiKey(),
                'developer-id' => $this->config->developerId,
            ])
            ->acceptJson()
            ->timeout($this->config->timeoutSeconds)
            ->connectTimeout($this->config->connectTimeoutSeconds);
    }

    private function retrying(PendingRequest $request): PendingRequest
    {
        $retry = $this->config->retry;

        return $request->retry(
            $retry->attempts,
            static fn (int $attempt): int => $retry->delayForAttempt($attempt),
            $this->shouldRetry(...),
            throw: false,
        );
    }

    private function shouldRetry(Throwable $exception): bool
    {
        if ($exception instanceof ConnectionException) {
            return $this->config->retry->onConnectionError;
        }

        if ($exception instanceof RequestException) {
            return $this->config->retry->retriesStatus($exception->response->status());
        }

        return false;
    }

    private function log(string $method, string $path, Response $response): void
    {
        if (! $this->config->debug) {
            return;
        }

        $this->logger->debug('Fortis API request', [
            'method' => $method,
            'path' => $path,
            'status' => $response->status(),
        ]);
    }
}
