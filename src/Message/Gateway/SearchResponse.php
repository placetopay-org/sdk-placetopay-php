<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Traits\StatusTrait;

class SearchResponse extends Entity
{
    use StatusTrait;

    /**
     * @param TransactionInformation[] $transactions
     */
    public function __construct(
        Status $status,
        protected array $transactions = [],
    ) {
        $this->status = $status;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            status: self::parseEntity($data['status'] ?? null, Status::class) ?? new Status(),
            transactions: array_map(
                fn (array $transaction) => TransactionInformation::fromArray($transaction),
                array_values(array_filter($data['transactions'] ?? [], 'is_array')),
            ),
        );
    }

    /**
     * @return TransactionInformation[]
     */
    public function transactions(): array
    {
        return $this->transactions;
    }

    public function lastApprovedTransaction(): ?TransactionInformation
    {
        foreach ($this->transactions() as $transaction) {
            if ($transaction->isApproved()) {
                return $transaction;
            }
        }

        return null;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'status' => $this->status()->toArray(),
            'transactions' => array_map(fn (TransactionInformation $transaction) => $transaction->toArray(), $this->transactions()),
        ]);
    }
}
