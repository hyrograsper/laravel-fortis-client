<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Data;

use Hyrograsper\Fortis\Enums\AvsResponse;
use Hyrograsper\Fortis\Enums\CvvResponse;
use Hyrograsper\Fortis\Enums\ReasonCode;
use Hyrograsper\Fortis\Enums\StatusCode;
use Hyrograsper\Fortis\Http\Payload;

/**
 * A Fortis transaction. Amounts are in the smallest currency unit. Enum-like
 * fields keep the raw value Fortis sent, so unknown codes are never lost.
 */
final readonly class FortisTransaction
{
    /**
     * @param  list<TransactionReference>  $transactionReferences  only with TransactionExpand::TransactionReferences
     * @param  array<mixed>  $attributes
     */
    public function __construct(
        public string $id,
        public ?int $statusCode,
        public ?int $reasonCodeId,
        public ?int $typeId,
        public ?int $transactionAmount,
        public ?int $authAmount,
        public ?string $authCode,
        public ?string $accountType,
        public ?string $lastFour,
        public ?string $firstSix,
        public ?string $accountHolderName,
        public ?string $paymentMethod,
        public ?string $avs,
        public ?string $cvvResponse,
        public ?string $verbiage,
        public ?string $transactionApiId,
        public ?string $orderNumber,
        public ?string $locationId,
        public ?string $batch,
        public ?string $transactionBatchId,
        public ?string $entryModeId,
        public ?bool $refundable,
        public ?bool $voidable,
        public ?bool $completable,
        public ?bool $settled,
        public array $transactionReferences,
        public array $attributes,
    ) {}

    public static function fromPayload(Payload $data): self
    {
        return new self(
            id: $data->requiredString('id'),
            statusCode: $data->integer('status_code'),
            reasonCodeId: $data->integer('reason_code_id'),
            typeId: $data->integer('type_id'),
            transactionAmount: $data->integer('transaction_amount'),
            authAmount: $data->integer('auth_amount'),
            authCode: $data->string('auth_code'),
            accountType: $data->string('account_type'),
            lastFour: $data->string('last_four'),
            firstSix: $data->string('first_six'),
            accountHolderName: $data->string('account_holder_name'),
            paymentMethod: $data->string('payment_method'),
            avs: $data->string('avs'),
            cvvResponse: $data->string('cvv_response'),
            verbiage: $data->string('verbiage'),
            transactionApiId: $data->string('transaction_api_id'),
            orderNumber: $data->string('order_number'),
            locationId: $data->string('location_id'),
            batch: $data->string('batch'),
            transactionBatchId: $data->string('transaction_batch_id'),
            entryModeId: $data->string('entry_mode_id'),
            refundable: $data->boolean('is_refundable'),
            voidable: $data->boolean('is_voidable'),
            completable: $data->boolean('is_completable'),
            settled: $data->boolean('is_settled'),
            transactionReferences: array_map(
                TransactionReference::fromPayload(...),
                $data->items('transaction_references') ?? [],
            ),
            attributes: $data->toArray(),
        );
    }

    public function status(): ?StatusCode
    {
        return StatusCode::tryFromNullable($this->statusCode);
    }

    public function reason(): ?ReasonCode
    {
        return ReasonCode::tryFromNullable($this->reasonCodeId);
    }

    public function avsResult(): ?AvsResponse
    {
        return AvsResponse::tryFromNullable($this->avs);
    }

    public function cvvResult(): ?CvvResponse
    {
        return CvvResponse::tryFromNullable($this->cvvResponse);
    }

    public function isSuccessful(): bool
    {
        return $this->status()?->isSuccessful() ?? false;
    }

    public function isCaptured(): bool
    {
        return $this->status()?->isCaptured() ?? false;
    }

    /**
     * An approved refund. Fortis answers a refund with HTTP 200 whether it was
     * approved or declined, so check this (or isDeclined()) on every refund.
     */
    public function isRefunded(): bool
    {
        return $this->status() === StatusCode::Refunded;
    }

    public function isDeclined(): bool
    {
        return $this->status() === StatusCode::Declined;
    }
}
