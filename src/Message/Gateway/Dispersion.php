<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Credit;
use PlacetoPay\PlacetoPaySdk\Entities\Payment;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

/**
 * Child of a Gateway dispersion (field dispersions): the payment of one agreement and, optionally,
 * the credit dedicated to it. Without credit the one of the parent instrument applies.
 * To charge the installments calculated by interests() send its interestQueryCode on the metadata, with the
 * same reference, amount and credit: the Gateway signs the code with them.
 */
class Dispersion extends Entity
{
    /**
     * @throws PlacetoPayException
     */
    public function __construct(
        protected Payment $payment,
        protected ?Credit $credit = null,
        protected array $metadata = [],
    ) {
        if (!$payment->agreementType() || !$payment->reference() || !$payment->amount()) {
            throw PlacetoPayException::forDataNotProvided('Each dispersion requires the agreementType, the reference and the amount of its payment');
        }
    }

    /**
     * @throws PlacetoPayException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            payment: self::parseEntity($data['payment'] ?? null, Payment::class) ?? new Payment(),
            credit: self::parseEntity($data['instrument']['credit'] ?? $data['credit'] ?? null, Credit::class),
            metadata: (array)($data['metadata'] ?? []),
        );
    }

    public function payment(): Payment
    {
        return $this->payment;
    }

    public function credit(): ?Credit
    {
        return $this->credit;
    }

    public function metadata(): array
    {
        return $this->metadata;
    }

    public function interestQueryCode(): string
    {
        return (string)($this->metadata['interestQueryCode'] ?? '');
    }

    public function agreement(): ?int
    {
        return $this->payment()->agreement();
    }

    public function agreementType(): string
    {
        return $this->payment()->agreementType();
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'payment' => $this->payment()->toArray(),
            'instrument' => $this->credit() ? ['credit' => $this->credit()->toArray()] : null,
            'metadata' => $this->metadata(),
        ]);
    }
}
