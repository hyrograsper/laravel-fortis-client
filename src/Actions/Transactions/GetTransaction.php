<?php

declare(strict_types=1);

namespace Hyrograsper\Fortis\Actions\Transactions;

use Hyrograsper\Fortis\Data\FortisTransaction;
use Hyrograsper\Fortis\Enums\TransactionExpand;
use Hyrograsper\Fortis\Http\FortisHttpClient;
use Hyrograsper\Fortis\Http\Path;

final readonly class GetTransaction
{
    public function __construct(private FortisHttpClient $client) {}

    public function handle(string $transactionId, TransactionExpand ...$expand): FortisTransaction
    {
        $id = Path::segment($transactionId, 'transaction id');

        $payload = $this->client->get("/v1/transactions/{$id}", $this->query($expand));

        return FortisTransaction::fromPayload($payload->data());
    }

    /**
     * @param  array<TransactionExpand>  $expand
     * @return array<string, string>
     */
    private function query(array $expand): array
    {
        if ($expand === []) {
            return [];
        }

        $values = array_unique(array_map(static fn (TransactionExpand $item): string => $item->value, $expand));

        return ['expand' => implode(',', $values)];
    }
}
