<?php

namespace PlacetoPay\PlacetoPaySdk\Entities;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;

/**
 * Card data sent directly to the Gateway, only for merchants allowed to handle it (PCI DSS).
 */
class Card extends Entity
{
    /**
     * @param string $expiration Expiration as MM/YY.
     */
    public function __construct(
        protected string $number = '',
        protected string $expiration = '',
        protected string $cvv = '',
    ) {
        $this->number = preg_replace('/\D/', '', $number);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            number: (string)($data['number'] ?? ''),
            expiration: (string)($data['expiration'] ?? ''),
            cvv: (string)($data['cvv'] ?? ''),
        );
    }

    public function number(): string
    {
        return $this->number;
    }

    public function expiration(): string
    {
        return $this->expiration;
    }

    public function cvv(): string
    {
        return $this->cvv;
    }

    public function bin(): string
    {
        return substr($this->number(), 0, 6);
    }

    public function lastDigits(): string
    {
        return substr($this->number(), -4);
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'number' => $this->number(),
            'expiration' => $this->expiration(),
            'cvv' => $this->cvv(),
        ]);
    }
}
