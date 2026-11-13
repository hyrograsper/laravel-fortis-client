<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Config\FortisConfig;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;
use Hyrograsper\Fortis\Http\WriteRetry;
use Hyrograsper\Fortis\Support\Amount;

/**
 * Completes (captures) a previously authorized transaction, fully or partially.
 *
 * Fortis allows one capture per authorization and rejects a second one with a
 * 422 "Cannot Auth complete a non-auth-only transaction". After an attempt with an
 * unknown outcome, that rejection is resolved by reading the transaction: if it is
 * now captured (status 101) for this amount, the earlier attempt went through.
 */
final readonly class CaptureTransaction
{
    public function __construct(
        private FortisHttpClient $client,
        private FortisConfig $config,
        private WriteRetry $retry,
        private GetTransaction $get,
    ) {}

    public function handle(
        string $transactionId,
        int $amount,
        ?string $orderNumber = null,
        ?string $customerId = null,
    ): FortisTransaction {
        $path = '/v1/transactions/'.Path::segment($transactionId, 'transaction id').'/auth-complete';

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

        return $this->retry->run(
            'PATCH',
            $path,
            fn (): FortisTransaction => FortisTransaction::fromPayload($this->client->patch($path, $body)->data()),
            fn (FortisApiException $rejection): ?FortisTransaction => $this->earlierAttempt($rejection, $transactionId, $amount),
        );
    }

    private function earlierAttempt(FortisApiException $rejection, string $transactionId, int $amount): ?FortisTransaction
    {
        if (! $rejection->hasFieldError('action', 'non-auth-only')) {
            return null;
        }

        $transaction = $this->get->handle($transactionId);

        if ($transaction->status() !== StatusCode::Approved) {
            return null;
        }

        if ($transaction->transactionAmount !== $amount) {
            return null;
        }

        return $transaction;
    }
}
