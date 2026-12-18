<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Placetopay;

use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Person;
use PlacetoPay\PlacetoPaySdk\Entities\Token;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Placetopay\CollectRequest;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class CollectRequestTest extends BaseTestCase
{
    public function testItParsesCorrectlyACollectWithCredit()
    {
        $data = [
            'locale' => 'es_CO',
            'payer' => [
                'name' => 'Cassie',
                'surname' => 'Walsh',
                'email' => 'lance04@lockman.com',
                'document' => '1040035020',
                'documentType' => 'CC',
            ],
            'payment' => [
                'reference' => 'TEST_20200304_202408',
                'description' => 'Et dolorem voluptate voluptatem porro delectus.',
                'amount' => [
                    'currency' => 'COP',
                    'total' => 143000,
                ],
            ],
            'instrument' => [
                'token' => [
                    'token' => 'e317950201950c59e91b6a59b25d439888a504579715a09bc0862c76b64335d9',
                    'installments' => 3,
                ],
                'credit' => [
                    'code' => 500,
                    'type' => '02',
                    'groupCode' => 'P',
                    'installment' => 3,
                ],
            ],
            // This data was inherited from redirect request
            'expiration' => '2021-09-11T20:33:55+00:00',
            'captureAddress' => false,
            'skipResult' => false,
            'noBuyerFill' => false,
            'provider' => 'PROVIDER',
            'metadata' => [
                'initiatorIndicator' =>  'AGENT',
            ],
        ];
        $request = CollectRequest::fromArray($data);

        $this->assertEquals($data['instrument']['credit']['code'], $request->instrument()->credit()->code());
        $this->assertEquals($data['instrument']['credit']['type'], $request->instrument()->credit()->type());
        $this->assertEquals($data['instrument']['credit']['groupCode'], $request->instrument()->credit()->groupCode());
        $this->assertEquals($data['instrument']['credit']['installment'], $request->instrument()->credit()->installment());

        $this->assertEquals($data['instrument'], $request->instrument()->toArray());
        $this->assertEquals($data, $request->toArray());
        $this->assertEquals($data['metadata'], $request->metadata());
        $this->assertEquals($data['provider'], $request->provider());
    }

    public function testItBuildsACollectRequestWithNamedArguments(): void
    {
        $request = new CollectRequest(
            instrument: new Instrument(token: new Token(token: 'a_token')),
            provider: 'PROVIDER',
            payer: new Person(document: '1040035000', documentType: 'CC', name: 'John'),
            returnUrl: 'https://example.com/return',
        );

        $this->assertSame('John', $request->payer()->name());
        $this->assertSame('a_token', $request->instrument()->token()->token());
        $this->assertSame('PROVIDER', $request->provider());
        $this->assertSame('https://example.com/return', $request->returnUrl());
    }

    public function testItRequiresThePayer(): void
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The payer is required to collect');

        new CollectRequest(instrument: new Instrument());
    }
}
