<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Message\Gateway\InterestsResponse;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class InterestsResponseTest extends BaseTestCase
{
    private const DATA = [
        'status' => ['status' => 'OK', 'reason' => '00', 'message' => 'La petición se ha procesado correctamente', 'date' => '2021-09-22T16:08:19-05:00'],
        'provider' => 'PAYSTUDIO',
        'values' => ['original' => 15000, 'installment' => '5150.50', 'interest' => 451.5, 'total' => 15451.5],
        'conversion' => ['from' => ['currency' => 'CLP', 'total' => 15000], 'to' => ['currency' => 'CLP', 'total' => 15000], 'factor' => 1],
        'additional' => ['interestQueryCode' => 'IQC-123'],
    ];

    public function testItParsesTheValues()
    {
        $response = InterestsResponse::fromArray(self::DATA);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('PAYSTUDIO', $response->provider());
        $this->assertSame(15000.0, $response->original());
        $this->assertSame(5150.5, $response->installment());
        $this->assertSame(451.5, $response->interest());
        $this->assertSame(15451.5, $response->total());
        $this->assertSame(1.0, $response->conversion()->factor());
        $this->assertSame('IQC-123', $response->interestQueryCode());
    }

    public function testItSerializesBackTheValues()
    {
        $array = InterestsResponse::fromArray(self::DATA)->toArray();

        $this->assertSame(['original' => 15000.0, 'installment' => 5150.5, 'interest' => 451.5, 'total' => 15451.5], $array['values']);
        $this->assertSame(['interestQueryCode' => 'IQC-123'], $array['additional']);
    }

    public function testItHandlesAResponseWithoutValues()
    {
        $response = InterestsResponse::fromArray(['status' => ['status' => 'FAILED', 'reason' => 'XN', 'message' => 'Error']]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(0.0, $response->total());
        $this->assertNull($response->conversion());
        $this->assertSame('', $response->interestQueryCode());
        $this->assertArrayNotHasKey('additional', $response->toArray());
    }
}
