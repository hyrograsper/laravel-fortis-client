<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;
use Hyrograsper\Fortis\Http\WriteRetry;
use Hyrograsper\Fortis\Support\Amount;
use Hyrograsper\Fortis\Support\TransactionApiId;

/**
 * Refunds a previous transaction, fully or partially, and returns the refund
 * transaction. Fortis answers a declined refund with HTTP 200, so check
 * isRefunded() or isDeclined() on the result.
 *
 * The caller's transaction_api_id makes a replay detectable: Fortis rejects a
 * second refund with the same id. A declined refund uses up its id too, so a
 * deliberate new attempt needs a new id.
 */
final readonly class RefundTransaction
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
        private WriteRetry $retry,
        private FindTransactionByApiId $find,
    ) {}

    public function handle(string $transactionId, int $amount, string $transactionApiId): FortisTransaction
    {
        $path = '/v1/transactions/'.Path::segment($transactionId, 'transaction id').'/refund';

        $body = [
            'transaction_amount' => Amount::atLeast($amount, 1),
            'location_id' => $this->config->locationId,
            'transaction_api_id' => TransactionApiId::validate($transactionApiId),
        ];

        return $this->retry->run(
            'PATCH',
            $path,
            fn (): FortisTransaction => FortisTransaction::fromPayload($this->client->patch($path, $body)->data()),
            fn (FortisApiException $rejection): ?FortisTransaction => $this->earlierAttempt($rejection, $transactionApiId, $amount),
        );
    }

    private function earlierAttempt(FortisApiException $rejection, string $transactionApiId, int $amount): ?FortisTransaction
    {
        if (! $rejection->hasFieldError('transaction_api_id', 'already exists')) {
            return null;
        }

        $refund = $this->find->handle($transactionApiId);

        if ($refund?->transactionAmount !== $amount) {
            return null;
        }

        return $refund;
    }
}
