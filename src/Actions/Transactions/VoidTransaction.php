<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Exceptions\FortisApiException;
use Hyrograsper\Fortis\Exceptions\InvalidFortisResponse;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;
use Hyrograsper\Fortis\Http\WriteRetry;

/**
 * Voids an authorization so the hold on the card is released.
 *
 * The result is returned only when Fortis confirms that this transaction is now
 * voided (status 201). Fortis rejects a second void with a 422 "Transaction is not
 * voidable"; after an attempt with an unknown outcome, that rejection is resolved by
 * reading the transaction: if it is now voided, the earlier attempt went through.
 */
final readonly class VoidTransaction
{
    public function __construct(
        private FortisHttpClient $client,
        private WriteRetry $retry,
        private GetTransaction $get,
    ) {}

    public function handle(string $transactionId): FortisTransaction
    {
        $path = '/v1/transactions/'.Path::segment($transactionId, 'transaction id').'/void';

        $transaction = $this->retry->run(
            'PUT',
            $path,
            fn (): FortisTransaction => FortisTransaction::fromPayload($this->client->put($path)->data()),
            fn (FortisApiException $rejection): ?FortisTransaction => $this->earlierAttempt($rejection, $transactionId),
        );

        if (! $this->isVoided($transaction, $transactionId)) {
            throw InvalidFortisResponse::voidNotConfirmed($transactionId);
        }

        return $transaction;
    }

    private function earlierAttempt(FortisApiException $rejection, string $transactionId): ?FortisTransaction
    {
        if (! $rejection->hasFieldError('action', 'not voidable')) {
            return null;
        }

        $transaction = $this->get->handle($transactionId);

        if (! $this->isVoided($transaction, $transactionId)) {
            return null;
        }

        return $transaction;
    }

    private function isVoided(FortisTransaction $transaction, string $transactionId): bool
    {
        if ($transaction->id !== $transactionId) {
            return false;
        }

        return $transaction->status() === StatusCode::Voided;
    }
}
