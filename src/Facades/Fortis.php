<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Facades;

use Hyrograsper\Fortis\Data\ClientToken;
use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\ElementsAction;
use Hyrograsper\Fortis\Enums\TransactionExpand;
use Hyrograsper\Fortis\Fortis as FortisClient;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static ClientToken createClientToken(int $amount, ElementsAction $action)
 * @method static FortisTransaction getTransaction(string $transactionId, TransactionExpand ...$expand)
 * @method static FortisTransaction|null findTransactionByApiId(string $transactionApiId)
 * @method static FortisTransaction captureTransaction(string $transactionId, int $amount, ?string $orderNumber = null, ?string $customerId = null)
 * @method static FortisTransaction refundTransaction(string $transactionId, int $amount, string $transactionApiId)
 * @method static FortisTransaction voidTransaction(string $transactionId)
 *
 * @see FortisClient
 */
final class Fortis extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return FortisClient::class;
    }
}
