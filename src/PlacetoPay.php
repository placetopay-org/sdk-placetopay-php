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

class PlacetoPay
{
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

        return $this->settings->carrier()->request($redirectRequest);
    }

    public function query(int $requestId): RedirectInformation
    {
        return $this->settings->carrier()->query($requestId);
    }

    public function cancelSession(int $requestId): CancelSessionResponse
    {
        return $this->settings->carrier()->cancelSession($requestId);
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

        return $this->settings->carrier()->collect($collectRequest);
    }

    public function reverse(int $internalReference, AmountBase|array|null $amount = null): ReverseResponse
    {
        return $this->settings->carrier()->reverse($internalReference, is_array($amount) ? AmountBase::fromArray($amount) : $amount);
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

        return $this->settings->carrier()->transaction($transactionRequest);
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
        return $this->settings->carrier()->invalidateToken($this->instrumentRequest($instrumentRequest));
    }

    /**
     * @param InstrumentRequest|array $instrumentRequest
     * @throws PlacetoPayException
     */
    public function instrumentInformation(mixed $instrumentRequest): InstrumentInformation
    {
        return $this->settings->carrier()->instrumentInformation($this->instrumentRequest($instrumentRequest));
    }

    /**
     * @param InstrumentRequest|array $instrumentRequest
     * @throws PlacetoPayException
     */
    public function tokenInformation(mixed $instrumentRequest): TokenInformation
    {
        return $this->settings->carrier()->tokenInformation($this->instrumentRequest($instrumentRequest));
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
}
