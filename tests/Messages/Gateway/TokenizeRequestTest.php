<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Entities\Card;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Subscription;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TokenizeRequest;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class TokenizeRequestTest extends BaseTestCase
{
    public function testItParsesAndSerializesTheRequest()
    {
        $request = TokenizeRequest::fromArray([
            'locale' => 'es_CL',
            'payer' => ['name' => 'John', 'email' => 'john@doe.com'],
            'instrument' => ['card' => ['number' => '4110 7600 0000 0081', 'expiration' => '12/29', 'cvv' => '123'], 'otp' => '123456'],
            'subscription' => ['reference' => 'CARD_1', 'description' => 'Main card'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
            'additional' => ['source' => 'app'],
        ]);

        $this->assertSame('CARD_1', $request->subscription()->reference());

        $this->assertSame([
            'locale' => 'es_CL',
            'payer' => ['name' => 'John', 'email' => 'john@doe.com'],
            'instrument' => [
                'card' => ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'],
                'otp' => '123456',
            ],
            'subscription' => ['reference' => 'CARD_1', 'description' => 'Main card'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
            'additional' => ['source' => 'app'],
        ], $request->toArray());
    }

    public function testOnlyTheCardIsRequired()
    {
        $request = new TokenizeRequest(new Instrument(card: new Card(number: '4110760000000081')));

        $this->assertNull($request->payer());
        $this->assertNull($request->subscription());
        $this->assertSame(['instrument' => ['card' => ['number' => '4110760000000081']]], $request->toArray());
    }

    public function testItCanBeBuiltWithTheEntities()
    {
        $request = new TokenizeRequest(
            instrument: new Instrument(card: new Card('4110760000000081', '12/29', '123')),
            subscription: new Subscription('CARD_1', 'Main card'),
        );

        $this->assertSame(['reference' => 'CARD_1', 'description' => 'Main card'], $request->toArray()['subscription']);
    }

    public function testItRequiresTheCardNumber()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The instrument card number is required to tokenize');

        TokenizeRequest::fromArray(['instrument' => ['card' => ['expiration' => '12/29', 'cvv' => '123']]]);
    }
}
