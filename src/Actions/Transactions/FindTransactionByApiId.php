<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Support\TransactionApiId;

/**
 * Looks up a transaction by the transaction_api_id the caller gave it. The id is
 * unique per location, so only a transaction of the configured location matches.
 */
final readonly class FindTransactionByApiId
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
    ) {}

    public function handle(string $transactionApiId): ?FortisTransaction
    {
        $payload = $this->client->get('/v1/transactions', [
            'filter' => ['transaction_api_id' => TransactionApiId::validate($transactionApiId)],
        ]);

        $rows = $payload->items('list') ?? throw InvalidFortisResponse::missingField('list');

        foreach ($rows as $row) {
            $transaction = FortisTransaction::fromPayload($row);

            if ($transaction->locationId === $this->config->locationId) {
                return $transaction;
            }
        }

        return null;
    }
}
