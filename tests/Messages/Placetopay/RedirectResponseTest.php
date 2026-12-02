<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Placetopay;

use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\RedirectResponse;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class RedirectResponseTest extends BaseTestCase
{
    public function testRedirectionResponse()
    {
        $carrierResponse = RedirectResponse::fromArray([
            'status' => Status::quick(StatusType::OK, '00'),
            'requestId' => rand(0, 100000),
            'processUrl' => 'http://localhost/payment/process',
        ]);

        $this->assertTrue($carrierResponse->isSuccessful());
    }

    public function testRedirectionResponseWithStatus()
    {
        $carrierResponse = RedirectResponse::fromArray([
            'requestId' => rand(0, 100000),
            'processUrl' => 'http://localhost/payment/process',
            'status' => [
                'status' => 'OK',
                'reason' => 2,
                'message' => 'Aprobada',
                'date' => '2019-03-10T12:36:36-05:00',
            ],
        ]);
        $this->assertTrue($carrierResponse->isSuccessful());
    }
}
