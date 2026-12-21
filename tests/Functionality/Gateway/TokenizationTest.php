<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class TokenizationTest extends GatewayTestCase
{
    public function testItTokenizesACard()
    {
        $response = $this->gateway()->tokenize($this->tokenizeRequest());

        $this->assertTrue($response->isTokenized());
        $this->assertTrue($response->status()->isSuccessful());
        $this->assertSame('PAYSTUDIO', $response->provider());
        $this->assertSame('e07ca9986cf0ecac8a557322ab4c4fe0e2c8d9cbab4f1ab4a0d4c5b5f4c1e6d7', $response->token()->token());
        $this->assertSame('visa', $response->token()->franchise());
        $this->assertSame('411076', $response->token()->bin());
        $this->assertSame('0081', $response->token()->lastDigits());

        $this->assertSame(['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'], $this->sent()['instrument']['card']);
        $this->assertSame(['reference' => 'CARD_1', 'description' => 'Testing tokenization'], $this->sent()['subscription']);
        $this->assertSame('CLRUT', $this->sent()['payer']['documentType']);
        $this->assertArrayNotHasKey('payment', $this->sent());
    }

    public function testItChargesWithTheTokenObtained()
    {
        $token = $this->gateway()->tokenize($this->tokenizeRequest())->token();

        $response = $this->gateway()->process($this->processRequest([
            'instrument' => ['card' => null, 'token' => ['token' => $token->token()]],
        ]));

        $this->assertTrue($response->isApproved());
        $this->assertSame($token->token(), $this->sent()['instrument']['token']['token']);
    }

    public function testItHandlesACardThatCouldNotBeTokenized()
    {
        $response = $this->gateway()->tokenize($this->tokenizeRequest(['subscription' => ['reference' => 'REJECTED']]));

        $this->assertFalse($response->isTokenized());
        $this->assertTrue($response->isRejected());
        $this->assertSame('NV', $response->status()->reason());
        $this->assertNull($response->token());
    }

    public function testItRequiresTheCardNumberToTokenize()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The instrument card number is required to tokenize');

        $this->gateway()->tokenize(['instrument' => ['token' => ['token' => 'a_token']]]);
    }

    public function testItDoesNotLogTheCardDataWhenTokenizing()
    {
        $logger = $this->logger();

        $this->gateway(['logger' => $logger])->tokenize($this->tokenizeRequest());

        $logged = json_encode($logger->records);
        $this->assertStringNotContainsString('4110760000000081', $logged);
        $this->assertStringNotContainsString('"123"', $logged);
        $this->assertSame('****0081', $logger->records[0][1]['instrument']['card']['number']);
    }

    public function testItDoesNotLogTheTokenOfTheResponse()
    {
        $logger = $this->logger();

        $token = $this->gateway(['logger' => $logger])->tokenize($this->tokenizeRequest())->token();

        $logged = json_encode($logger->records);
        $this->assertStringNotContainsString($token->token(), $logged);
        $this->assertStringNotContainsString($token->subtoken(), $logged);

        $logged = $logger->records[1][1]['result']['instrument']['token'];
        $this->assertSame('****' . substr($token->token(), -4), $logged['token']);
        $this->assertSame('****0081', $logged['subtoken']);
        $this->assertSame('visa', $logged['franchise']);
    }

    public function testItDoesNotLogTheTokenOfTheRequest()
    {
        $logger = $this->logger();
        $token = $this->gateway()->tokenize($this->tokenizeRequest())->token();

        $this->gateway(['logger' => $logger])->invalidateToken(['instrument' => ['token' => $token]]);

        $logged = json_encode($logger->records);
        $this->assertStringNotContainsString($token->token(), $logged);
        $this->assertStringNotContainsString($token->subtoken(), $logged);
    }

    public function testItInvalidatesAToken()
    {
        $token = $this->gateway()->tokenize($this->tokenizeRequest())->token();

        $response = $this->gateway()->invalidateToken(['instrument' => ['token' => $token]]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(['token' => ['token' => $token->token(), 'subtoken' => $token->subtoken()]], $this->sent()['instrument']);
    }

    public function testItInvalidatesATokenBySubtoken()
    {
        $response = $this->gateway()->invalidateToken(['instrument' => ['token' => ['subtoken' => '8613420011350081']]]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(['token' => ['subtoken' => '8613420011350081']], $this->sent()['instrument']);
    }

    public function testItHandlesATokenThatDoesNotExist()
    {
        $response = $this->gateway()->invalidateToken(['instrument' => ['token' => ['token' => 'NOT_FOUND']]]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('No se ha encontrado un token con la información provista', $response->status()->message());
    }

    public function testItRequiresTheTokenToInvalidate()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The instrument token or subtoken is required');

        $this->gateway()->invalidateToken(['instrument' => ['card' => self::CARD]]);
    }
}
