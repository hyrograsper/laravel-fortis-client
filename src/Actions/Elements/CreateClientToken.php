<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Elements;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Support\Amount;

final readonly class CreateClientToken
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
    ) {}

    public function handle(int $amount, ElementsAction $action): ClientToken
    {
        $payload = $this->client->post('/v1/elements/transaction/intention', [
            'action' => $action->value,
            'digitalWalletsOnly' => false,
            'methods' => [
                ['type' => 'cc', 'product_transaction_id' => $this->config->productTransactionId],
            ],
            'amount' => Amount::atLeast($amount, 0),
            'location_id' => $this->config->locationId,
        ]);

        return new ClientToken($payload->data()->requiredString('client_token'));
    }
}
