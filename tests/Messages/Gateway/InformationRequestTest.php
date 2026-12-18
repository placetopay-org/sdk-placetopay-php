<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Token;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\InformationRequest;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class InformationRequestTest extends BaseTestCase
{
    public function testItParsesAndSerializesTheRequest()
    {
        $request = InformationRequest::fromArray([
            'locale' => 'es_CL',
            'instrument' => ['card' => ['number' => '4110760000000081']],
            'payment' => ['reference' => 'ORDER_1', 'amount' => ['currency' => 'CLP', 'total' => 15000]],
        ]);

        $this->assertSame('ORDER_1', $request->payment()->reference());
        $this->assertSame('es_CL', $request->toArray()['locale']);
        $this->assertSame(['card' => ['number' => '4110760000000081']], $request->toArray()['instrument']);
    }

    public function testThePaymentIsOptional()
    {
        $request = InformationRequest::fromArray(['instrument' => ['token' => ['token' => 'a_token']]]);

        $this->assertNull($request->payment());
        $this->assertSame(['instrument' => ['token' => ['token' => 'a_token']]], $request->toArray());
    }

    public function testItAcceptsACardATokenOrASubtoken()
    {
        $this->assertTrue(InformationRequest::hasCardOrToken(Instrument::fromArray(['card' => ['number' => '4110760000000081']])));
        $this->assertTrue(InformationRequest::hasCardOrToken(new Instrument(token: new Token(token: 'a_token'))));
        $this->assertTrue(InformationRequest::hasCardOrToken(new Instrument(token: new Token(subtoken: '8613420011350081'))));
        $this->assertFalse(InformationRequest::hasCardOrToken(new Instrument(pin: '1234')));
    }

    public function testItRequiresACardOrAToken()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The instrument card number or token is required');

        InformationRequest::fromArray(['payment' => ['reference' => 'ORDER_1']]);
    }
}
