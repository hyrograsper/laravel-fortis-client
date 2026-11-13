<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Elements;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\WriteRetry;
use Hyrograsper\Fortis\Support\Amount;

/**
 * Creates an Elements transaction intention. It has no idempotency key, so it is
 * resent only when Fortis provably did not process it.
 */
final readonly class CreateClientToken
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
        private WriteRetry $retry,
    ) {}

    public function handle(int $amount, ElementsAction $action): ClientToken
    {
        $path = '/v1/elements/transaction/intention';

        $body = [
            'action' => $action->value,
            'digitalWalletsOnly' => false,
            'methods' => [
                ['type' => 'cc', 'product_transaction_id' => $this->config->productTransactionId],
            ],
            'amount' => Amount::atLeast($amount, 0),
            'location_id' => $this->config->locationId,
        ];

        return $this->retry->run(
            'POST',
            $path,
            fn (): ClientToken => new ClientToken($this->client->post($path, $body)->data()->requiredString('client_token')),
        );
    }
}
