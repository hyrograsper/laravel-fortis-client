<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Config;

use Hyrograsper\Fortis\Exceptions\InvalidFortisConfiguration;
use SensitiveParameter;

final readonly class FortisConfig
{
    public function __construct(
        public Environment $environment,
        public string $userId,
        #[SensitiveParameter]
        private string $apiKey,
        public string $developerId,
        public string $locationId,
        public string $productTransactionId,
        public ?string $terminalProductTransactionId,
        public int $timeoutSeconds,
        public int $connectTimeoutSeconds,
        public RetryPolicy $retry,
        public bool $debug,
    ) {}

    /**
     * @param  array<mixed>  $config
     */
    public static function fromArray(#[SensitiveParameter] array $config): self
    {
        $reader = new ConfigReader($config);

        $environment = Environment::tryFrom($reader->requiredString('environment'));

        if ($environment === null) {
            throw InvalidFortisConfiguration::invalid('environment', 'one of: sandbox, production');
        }

        return new self(
            environment: $environment,
            userId: $reader->requiredString('user_id'),
            apiKey: $reader->requiredString('api_key'),
            developerId: $reader->requiredString('developer_id'),
            locationId: $reader->requiredString('location_id'),
            productTransactionId: $reader->requiredString('product_transaction_id'),
            terminalProductTransactionId: $reader->optionalString('terminal_product_transaction_id'),
            timeoutSeconds: $reader->integer('timeout', 1),
            connectTimeoutSeconds: $reader->integer('connect_timeout', 1),
            retry: RetryPolicy::fromReader($reader->nested('retry')),
            debug: $reader->boolean('debug'),
        );
    }

    public function baseUrl(): string
    {
        return $this->environment->baseUrl();
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        /** @var array<string, mixed> $properties */
        $properties = get_object_vars($this);

        return [...$properties, 'apiKey' => '[redacted]'];
    }
}
