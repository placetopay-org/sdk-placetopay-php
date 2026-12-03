<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\DispersionPayment;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Person;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class ProcessRequest extends Entity
{
    public const ACTION_CHECKIN = 'checkin';

    /**
     * @var Dispersion[]
     */
    protected array $dispersions = [];

    /**
     * @param array<Dispersion|array> $dispersions
     */
    public function __construct(
        protected Person $payer,
        protected Instrument $instrument,
        protected DispersionPayment $payment,
        protected ?Person $buyer = null,
        protected string $action = '',
        protected string $locale = '',
        protected array $additional = [],
        protected array $metadata = [],
        protected string $idempotenceKey = '',
        protected string $notificationURL = '',
        protected string $ipAddress = '',
        protected string $userAgent = '',
        array $dispersions = [],
    ) {
        $this->dispersions = array_map(
            fn (Dispersion|array $dispersion) => $dispersion instanceof Dispersion ? $dispersion : Dispersion::fromArray($dispersion),
            array_values($dispersions),
        );

        if ($this->dispersions && $payment->dispersion()) {
            throw PlacetoPayException::forDataNotProvided('Send the dispersion on dispersions or on payment.dispersion, not on both');
        }

        if (!InformationRequest::hasCardOrToken($instrument)) {
            throw PlacetoPayException::forDataNotProvided('The instrument card number or token is required');
        }

        if ($action && $action !== self::ACTION_CHECKIN) {
            throw PlacetoPayException::forDataNotProvided('The only action allowed to process is ' . self::ACTION_CHECKIN);
        }
    }

    /**
     * @throws PlacetoPayException
     */
    public static function fromArray(array $data): self
    {
        $payer = self::parseEntity($data['payer'] ?? null, Person::class)
            ?? throw PlacetoPayException::forDataNotProvided('The payer is required to process');
        $payment = self::parseEntity($data['payment'] ?? null, DispersionPayment::class)
            ?? throw PlacetoPayException::forDataNotProvided('The payment is required to process');

        return new self(
            payer: $payer,
            instrument: self::parseEntity($data['instrument'] ?? null, Instrument::class) ?? new Instrument(),
            payment: $payment,
            buyer: self::parseEntity($data['buyer'] ?? null, Person::class),
            action: (string)($data['action'] ?? ''),
            locale: (string)($data['locale'] ?? ''),
            additional: (array)($data['additional'] ?? []),
            metadata: (array)($data['metadata'] ?? []),
            idempotenceKey: (string)($data['idempotenceKey'] ?? ''),
            notificationURL: (string)($data['notificationURL'] ?? ''),
            ipAddress: (string)($data['ipAddress'] ?? ''),
            userAgent: (string)($data['userAgent'] ?? ''),
            dispersions: (array)($data['dispersions'] ?? []),
        );
    }

    public function payer(): Person
    {
        return $this->payer;
    }

    public function buyer(): ?Person
    {
        return $this->buyer;
    }

    public function instrument(): Instrument
    {
        return $this->instrument;
    }

    public function payment(): DispersionPayment
    {
        return $this->payment;
    }

    public function action(): string
    {
        return $this->action;
    }

    public function isCheckin(): bool
    {
        return $this->action() === self::ACTION_CHECKIN;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function additional(): array
    {
        return $this->additional;
    }

    public function metadata(): array
    {
        return $this->metadata;
    }

    public function idempotenceKey(): string
    {
        return $this->idempotenceKey;
    }

    public function notificationURL(): string
    {
        return $this->notificationURL;
    }

    public function ipAddress(): string
    {
        return $this->ipAddress;
    }

    public function userAgent(): string
    {
        return $this->userAgent;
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
            'action' => $this->action(),
            'locale' => $this->locale(),
            'payer' => $this->payer()->toArray(),
            'buyer' => $this->buyer()?->toArray(),
            'instrument' => $this->instrument()->toArray(),
            'payment' => $this->payment()->toArray(),
            'additional' => $this->additional(),
            'metadata' => $this->metadata(),
            'idempotenceKey' => $this->idempotenceKey(),
            'notificationURL' => $this->notificationURL(),
            'ipAddress' => $this->ipAddress(),
            'userAgent' => $this->userAgent(),
            'dispersions' => array_map(fn (Dispersion $dispersion) => $dispersion->toArray(), $this->dispersions()),
        ]);
    }
}
