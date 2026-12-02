<?php

namespace PlacetoPay\PlacetoPaySdk\Contracts;

use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Helpers\Settings;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\CancelSessionResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\CollectRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\ReverseResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\StatusResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TokenInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TransactionRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TransactionResponse;

abstract class Carrier
{
    public function __construct(protected readonly Settings $settings)
    {
    }

    abstract public function request(RedirectRequest $redirectRequest): RedirectResponse;

    abstract public function query(int $requestId): RedirectInformation;

    abstract public function cancelSession(int $requestId): CancelSessionResponse;

    abstract public function collect(CollectRequest $collectRequest): RedirectInformation;

    abstract public function reverse(int $internalReference, ?AmountBase $amount = null): ReverseResponse;

    abstract public function transaction(TransactionRequest $transactionRequest): TransactionResponse;

    abstract public function invalidateToken(InstrumentRequest $instrumentRequest): StatusResponse;

    abstract public function instrumentInformation(InstrumentRequest $instrumentRequest): InstrumentInformation;

    abstract public function tokenInformation(InstrumentRequest $instrumentRequest): TokenInformation;
}
