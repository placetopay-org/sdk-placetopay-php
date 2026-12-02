<?php

namespace PlacetoPay\PlacetoPaySdk\Carrier;

use PlacetoPay\PlacetoPaySdk\Contracts\Carrier;
use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\TransactionAction;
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
use PlacetoPay\PlacetoPaySdk\Traits\SendsRequests;

class RestCarrier extends Carrier
{
    use SendsRequests;

    public function request(RedirectRequest $redirectRequest): RedirectResponse
    {
        return RedirectResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session'), $redirectRequest->toArray(), $this->settings->algorithm())
        );
    }

    public function query(int $requestId): RedirectInformation
    {
        return RedirectInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session/' . $requestId), [], $this->settings->algorithm())
        );
    }

    public function cancelSession(int $requestId): CancelSessionResponse
    {
        return CancelSessionResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/session/' . $requestId . '/cancel'), [], $this->settings->algorithm())
        );
    }

    public function collect(CollectRequest $collectRequest): RedirectInformation
    {
        return RedirectInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/collect'), $collectRequest->toArray(), $this->settings->algorithm())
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
            $this->makeRequest($this->settings->baseUrl('api/transaction'), $transactionRequest->toArray(), $this->settings->algorithm())
        );
    }

    public function transaction(TransactionRequest $transactionRequest): TransactionResponse
    {
        return TransactionResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/transaction'), $transactionRequest->toArray(), $this->settings->algorithm())
        );
    }

    public function invalidateToken(InstrumentRequest $instrumentRequest): StatusResponse
    {
        return StatusResponse::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/instrument/invalidate'), $instrumentRequest->toArray(), $this->settings->algorithm())
        );
    }

    public function instrumentInformation(InstrumentRequest $instrumentRequest): InstrumentInformation
    {
        return InstrumentInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/gateway/information'), $instrumentRequest->toArray())
        );
    }

    public function tokenInformation(InstrumentRequest $instrumentRequest): TokenInformation
    {
        return TokenInformation::fromArray(
            $this->makeRequest($this->settings->baseUrl('api/gateway/token'), $instrumentRequest->toArray())
        );
    }
}
