<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;

final readonly class GetTransaction
{
    public function __construct(private FortisHttpClient $client) {}

    public function handle(string $transactionId): FortisTransaction
    {
        $id = Path::segment($transactionId, 'transaction id');

        $payload = $this->client->get("/v1/transactions/{$id}");

        return FortisTransaction::fromPayload($payload->data());
    }
}
