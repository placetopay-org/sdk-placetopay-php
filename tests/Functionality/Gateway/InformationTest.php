<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class InformationTest extends GatewayTestCase
{
    public function testItObtainsTheInformationOfACard()
    {
        $response = $this->gateway()->information(['instrument' => ['card' => ['number' => '4110760000000081']]]);

        $this->assertSame(['card' => ['number' => '4110760000000081']], $this->sent()['instrument']);
        $this->assertSame('C', $response->cardType());
        $this->assertSame([1, 2, 3, 6, 12], $response->credits()[0]->installments());
    }

    public function testItCalculatesTheInterests()
    {
        $response = $this->gateway()->interests([
            'instrument' => ['card' => ['number' => '4110760000000081'], 'credit' => ['code' => '1', 'type' => '03', 'groupCode' => 'X', 'installment' => 3]],
            'payment' => ['reference' => 'ORDER_1', 'amount' => ['currency' => 'CLP', 'total' => 15000]],
        ]);

        $this->assertSame('PAYSTUDIO', $response->provider());
        $this->assertSame(5000.0, $response->installment());
        $this->assertSame(15000.0, $response->total());
        $this->assertSame('IQC-123', $response->interestQueryCode());
    }

    public function testItRequiresThePaymentToCalculateTheInterests()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The payment is required to calculate the interests');

        $this->gateway()->interests(['instrument' => ['card' => ['number' => '4110760000000081']]]);
    }
}
