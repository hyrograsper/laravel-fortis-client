<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis;

use Hyrograsper\Fortis\Actions\Elements\CreateClientToken;
use Hyrograsper\Fortis\Actions\Transactions\CaptureTransaction;
use Hyrograsper\Fortis\Actions\Transactions\FindTransactionByApiId;
use Hyrograsper\Fortis\Actions\Transactions\GetTransaction;
use Hyrograsper\Fortis\Actions\Transactions\RefundTransaction;
use Hyrograsper\Fortis\Actions\Transactions\VoidTransaction;
use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Enums\TransactionExpand;
use Illuminate\Contracts\Container\Container;

/**
 * Entry point that composes the actions. It holds only the container and
 * resolves a fresh action per call, so configuration is never cached here.
 */
final readonly class Fortis
{
    public function __construct(private Container $container) {}

    public function createClientToken(int $amount, ElementsAction $action): ClientToken
    {
        return $this->container->make(CreateClientToken::class)->handle($amount, $action);
    }

    public function getTransaction(string $transactionId, TransactionExpand ...$expand): FortisTransaction
    {
        return $this->container->make(GetTransaction::class)->handle($transactionId, ...$expand);
    }

    public function findTransactionByApiId(string $transactionApiId): ?FortisTransaction
    {
        return $this->container->make(FindTransactionByApiId::class)->handle($transactionApiId);
    }

    public function captureTransaction(
        string $transactionId,
        int $amount,
        ?string $orderNumber = null,
        ?string $customerId = null,
    ): FortisTransaction {
        return $this->container->make(CaptureTransaction::class)->handle($transactionId, $amount, $orderNumber, $customerId);
    }

    public function refundTransaction(string $transactionId, int $amount, string $transactionApiId): FortisTransaction
    {
        return $this->container->make(RefundTransaction::class)->handle($transactionId, $amount, $transactionApiId);
    }

    public function voidTransaction(string $transactionId): FortisTransaction
    {
        return $this->container->make(VoidTransaction::class)->handle($transactionId);
    }
}
