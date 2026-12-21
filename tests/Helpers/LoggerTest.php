<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Helpers;

use PlacetoPay\PlacetoPaySdk\Helpers\Logger;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class LoggerTest extends BaseTestCase
{
    public function testItKeepsOnlyTheLoginOfTheAuthentication()
    {
        $context = (new Logger())->cleanUp([
            'auth' => ['login' => 'site_login', 'tranKey' => 'digest==', 'nonce' => 'bm9uY2U=', 'seed' => '2026-12-21T10:00:00-05:00'],
        ]);

        $this->assertSame(['auth' => ['login' => 'site_login']], $context);
    }

    public function testItMasksTheCardAndTheToken()
    {
        $context = (new Logger())->cleanUp([
            'instrument' => [
                'card' => ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'],
                'token' => ['token' => 'e07ca9986cf0ecac8a557322ab4c4fe0', 'subtoken' => '8613420011350081', 'cvv' => '123'],
                'otp' => '987654',
                'pin' => '1234',
            ],
        ]);

        $this->assertSame([
            'instrument' => [
                'card' => ['number' => '****0081', 'expiration' => '***', 'cvv' => '***'],
                'token' => ['token' => '****4fe0', 'subtoken' => '****0081', 'cvv' => '***'],
                'otp' => '***',
                'pin' => '***',
            ],
        ], $context);
    }

    public function testItKeepsTheExpirationOfTheSession()
    {
        $context = (new Logger())->cleanUp(['expiration' => '2026-12-22T10:00:00-05:00']);

        $this->assertSame(['expiration' => '2026-12-22T10:00:00-05:00'], $context);
    }

    public function testItMasksTheRawBodyOfTheResponse()
    {
        $context = (new Logger())->cleanUp([
            'result' => json_encode([
                'status' => ['status' => 'APPROVED'],
                'instrument' => ['token' => ['token' => 'e07ca9986cf0ecac8a557322ab4c4fe0', 'subtoken' => '8613420011350081', 'franchise' => 'visa']],
            ]),
        ]);

        $this->assertSame([
            'status' => ['status' => 'APPROVED'],
            'instrument' => ['token' => ['token' => '****4fe0', 'subtoken' => '****0081', 'franchise' => 'visa']],
        ], $context['result']);
    }

    public function testItKeepsTheResponseThatIsNotJson()
    {
        $context = (new Logger())->cleanUp(['result' => '<html>Bad gateway</html>']);

        $this->assertSame(['result' => '<html>Bad gateway</html>'], $context);
    }

    public function testItMasksTheTokenOfACheckoutSubscription()
    {
        $context = (new Logger())->cleanUp([
            'result' => json_encode([
                'subscription' => [
                    'type' => 'token',
                    'instrument' => [
                        ['keyword' => 'token', 'value' => 'e07ca9986cf0ecac8a557322ab4c4fe0'],
                        ['keyword' => 'subtoken', 'value' => '8613420011350081'],
                        ['keyword' => 'franchise', 'value' => 'visa'],
                    ],
                ],
            ]),
        ]);

        $this->assertSame([
            ['keyword' => 'token', 'value' => '****4fe0'],
            ['keyword' => 'subtoken', 'value' => '****0081'],
            ['keyword' => 'franchise', 'value' => 'visa'],
        ], $context['result']['subscription']['instrument']);
    }
}
