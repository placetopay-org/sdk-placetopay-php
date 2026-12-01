<?php

namespace PlacetoPay\PlacetoPaySdk\Carrier;

use PlacetoPay\PlacetoPaySdk\Contracts\Carrier;
use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\TransactionAction;
use PlacetoPay\PlacetoPaySdk\Message\CancelSessionResponse;
use PlacetoPay\PlacetoPaySdk\Message\CollectRequest;
use PlacetoPay\PlacetoPaySdk\Message\InstrumentInformation;
use PlacetoPay\PlacetoPaySdk\Message\InstrumentRequest;
use PlacetoPay\PlacetoPaySdk\Message\RedirectInformation;
use PlacetoPay\PlacetoPaySdk\Message\RedirectRequest;
use PlacetoPay\PlacetoPaySdk\Message\RedirectResponse;
use PlacetoPay\PlacetoPaySdk\Message\ReverseResponse;
use PlacetoPay\PlacetoPaySdk\Message\StatusResponse;
use PlacetoPay\PlacetoPaySdk\Message\TokenInformation;
use PlacetoPay\PlacetoPaySdk\Message\TransactionRequest;
use PlacetoPay\PlacetoPaySdk\Message\TransactionResponse;
use PlacetoPay\PlacetoPaySdk\Traits\SendsRequests;

class RestCarrier extends Carrier
{
    use SendsRequests;

    private const GATEWAY_ALGORITHM = 'sha256';

    public function request(RedirectRequest $redirectRequest): RedirectResponse
    {
        return RedirectResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session'), $redirectRequest->toArray())
        );
    }

    public function query(int $requestId): RedirectInformation
    {
        return RedirectInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session/' . $requestId), [])
        );
    }

    public function cancelSession(int $requestId): CancelSessionResponse
    {
        return CancelSessionResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session/' . $requestId . '/cancel'), [])
        );
    }

    public function collect(CollectRequest $collectRequest): RedirectInformation
    {
        return RedirectInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/collect'), $collectRequest->toArray())
        );
    }

    public function reverse(int $internalReference, ?AmountBase $amount = null): ReverseResponse
    {
        $transactionRequest = new TransactionRequest(
            internalReference: $internalReference,
            action: TransactionAction::REVERSE,
            amount: $amount,
        );

        return ReverseResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/transaction'), $transactionRequest->toArray())
        );
    }

    public function transaction(TransactionRequest $transactionRequest): TransactionResponse
    {
        return TransactionResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/transaction'), $transactionRequest->toArray())
        );
    }

    public function invalidateToken(InstrumentRequest $instrumentRequest): StatusResponse
    {
        return StatusResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/instrument/invalidate'), $instrumentRequest->toArray())
        );
    }

    public function instrumentInformation(InstrumentRequest $instrumentRequest): InstrumentInformation
    {
        return InstrumentInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/gateway/information'), $instrumentRequest->toArray(), self::GATEWAY_ALGORITHM)
        );
    }

    public function tokenInformation(InstrumentRequest $instrumentRequest): TokenInformation
    {
        return TokenInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/gateway/token'), $instrumentRequest->toArray(), self::GATEWAY_ALGORITHM)
        );
    }
}
