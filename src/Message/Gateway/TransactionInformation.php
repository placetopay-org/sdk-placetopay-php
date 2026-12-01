<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Amount;
use PlacetoPay\PlacetoPaySdk\Entities\AmountConversion;
use PlacetoPay\PlacetoPaySdk\Entities\Discount;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Traits\StatusTrait;

/**
 * Transaction as the Gateway returns it on process, query, search and transaction actions.
 * Each dispersion item is parsed as another TransactionInformation.
 */
class TransactionInformation extends Entity
{
    use StatusTrait;

    /**
     * @param TransactionInformation[] $dispersion
     */
    public function __construct(
        Status $status,
        protected string $date = '',
        protected string $transactionDate = '',
        protected ?int $internalReference = null,
        protected string $reference = '',
        protected string $paymentMethod = '',
        protected string $franchise = '',
        protected string $franchiseName = '',
        protected string $issuerName = '',
        protected ?Amount $amount = null,
        protected ?AmountConversion $conversion = null,
        protected string $authorization = '',
        protected string $receipt = '',
        protected string $type = '',
        protected bool $refunded = false,
        protected string $lastDigits = '',
        protected string $provider = '',
        protected ?Discount $discount = null,
        protected ?int $agreement = null,
        protected string $agreementType = '',
        protected array $processorFields = [],
        protected array $additional = [],
        protected array $preAuthorization = [],
        protected array $redirection = [],
        protected array $dispersion = [],
    ) {
        $this->status = $status;
    }

    public static function fromArray(array $data): self
    {
        $array = fn (string $key) => is_array($data[$key] ?? null) ? $data[$key] : [];
        $int = fn (string $key) => is_numeric($data[$key] ?? null) ? (int)$data[$key] : null;

        return new self(
            status: self::parseEntity($data['status'] ?? null, Status::class) ?? new Status(),
            date: (string)($data['date'] ?? ''),
            transactionDate: (string)($data['transactionDate'] ?? ''),
            internalReference: $int('internalReference'),
            reference: (string)($data['reference'] ?? ''),
            paymentMethod: (string)($data['paymentMethod'] ?? ''),
            franchise: (string)($data['franchise'] ?? ''),
            franchiseName: (string)($data['franchiseName'] ?? ''),
            issuerName: (string)($data['issuerName'] ?? ''),
            amount: self::parseEntity($data['amount'] ?? null, Amount::class),
            conversion: self::parseEntity($data['conversion'] ?? null, AmountConversion::class),
            authorization: (string)($data['authorization'] ?? ''),
            receipt: (string)($data['receipt'] ?? ''),
            type: (string)($data['type'] ?? ''),
            refunded: filter_var($data['refunded'] ?? false, FILTER_VALIDATE_BOOLEAN),
            lastDigits: (string)($data['lastDigits'] ?? ''),
            provider: (string)($data['provider'] ?? ''),
            discount: self::parseEntity($data['discount'] ?? null, Discount::class),
            agreement: $int('agreement'),
            agreementType: (string)($data['agreementType'] ?? ''),
            processorFields: $array('processorFields'),
            additional: $array('additional'),
            preAuthorization: $array('preAuthorization'),
            redirection: $array('redirection'),
            dispersion: array_map(
                fn (array $item) => self::fromArray($item),
                array_values(array_filter($array('dispersion'), 'is_array')),
            ),
        );
    }

    public function date(): string
    {
        return $this->date;
    }

    public function transactionDate(): string
    {
        return $this->transactionDate;
    }

    public function internalReference(): ?int
    {
        return $this->internalReference;
    }

    public function reference(): string
    {
        return $this->reference;
    }

    public function paymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function franchise(): string
    {
        return $this->franchise;
    }

    public function franchiseName(): string
    {
        return $this->franchiseName;
    }

    public function issuerName(): string
    {
        return $this->issuerName;
    }

    public function amount(): ?Amount
    {
        return $this->amount;
    }

    public function conversion(): ?AmountConversion
    {
        return $this->conversion;
    }

    public function authorization(): string
    {
        return $this->authorization;
    }

    public function receipt(): string
    {
        return $this->receipt;
    }

    /**
     * AUTH_ONLY, CHECKIN, CREDIT, AUTH_CONFIRM, AUTH_CANCEL...
     */
    public function type(): string
    {
        return $this->type;
    }

    public function refunded(): bool
    {
        return $this->refunded;
    }

    public function lastDigits(): string
    {
        return $this->lastDigits;
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function discount(): ?Discount
    {
        return $this->discount;
    }

    /**
     * Agreement of a dispersion item.
     */
    public function agreement(): ?int
    {
        return $this->agreement;
    }

    public function agreementType(): string
    {
        return $this->agreementType;
    }

    public function processorFields(): array
    {
        return $this->processorFields;
    }

    /**
     * Additional data of the processor, such as credit, installments, bin and expiration.
     */
    public function additional(): array
    {
        return $this->additional;
    }

    public function installments(): ?int
    {
        $installments = $this->additional['credit']['installments'] ?? $this->additional['installments'] ?? null;

        return is_numeric($installments) ? (int)$installments : null;
    }

    public function preAuthorization(): array
    {
        return $this->preAuthorization;
    }

    public function redirection(): array
    {
        return $this->redirection;
    }

    /**
     * URL to send the user when the payment needs a redirection to continue (3DS, PSE...).
     */
    public function processUrl(): string
    {
        return (string)($this->redirection['processURL'] ?? '');
    }

    /**
     * @return TransactionInformation[]
     */
    public function dispersion(): array
    {
        return $this->dispersion;
    }

    public function dispersionFor(int $agreement): ?self
    {
        foreach ($this->dispersion() as $item) {
            if ($item->agreement() === $agreement) {
                return $item;
            }
        }

        return null;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'status' => $this->status()->toArray(),
            'date' => $this->date(),
            'transactionDate' => $this->transactionDate(),
            'internalReference' => $this->internalReference(),
            'reference' => $this->reference(),
            'paymentMethod' => $this->paymentMethod(),
            'franchise' => $this->franchise(),
            'franchiseName' => $this->franchiseName(),
            'issuerName' => $this->issuerName(),
            'amount' => $this->amount()?->toArray(),
            'conversion' => $this->conversion()?->toArray(),
            'authorization' => $this->authorization(),
            'receipt' => $this->receipt(),
            'type' => $this->type(),
            'refunded' => $this->refunded(),
            'lastDigits' => $this->lastDigits(),
            'provider' => $this->provider(),
            'discount' => $this->discount()?->toArray(),
            'agreement' => $this->agreement(),
            'agreementType' => $this->agreementType(),
            'processorFields' => $this->processorFields(),
            'additional' => $this->additional(),
            'preAuthorization' => $this->preAuthorization(),
            'redirection' => $this->redirection(),
            'dispersion' => array_map(fn (self $item) => $item->toArray(), $this->dispersion()),
        ]);
    }
}
