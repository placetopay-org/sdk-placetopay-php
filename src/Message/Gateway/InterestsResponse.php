<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\AmountConversion;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Traits\StatusTrait;

class InterestsResponse extends Entity
{
    use StatusTrait;

    /**
     * @var InterestsResponse[]
     */
    protected array $dispersions = [];

    /**
     * @param array<InterestsResponse|array> $dispersions
     */
    public function __construct(
        Status $status,
        protected string $provider = '',
        protected float $original = 0,
        protected float $installment = 0,
        protected float $interest = 0,
        protected float $total = 0,
        protected ?AmountConversion $conversion = null,
        protected string $interestQueryCode = '',
        protected string $agreementType = '',
        protected ?int $agreement = null,
        protected string $reference = '',
        array $dispersions = [],
    ) {
        $this->status = $status;
        $this->dispersions = array_map(
            fn (InterestsResponse|array $dispersion) => $dispersion instanceof self ? $dispersion : self::fromArray($dispersion),
            array_values($dispersions),
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            status: self::parseEntity($data['status'] ?? null, Status::class) ?? new Status(),
            provider: (string)($data['provider'] ?? ''),
            original: (float)($data['values']['original'] ?? 0),
            installment: (float)($data['values']['installment'] ?? 0),
            interest: (float)($data['values']['interest'] ?? 0),
            total: (float)($data['values']['total'] ?? 0),
            conversion: self::parseEntity($data['conversion'] ?? null, AmountConversion::class),
            interestQueryCode: (string)($data['additional']['interestQueryCode'] ?? ''),
            agreementType: (string)($data['agreementType'] ?? ''),
            agreement: is_numeric($data['agreement'] ?? null) ? (int)$data['agreement'] : null,
            reference: (string)($data['reference'] ?? ''),
            dispersions: array_values(array_filter($data['dispersions'] ?? [], 'is_array')),
        );
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function original(): float
    {
        return $this->original;
    }

    public function installment(): float
    {
        return $this->installment;
    }

    public function interest(): float
    {
        return $this->interest;
    }

    public function total(): float
    {
        return $this->total;
    }

    public function conversion(): ?AmountConversion
    {
        return $this->conversion;
    }

    public function interestQueryCode(): string
    {
        return $this->interestQueryCode;
    }

    /**
     * Agreement type of a dispersion child (MERCHANT or AIRLINE), empty for a regular response.
     */
    public function agreementType(): string
    {
        return $this->agreementType;
    }

    /**
     * Agreement of a dispersion child, null for the principal merchant (the site of the login).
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
     * Interests of each agreement, each one with its own status and values.
     *
     * @return InterestsResponse[]
     */
    public function dispersions(): array
    {
        return $this->dispersions;
    }

    public function dispersionFor(?int $agreement, string $agreementType = 'MERCHANT'): ?self
    {
        foreach ($this->dispersions() as $dispersion) {
            if ($dispersion->agreement() === $agreement && $dispersion->agreementType() === $agreementType) {
                return $dispersion;
            }
        }

        return null;
    }

    public function toArray(): array
    {
        $values = [
            'original' => $this->original(),
            'installment' => $this->installment(),
            'interest' => $this->interest(),
            'total' => $this->total(),
        ];

        return $this->arrayFilter([
            'status' => $this->status()->toArray(),
            'agreementType' => $this->agreementType(),
            'agreement' => $this->agreement(),
            'reference' => $this->reference(),
            'provider' => $this->provider(),
            'values' => $this->dispersions() && !array_filter($values) ? null : $values,
            'conversion' => $this->conversion()?->toArray(),
            'additional' => $this->arrayFilter(['interestQueryCode' => $this->interestQueryCode()]),
            'dispersions' => array_map(fn (self $dispersion) => $dispersion->toArray(), $this->dispersions()),
        ]);
    }
}
