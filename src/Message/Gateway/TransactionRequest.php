<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\GatewayAction;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

/**
 * Action over a Gateway transaction (POST gateway/transaction), the amount travels inside payment.
 */
class TransactionRequest extends Entity
{
    public function __construct(
        protected int $internalReference,
        protected GatewayAction $action,
        protected ?AmountBase $amount = null,
        protected string $authorization = '',
        protected string $locale = '',
    ) {
    }

    /**
     * @throws PlacetoPayException
     */
    public static function fromArray(array $data): self
    {
        if (!isset($data['internalReference'], $data['action'])) {
            throw PlacetoPayException::forDataNotProvided('The internalReference and the action are required');
        }

        return new self(
            internalReference: (int)$data['internalReference'],
            action: $data['action'] instanceof GatewayAction
                ? $data['action']
                : GatewayAction::tryFrom($data['action']) ?? throw PlacetoPayException::forDataNotProvided('Unknown transaction action ' . $data['action']),
            amount: self::parseEntity($data['amount'] ?? null, AmountBase::class),
            authorization: (string)($data['authorization'] ?? ''),
            locale: (string)($data['locale'] ?? ''),
        );
    }

    public function internalReference(): int
    {
        return $this->internalReference;
    }

    public function action(): GatewayAction
    {
        return $this->action;
    }

    public function amount(): ?AmountBase
    {
        return $this->amount;
    }

    public function authorization(): string
    {
        return $this->authorization;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'locale' => $this->locale(),
            'internalReference' => $this->internalReference(),
            'action' => $this->action()->value,
            'authorization' => $this->authorization(),
            'payment' => $this->amount() ? ['amount' => $this->amount()->toArray()] : null,
        ]);
    }
}
