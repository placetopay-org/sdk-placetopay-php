<?php

namespace PlacetoPay\PlacetoPaySdk;

use PlacetoPay\PlacetoPaySdk\Carrier\GatewayCarrier;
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

/**
 * Client for the Gateway API: direct card or token payments without redirection.
 *
 * Takes the same settings as PlacetoPay, with the baseUrl of the Gateway (not Checkout) and the
 * credentials of a site enabled for it. Sending card data requires the merchant to be PCI DSS compliant.
 */
class Gateway
{
    protected readonly Settings $settings;
    protected readonly GatewayCarrier $carrier;

    /**
     * @throws PlacetoPayException
     */
    public function __construct(array $data)
    {
        $this->settings = new Settings($data);
        $this->carrier = new GatewayCarrier($this->settings);
    }

    public function information(mixed $request): InstrumentInformation
    {
        return $this->carrier->information($this->informationRequest($request));
    }

    public function interests(mixed $request): InterestsResponse
    {
        $request = $this->informationRequest($request);

        if (!$request->payment()) {
            throw PlacetoPayException::forDataNotProvided('The payment is required to calculate the interests');
        }

        return $this->carrier->interests($request);
    }

    public function process(mixed $request): TransactionInformation
    {
        $request = match (true) {
            is_array($request) => ProcessRequest::fromArray($request),
            $request instanceof ProcessRequest => $request,
            default => throw new PlacetoPayException('Wrong process request'),
        };

        return $this->carrier->process($request);
    }

    public function tokenize(mixed $request): TokenizeResponse
    {
        $request = match (true) {
            is_array($request) => TokenizeRequest::fromArray($request),
            $request instanceof TokenizeRequest => $request,
            default => throw new PlacetoPayException('Wrong tokenize request'),
        };

        return $this->carrier->tokenize($request);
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

        return $this->carrier->invalidateToken($request);
    }

    public function query(int $internalReference): TransactionInformation
    {
        return $this->carrier->query($internalReference);
    }

    public function search(string $reference, AmountBase|array $amount): SearchResponse
    {
        return $this->carrier->search($reference, is_array($amount) ? AmountBase::fromArray($amount) : $amount);
    }

    public function transaction(mixed $request): TransactionInformation
    {
        $request = match (true) {
            is_array($request) => TransactionRequest::fromArray($request),
            $request instanceof TransactionRequest => $request,
            default => throw new PlacetoPayException('Wrong transaction request'),
        };

        return $this->carrier->transaction($request);
    }

    public function reverse(int $internalReference, string $authorization = ''): TransactionInformation
    {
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
}
