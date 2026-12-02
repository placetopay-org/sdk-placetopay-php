<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Person;
use PlacetoPay\PlacetoPaySdk\Entities\Subscription;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

/**
 * Stores a card on the Gateway (POST gateway/tokenize) and returns a token to charge it later,
 * without redirecting the user. The subscription reference identifies the token on the merchant side.
 */
class TokenizeRequest extends Entity
{
    /**
     * @throws PlacetoPayException
     */
    public function __construct(
        protected Instrument $instrument,
        protected ?Person $payer = null,
        protected ?Subscription $subscription = null,
        protected string $locale = '',
        protected string $ipAddress = '',
        protected string $userAgent = '',
        protected array $additional = [],
    ) {
        if (!$instrument->card()?->number()) {
            throw PlacetoPayException::forDataNotProvided('The instrument card number is required to tokenize');
        }
    }

    /**
     * @throws PlacetoPayException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            instrument: self::parseEntity($data['instrument'] ?? null, Instrument::class) ?? new Instrument(),
            payer: self::parseEntity($data['payer'] ?? null, Person::class),
            subscription: self::parseEntity($data['subscription'] ?? null, Subscription::class),
            locale: (string)($data['locale'] ?? ''),
            ipAddress: (string)($data['ipAddress'] ?? ''),
            userAgent: (string)($data['userAgent'] ?? ''),
            additional: (array)($data['additional'] ?? []),
        );
    }

    public function instrument(): Instrument
    {
        return $this->instrument;
    }

    public function payer(): ?Person
    {
        return $this->payer;
    }

    public function subscription(): ?Subscription
    {
        return $this->subscription;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function ipAddress(): string
    {
        return $this->ipAddress;
    }

    public function userAgent(): string
    {
        return $this->userAgent;
    }

    public function additional(): array
    {
        return $this->additional;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'locale' => $this->locale(),
            'payer' => $this->payer()?->toArray(),
            'instrument' => $this->instrument()->toArray(),
            'subscription' => $this->subscription()?->toArray(),
            'ipAddress' => $this->ipAddress(),
            'userAgent' => $this->userAgent(),
            'additional' => $this->additional(),
        ]);
    }
}
