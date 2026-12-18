<?php

namespace PlacetoPay\PlacetoPaySdk\Message\Gateway;

use PlacetoPay\PlacetoPaySdk\Contracts\Entity;
use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Entities\Token;
use PlacetoPay\PlacetoPaySdk\Traits\StatusTrait;

class TokenizeResponse extends Entity
{
    use StatusTrait;

    public function __construct(
        Status $status,
        protected string $provider = '',
        protected ?Token $token = null,
        protected string $otp = '',
        protected array $additional = [],
    ) {
        $this->status = $status;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            status: self::parseEntity($data['status'] ?? null, Status::class) ?? new Status(),
            provider: (string)($data['provider'] ?? ''),
            token: self::parseEntity($data['instrument']['token'] ?? null, Token::class),
            otp: (string)($data['instrument']['otp'] ?? ''),
            additional: is_array($data['additional'] ?? null) ? $data['additional'] : [],
        );
    }

    public function isTokenized(): bool
    {
        return $this->status()->isSuccessful() && $this->token()?->token();
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function token(): ?Token
    {
        return $this->token;
    }

    public function otp(): string
    {
        return $this->otp;
    }

    public function additional(): array
    {
        return $this->additional;
    }

    public function toArray(): array
    {
        return $this->arrayFilter([
            'status' => $this->status()->toArray(),
            'provider' => $this->provider(),
            'instrument' => $this->arrayFilter([
                'token' => $this->token()?->toArray(),
                'otp' => $this->otp(),
            ]),
            'additional' => $this->additional(),
        ]);
    }
}
