<?php

namespace PlacetoPay\PlacetoPaySdk;

use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\TransactionAction;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Helpers\Settings;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\CancelSessionResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\CollectRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\InstrumentRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\Notification;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\ReverseResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\StatusResponse;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TokenInformation;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TransactionRequest;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\TransactionResponse;
use PlacetoPay\PlacetoPaySdk\Traits\SendsRequests;

class PlacetoPay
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

    /**
     * Accepts mixed so anything other than an array or RedirectRequest raises a PlacetoPayException.
     * @param RedirectRequest|array $redirectRequest
     * @throws PlacetoPayException
     */
    public function request(mixed $redirectRequest): RedirectResponse
    {
        $redirectRequest = match (true) {
            is_array($redirectRequest) => RedirectRequest::fromArray($redirectRequest),
            $redirectRequest instanceof RedirectRequest => $redirectRequest,
            default => throw PlacetoPayException::forDataNotProvided('Wrong class request'),
        };

        return RedirectResponse::fromArray($this->send('api/session', $redirectRequest->toArray()));
    }

    public function query(int $requestId): RedirectInformation
    {
        return RedirectInformation::fromArray($this->send('api/session/' . $requestId));
    }

    public function cancelSession(int $requestId): CancelSessionResponse
    {
        return CancelSessionResponse::fromArray($this->send('api/session/' . $requestId . '/cancel'));
    }

    /**
     * Accepts mixed so anything other than an array or CollectRequest raises a PlacetoPayException.
     * @param CollectRequest|array $collectRequest
     * @throws PlacetoPayException
     */
    public function collect(mixed $collectRequest): RedirectInformation
    {
        $collectRequest = match (true) {
            is_array($collectRequest) => CollectRequest::fromArray($collectRequest),
            $collectRequest instanceof CollectRequest => $collectRequest,
            default => throw new PlacetoPayException('Wrong collect request'),
        };

        return RedirectInformation::fromArray($this->send('api/collect', $collectRequest->toArray()));
    }

    public function reverse(int $internalReference, AmountBase|array|null $amount = null): ReverseResponse
    {
        $transactionRequest = new TransactionRequest(
            internalReference: $internalReference,
            action: TransactionAction::REVERSE,
            amount: is_array($amount) ? AmountBase::fromArray($amount) : $amount,
        );

        return ReverseResponse::fromArray($this->send('api/transaction', $transactionRequest->toArray()));
    }

    /**
     * @param TransactionRequest|array $transactionRequest
     * @throws PlacetoPayException
     */
    public function transaction(mixed $transactionRequest): TransactionResponse
    {
        $transactionRequest = match (true) {
            is_array($transactionRequest) => TransactionRequest::fromArray($transactionRequest),
            $transactionRequest instanceof TransactionRequest => $transactionRequest,
            default => throw new PlacetoPayException('Wrong transaction request'),
        };

        return TransactionResponse::fromArray($this->send('api/transaction', $transactionRequest->toArray()));
    }

    /**
     * @throws PlacetoPayException
     */
    public function checkout(int $internalReference, AmountBase|array|null $amount = null): TransactionResponse
    {
        return $this->transaction([
            'internalReference' => $internalReference,
            'action' => TransactionAction::CHECKOUT,
            'amount' => $amount,
        ]);
    }

    /**
     * @throws PlacetoPayException
     */
    public function reauthorize(int $internalReference, AmountBase|array $amount): TransactionResponse
    {
        return $this->transaction([
            'internalReference' => $internalReference,
            'action' => TransactionAction::REAUTHORIZATION,
            'amount' => $amount,
        ]);
    }

    /**
     * @throws PlacetoPayException
     */
    public function confirm(int $internalReference): TransactionResponse
    {
        return $this->transaction(['internalReference' => $internalReference, 'action' => TransactionAction::CONFIRM]);
    }

    /**
     * @throws PlacetoPayException
     */
    public function cancelTransaction(int $internalReference): TransactionResponse
    {
        return $this->transaction(['internalReference' => $internalReference, 'action' => TransactionAction::CANCEL]);
    }

    /**
     * @param InstrumentRequest|array $instrumentRequest
     * @throws PlacetoPayException
     */
    public function invalidateToken(mixed $instrumentRequest): StatusResponse
    {
        return StatusResponse::fromArray($this->send('api/instrument/invalidate', $this->instrumentRequest($instrumentRequest)->toArray()));
    }

    /**
     * @param InstrumentRequest|array $instrumentRequest
     * @throws PlacetoPayException
     */
    public function instrumentInformation(mixed $instrumentRequest): InstrumentInformation
    {
        return InstrumentInformation::fromArray(
            $this->send('api/gateway/information', $this->instrumentRequest($instrumentRequest)->toArray(), Settings::DEFAULT_ALGORITHM)
        );
    }

    /**
     * @param InstrumentRequest|array $instrumentRequest
     * @throws PlacetoPayException
     */
    public function tokenInformation(mixed $instrumentRequest): TokenInformation
    {
        return TokenInformation::fromArray(
            $this->send('api/gateway/token', $this->instrumentRequest($instrumentRequest)->toArray(), Settings::DEFAULT_ALGORITHM)
        );
    }

    public function readNotification(array $data): Notification
    {
        return Notification::fromArray($data, $this->settings->tranKey());
    }

    /**
     * @throws PlacetoPayException
     */
    private function instrumentRequest(mixed $instrumentRequest): InstrumentRequest
    {
        return match (true) {
            is_array($instrumentRequest) => InstrumentRequest::fromArray($instrumentRequest),
            $instrumentRequest instanceof InstrumentRequest => $instrumentRequest,
            default => throw new PlacetoPayException('Wrong instrument request'),
        };
    }

    /**
     * Checkout endpoints digest the tranKey with the configured algorithm, the gateway endpoints always use the default one.
     */
    private function send(string $endpoint, array $arguments = [], ?string $algorithm = null): array
    {
        return $this->makeRequest($this->settings->baseUrl($endpoint), $arguments, $algorithm ?? $this->settings->algorithm());
    }
}
