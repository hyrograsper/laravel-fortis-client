<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Data;

use Hyrograsper\Fortis\Http\Payload;

/**
 * A row of the transaction_references expansion: links a parent transaction to a
 * child such as an approved refund. Declined refunds are not listed by Fortis.
 */
final readonly class TransactionReference
{
    public function __construct(
        public ?string $id,
        public ?string $transactionId,
        public ?string $previousTransactionId,
        public ?int $transactionAmount,
        public ?int $previousTransactionAmount,
        public ?string $referenceType,
        public ?int $createdTs,
    ) {}

    public static function fromPayload(Payload $row): self
    {
        return new self(
            id: $row->string('id'),
            transactionId: $row->string('transaction_id'),
            previousTransactionId: $row->string('previous_transaction_id'),
            transactionAmount: $row->integer('transaction_amount'),
            previousTransactionAmount: $row->integer('previous_transaction_amount'),
            referenceType: $row->string('reference_type'),
            createdTs: $row->integer('created_ts'),
        );
    }
}
