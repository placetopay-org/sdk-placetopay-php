<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\CreditOption;

/**
 * Credits available for one agreement of a dispersion, returned by gateway/information when the request has dispersions.
 */
class DispersionInformation extends Entity
{
    /**
     * @var CreditOption[]
     */
    protected array $credits = [];

    /**
     * @param array<CreditOption|array> $credits
     */
    public function __construct(
        protected string $agreementType = '',
        protected ?int $agreement = null,
        protected string $reference = '',
        array $credits = [],
    ) {
        $this->credits = array_map(
            fn (CreditOption|array $credit) => $credit instanceof CreditOption ? $credit : CreditOption::fromArray($credit),
            $credits,
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            agreementType: (string)($data['agreementType'] ?? ''),
            agreement: is_numeric($data['agreement'] ?? null) ? (int)$data['agreement'] : null,
            reference: (string)($data['reference'] ?? ''),
            credits: array_values(array_filter($data['credits'] ?? [], 'is_array')),
        );
    }

    public function agreementType(): string
    {
        return $this->agreementType;
    }

    /**
     * Null for the principal merchant (the site of the login).
     */
    public function agreement(): ?int
    {
        return $this->agreement;
    }

    public function reference(): string
    {
        return $this->reference;
    }

    /**
     * @return CreditOption[]
     */
    public function credits(): array
    {
        return $this->credits;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'agreementType' => $this->agreementType(),
            'agreement' => $this->agreement(),
            'reference' => $this->reference(),
            'credits' => array_map(fn (CreditOption $credit) => $credit->toArray(), $this->credits()),
        ]);
    }
}
