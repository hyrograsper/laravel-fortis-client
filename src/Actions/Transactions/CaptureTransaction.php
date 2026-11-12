<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;
use Hyrograsper\Fortis\Support\Amount;

/**
 * Completes (captures) a previously authorized transaction, fully or partially.
 */
final readonly class CaptureTransaction
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
    ) {}

    public function handle(
        string $transactionId,
        int $amount,
        ?string $orderNumber = null,
        ?string $customerId = null,
    ): FortisTransaction {
        $id = Path::segment($transactionId, 'transaction id');

        $body = [
            'location_id' => $this->config->locationId,
            'transaction_amount' => Amount::atLeast($amount, 1),
        ];

        if ($orderNumber !== null) {
            $body['order_number'] = $orderNumber;
        }

        if ($customerId !== null) {
            $body['customer_id'] = $customerId;
        }

        $payload = $this->client->patch("/v1/transactions/{$id}/auth-complete", $body);

        return FortisTransaction::fromPayload($payload->data());
    }
}
