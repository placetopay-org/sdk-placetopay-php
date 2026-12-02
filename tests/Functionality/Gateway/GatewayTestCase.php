<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PlacetoPay\PlacetoPaySdk\Gateway;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;
use PlacetoPay\PlacetoPaySdk\Tests\Mocks\RestCarrierMock;
use Psr\Log\AbstractLogger;
use Stringable;

abstract class GatewayTestCase extends BaseTestCase
{
    protected const PAYER = [
        'documentType' => 'CLRUT',
        'document' => '11.111.111-1',
        'name' => 'Cassie',
        'surname' => 'Walsh',
        'email' => 'lance04@lockman.com',
    ];

    protected const CARD = ['number' => '4110 7600 0000 0081', 'expiration' => '12/29', 'cvv' => '123'];

    protected function gateway(array $overrides = []): Gateway
    {
        return new Gateway($this->getDefaultSettings(array_replace(['baseUrl' => 'https://gateway-test.placetopay.com'], $overrides)));
    }

    protected function processRequest(array $overrides = []): array
    {
        return array_replace_recursive([
            'payer' => self::PAYER,
            'instrument' => ['card' => self::CARD],
            'payment' => [
                'reference' => 'ORDER_1',
                'description' => 'Testing direct payment',
                'amount' => ['currency' => 'CLP', 'total' => 15000],
            ],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
        ], $overrides);
    }

    protected function tokenizeRequest(array $overrides = []): array
    {
        return array_replace_recursive([
            'payer' => self::PAYER,
            'instrument' => ['card' => self::CARD],
            'subscription' => ['reference' => 'CARD_1', 'description' => 'Testing tokenization'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
        ], $overrides);
    }

    /**
     * Parameters received by the mocked service on the last request.
     */
    protected function sent(): array
    {
        return RestCarrierMock::instance()->parameters();
    }

    /**
     * Logger that keeps the records to check what was written.
     */
    protected function logger(): AbstractLogger
    {
        return new class() extends AbstractLogger {
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [(string)$message, $context];
            }
        };
    }
}
