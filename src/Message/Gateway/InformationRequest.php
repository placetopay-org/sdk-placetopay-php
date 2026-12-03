<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Payment;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class InformationRequest extends Entity
{
    /**
     * @var Dispersion[]
     */
    protected array $dispersions = [];

    /**
     * @param array<Dispersion|array> $dispersions
     */
    public function __construct(
        protected Instrument $instrument,
        protected ?Payment $payment = null,
        protected string $locale = '',
        array $dispersions = [],
    ) {
        if (!self::hasCardOrToken($instrument)) {
            throw PlacetoPayException::forDataNotProvided('The instrument card number or token is required');
        }

        $this->dispersions = array_map(
            fn (Dispersion|array $dispersion) => $dispersion instanceof Dispersion ? $dispersion : Dispersion::fromArray($dispersion),
            array_values($dispersions),
        );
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
            dispersions: (array)($data['dispersions'] ?? []),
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

    /**
     * @return Dispersion[]
     */
    public function dispersions(): array
    {
        return $this->dispersions;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'locale' => $this->locale(),
            'instrument' => $this->instrument()->toArray(),
            'payment' => $this->payment()?->toArray(),
            'dispersions' => array_map(fn (Dispersion $dispersion) => $dispersion->toArray(), $this->dispersions()),
        ]);
    }
}
