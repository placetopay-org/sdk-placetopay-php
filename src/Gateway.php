<?php

namespace PlacetoPay\PlacetoPaySdk;

use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\GatewayAction;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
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

class Gateway
{
    use SendsRequests;

    protected readonly Settings $settings;

    /**
     * @throws PlacetoPayException
     */
    public function __construct(array $data)
    {
        $this->settings = new Settings($data);
    }

    public function information(mixed $request): InstrumentInformation
    {
        return InstrumentInformation::fromArray($this->send('gateway/information', $this->informationRequest($request)->toArray()));
    }

    public function interests(mixed $request): InterestsResponse
    {
        $request = $this->informationRequest($request);

        if (!$request->payment()) {
            throw PlacetoPayException::forDataNotProvided('The payment is required to calculate the interests');
        }

        return InterestsResponse::fromArray($this->send('gateway/interests', $request->toArray()));
    }

    public function process(mixed $request): TransactionInformation
    {
        $request = match (true) {
            is_array($request) => ProcessRequest::fromArray($request),
            $request instanceof ProcessRequest => $request,
            default => throw new PlacetoPayException('Wrong process request'),
        };

        return TransactionInformation::fromArray($this->send('gateway/process', $request->toArray()));
    }

    public function tokenize(mixed $request): TokenizeResponse
    {
        $request = match (true) {
            is_array($request) => TokenizeRequest::fromArray($request),
            $request instanceof TokenizeRequest => $request,
            default => throw new PlacetoPayException('Wrong tokenize request'),
        };

        return TokenizeResponse::fromArray($this->send('gateway/tokenize', $request->toArray()));
    }

    /**
     * @throws PlacetoPayException
     */
    public function invalidateToken(mixed $request): StatusResponse
    {
        $request = match (true) {
            is_array($request) => InstrumentRequest::fromArray($request),
            $request instanceof InstrumentRequest => $request,
            default => throw new PlacetoPayException('Wrong instrument request'),
        };

        return StatusResponse::fromArray($this->send('gateway/invalidate', $request->toArray()));
    }

    public function query(int $internalReference): TransactionInformation
    {
        return TransactionInformation::fromArray($this->send('gateway/query', ['internalReference' => $internalReference]));
    }

    public function search(string $reference, AmountBase|array $amount): SearchResponse
    {
        return SearchResponse::fromArray($this->send('gateway/search', [
            'reference' => $reference,
            'amount' => (is_array($amount) ? AmountBase::fromArray($amount) : $amount)->toArray(),
        ]));
    }

    public function transaction(mixed $request): TransactionInformation
    {
        $request = match (true) {
            is_array($request) => TransactionRequest::fromArray($request),
            $request instanceof TransactionRequest => $request,
            default => throw new PlacetoPayException('Wrong transaction request'),
        };

        return TransactionInformation::fromArray($this->send('gateway/transaction', $request->toArray()));
    }

    /**
     * @param string $authorization Authorization code of the transaction to reverse
     * @throws PlacetoPayException
     */
    public function reverse(int $internalReference, string $authorization): TransactionInformation
    {
        if ($authorization === '') {
            throw PlacetoPayException::forDataNotProvided('The authorization is required to reverse');
        }

        return $this->action($internalReference, GatewayAction::REVERSE, null, $authorization);
    }

    public function refund(int $internalReference, AmountBase|array|null $amount = null, string $authorization = ''): TransactionInformation
    {
        return $this->action($internalReference, GatewayAction::REFUND, $amount, $authorization);
    }

    public function checkout(int $internalReference, AmountBase|array|null $amount = null, string $authorization = ''): TransactionInformation
    {
        return $this->action($internalReference, GatewayAction::CHECKOUT, $amount, $authorization);
    }

    public function reauthorize(int $internalReference, AmountBase|array $amount, string $authorization = ''): TransactionInformation
    {
        return $this->action($internalReference, GatewayAction::REAUTHORIZATION, $amount, $authorization);
    }

    public function confirm(int $internalReference): TransactionInformation
    {
        return $this->action($internalReference, GatewayAction::CONFIRM);
    }

    public function cancel(int $internalReference): TransactionInformation
    {
        return $this->action($internalReference, GatewayAction::CANCEL);
    }

    private function action(int $internalReference, GatewayAction $action, AmountBase|array|null $amount = null, string $authorization = ''): TransactionInformation
    {
        return $this->transaction([
            'internalReference' => $internalReference,
            'action' => $action,
            'amount' => $amount,
            'authorization' => $authorization,
        ]);
    }

    private function informationRequest(mixed $request): InformationRequest
    {
        return match (true) {
            is_array($request) => InformationRequest::fromArray($request),
            $request instanceof InformationRequest => $request,
            default => throw new PlacetoPayException('Wrong information request'),
        };
    }

    private function send(string $endpoint, array $arguments): array
    {
        return $this->makeRequest($this->settings->baseUrl($endpoint), $arguments);
    }
}
