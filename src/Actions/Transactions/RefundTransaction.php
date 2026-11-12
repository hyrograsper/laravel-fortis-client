<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;
use Hyrograsper\Fortis\Support\Amount;

/**
 * Refunds a previous transaction, fully or partially, and returns the refund transaction.
 */
final readonly class RefundTransaction
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
    ) {}

    public function handle(string $transactionId, int $amount): FortisTransaction
    {
        $id = Path::segment($transactionId, 'transaction id');

        $payload = $this->client->patch("/v1/transactions/{$id}/refund", [
            'transaction_amount' => Amount::atLeast($amount, 1),
            'location_id' => $this->config->locationId,
        ]);

        return FortisTransaction::fromPayload($payload->data());
    }
}
