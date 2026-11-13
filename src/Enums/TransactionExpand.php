<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Enums;

/**
 * Related data GET /v1/transactions/{id} can include. Fortis applies only the last
 * of repeated expand[] parameters, so these are sent as one comma separated value.
 */
enum TransactionExpand: string
{
    case TransactionReferences = 'transaction_references';
    case IsRefundable = 'is_refundable';
    case IsVoidable = 'is_voidable';
    case IsCompletable = 'is_completable';
    case IsSettled = 'is_settled';
}
