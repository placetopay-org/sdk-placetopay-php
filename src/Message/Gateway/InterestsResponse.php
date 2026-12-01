<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\AmountConversion;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Traits\StatusTrait;

/**
 * Installment and interest values for the credit and amount requested.
 */
class InterestsResponse extends Entity
{
    use StatusTrait;

    /**
     * @param float $installment Value of each installment.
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
    ) {
        $this->status = $status;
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

    /**
     * Value of each installment.
     */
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

    /**
     * When present it has to be sent as metadata.interestQueryCode on the process request (PAYSTUDIO TS).
     */
    public function interestQueryCode(): string
    {
        return $this->interestQueryCode;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'status' => $this->status()->toArray(),
            'provider' => $this->provider(),
            'values' => [
                'original' => $this->original(),
                'installment' => $this->installment(),
                'interest' => $this->interest(),
                'total' => $this->total(),
            ],
            'conversion' => $this->conversion()?->toArray(),
            'additional' => $this->arrayFilter(['interestQueryCode' => $this->interestQueryCode()]),
        ]);
    }
}
