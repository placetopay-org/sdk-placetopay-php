<?php

namespace PlacetoPay\PlacetoPaySdk\Carrier;

use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Helpers\Settings;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\InformationRequest;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\InterestsResponse;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\ProcessRequest;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\SearchResponse;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TokenizeRequest;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TokenizeResponse;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionInformation;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\StatusResponse;
use PlacetoPay\PlacetoPaySdk\Traits\SendsRequests;

/**
 * REST carrier for the Gateway API, it always digests the tranKey with sha256.
 */
class GatewayCarrier
{
    use SendsRequests;

    private const ALGORITHM = 'sha256';

    public function __construct(protected readonly Settings $settings)
    {
    }

    public function information(InformationRequest $request): InstrumentInformation
    {
        return InstrumentInformation::fromArray($this->send('gateway/information', $request->toArray()));
    }

    public function interests(InformationRequest $request): InterestsResponse
    {
        return InterestsResponse::fromArray($this->send('gateway/interests', $request->toArray()));
    }

    public function process(ProcessRequest $request): TransactionInformation
    {
        return TransactionInformation::fromArray($this->send('gateway/process', $request->toArray()));
    }

    public function query(int $internalReference): TransactionInformation
    {
        return TransactionInformation::fromArray($this->send('gateway/query', ['internalReference' => $internalReference]));
    }

    public function search(string $reference, AmountBase $amount): SearchResponse
    {
        return SearchResponse::fromArray($this->send('gateway/search', ['reference' => $reference, 'amount' => $amount->toArray()]));
    }

    public function transaction(TransactionRequest $request): TransactionInformation
    {
        return TransactionInformation::fromArray($this->send('gateway/transaction', $request->toArray()));
    }

    public function tokenize(TokenizeRequest $request): TokenizeResponse
    {
        return TokenizeResponse::fromArray($this->send('gateway/tokenize', $request->toArray()));
    }

    public function invalidateToken(InstrumentRequest $request): StatusResponse
    {
        return StatusResponse::fromArray($this->send('gateway/invalidate', $request->toArray()));
    }

    private function send(string $endpoint, array $arguments): array
    {
        return $this->makeRequest($this->settings->baseUrl($endpoint), $arguments, self::ALGORITHM);
    }
}
