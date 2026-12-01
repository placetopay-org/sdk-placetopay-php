<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Payment;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

/**
 * Request for the Gateway information (credits and installments) and interests services,
 * the instrument can be a card or a token.
 */
class InformationRequest extends Entity
{
    /**
     * @throws PlacetoPayException
     */
    public function __construct(
        protected Instrument $instrument,
        protected ?Payment $payment = null,
        protected string $locale = '',
    ) {
        if (!self::hasCardOrToken($instrument)) {
            throw PlacetoPayException::forDataNotProvided('The instrument card number or token is required');
        }
    }

    /**
     * @throws PlacetoPayException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            instrument: self::parseEntity($data['instrument'] ?? null, Instrument::class) ?? new Instrument(),
            payment: self::parseEntity($data['payment'] ?? null, Payment::class),
            locale: (string)($data['locale'] ?? ''),
        );
    }

    public static function hasCardOrToken(Instrument $instrument): bool
    {
        return $instrument->card()?->number() || $instrument->token()?->token() || $instrument->token()?->subtoken();
    }

    public function instrument(): Instrument
    {
        return $this->instrument;
    }

    public function payment(): ?Payment
    {
        return $this->payment;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'locale' => $this->locale(),
            'instrument' => $this->instrument()->toArray(),
            'payment' => $this->payment()?->toArray(),
        ]);
    }
}
