<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class InformationTest extends GatewayTestCase
{
    private const DISPERSIONS = [
        ['payment' => ['agreementType' => 'MERCHANT', 'reference' => 'MALL_1-1', 'amount' => ['currency' => 'CLP', 'total' => 500]]],
        ['payment' => ['agreement' => 12, 'agreementType' => 'MERCHANT', 'reference' => 'MALL_1-2', 'amount' => ['currency' => 'CLP', 'total' => 1000]]],
    ];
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

    public function testItObtainsTheCreditsOfEachAgreementOfADispersion()
    {
        $response = $this->gateway()->information([
            'instrument' => ['card' => ['number' => '4110760000000081']],
            'payment' => ['reference' => 'MALL_1', 'amount' => ['currency' => 'CLP', 'total' => 1500]],
            'dispersions' => self::DISPERSIONS,
        ]);

        $this->assertSame([
            ['payment' => ['agreementType' => 'MERCHANT', 'reference' => 'MALL_1-1', 'amount' => ['currency' => 'CLP', 'total' => 500]]],
            ['payment' => ['agreement' => 12, 'agreementType' => 'MERCHANT', 'reference' => 'MALL_1-2', 'amount' => ['currency' => 'CLP', 'total' => 1000]]],
        ], $this->sent()['dispersions']);
        $this->assertCount(2, $response->dispersions());
        $this->assertNull($response->dispersions()[0]->agreement());
        $this->assertSame(12, $response->dispersions()[1]->agreement());
        $this->assertSame('MALL_1-2', $response->dispersions()[1]->reference());
        $this->assertSame('MERCHANT_WITHOUT_INTEREST', $response->dispersions()[1]->credits()[0]->kind());
        $this->assertSame([5], $response->dispersions()[1]->credits()[1]->installments());
    }

    public function testItCalculatesTheInterestsOfEachAgreementOfADispersion()
    {
        $response = $this->gateway()->interests([
            'instrument' => ['card' => ['number' => '4110760000000081']],
            'payment' => ['reference' => 'MALL_1', 'amount' => ['currency' => 'CLP', 'total' => 1500]],
            'dispersions' => [
                [...self::DISPERSIONS[0], 'instrument' => ['credit' => ['kind' => 'ISSUER_UNKNOWN', 'installment' => 5]]],
                [...self::DISPERSIONS[1], 'instrument' => ['credit' => ['kind' => 'MERCHANT_WITHOUT_INTEREST', 'installment' => 3]]],
            ],
        ]);

        $this->assertSame(['credit' => ['installment' => 5, 'kind' => 'ISSUER_UNKNOWN']], $this->sent()['dispersions'][0]['instrument']);
        $this->assertTrue($response->isSuccessful());
        $this->assertCount(2, $response->dispersions());
        $this->assertSame(100.0, $response->dispersionFor(null)->installment());
        $this->assertSame('IQC-MAIN', $response->dispersionFor(null)->interestQueryCode());
        $this->assertSame(333.33, $response->dispersionFor(12)->installment());
        $this->assertSame(1000.0, $response->dispersionFor(12)->total());
        $this->assertSame('MALL_1-2', $response->dispersionFor(12)->reference());
        $this->assertNull($response->dispersionFor(99));
        $this->assertArrayNotHasKey('values', $response->toArray());
    }

    public function testTheCreditOfTheParentAppliesToTheAgreementsWithoutOne()
    {
        $response = $this->gateway()->interests([
            'instrument' => ['card' => ['number' => '4110760000000081'], 'credit' => ['kind' => 'ISSUER_UNKNOWN', 'installment' => 5]],
            'payment' => ['reference' => 'MALL_1', 'amount' => ['currency' => 'CLP', 'total' => 1500]],
            'dispersions' => self::DISPERSIONS,
        ]);

        $this->assertArrayNotHasKey('instrument', $this->sent()['dispersions'][1]);
        $this->assertSame(200.0, $response->dispersionFor(12)->installment());
    }

    public function testEachDispersionRequiresItsPaymentData()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('Each dispersion requires the agreementType, the reference and the amount of its payment');

        $this->gateway()->information([
            'instrument' => ['card' => ['number' => '4110760000000081']],
            'dispersions' => [['payment' => ['agreement' => 12, 'amount' => ['currency' => 'CLP', 'total' => 1000]]]],
        ]);
    }
}
