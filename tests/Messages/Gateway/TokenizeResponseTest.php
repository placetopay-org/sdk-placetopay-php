<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Message\Gateway\TokenizeResponse;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class TokenizeResponseTest extends BaseTestCase
{
    private const TOKEN = [
        'token' => 'e07ca9986cf0ecac8a557322ab4c4fe0e2c8d9cbab4f1ab4a0d4c5b5f4c1e6d7',
        'subtoken' => '8613420011350081',
        'franchise' => 'visa',
        'franchiseName' => 'Visa',
        'lastDigits' => '0081',
        'validUntil' => '2029-12-31',
        'bin' => '411076',
        'installments' => 3,
    ];

    private const OK = ['status' => 'OK', 'reason' => '00', 'message' => 'Proceso satisfactorio', 'date' => '2021-09-22T16:08:19-05:00'];

    public function testItParsesTheToken()
    {
        $response = TokenizeResponse::fromArray([
            'status' => self::OK,
            'provider' => 'PAYSTUDIO',
            'instrument' => ['token' => self::TOKEN, 'otp' => 'OTP_SIGNATURE'],
            'additional' => ['bin' => '411076'],
        ]);

        $this->assertTrue($response->isTokenized());
        $this->assertSame('PAYSTUDIO', $response->provider());
        $this->assertSame(self::TOKEN['token'], $response->token()->token());
        $this->assertSame('8613420011350081', $response->token()->subtoken());
        $this->assertSame(3, $response->token()->installments());
        $this->assertSame('12/29', $response->token()->expiration());
        $this->assertSame('OTP_SIGNATURE', $response->otp());
        $this->assertSame(['bin' => '411076'], $response->additional());
    }

    public function testItIsNotTokenizedWhenTheCardWasRejected()
    {
        $response = TokenizeResponse::fromArray([
            'status' => ['status' => 'REJECTED', 'reason' => 'NV', 'message' => 'La tarjeta no pudo ser validada'],
            'provider' => 'PAYSTUDIO',
        ]);

        $this->assertFalse($response->isTokenized());
        $this->assertTrue($response->isRejected());
        $this->assertNull($response->token());
    }

    public function testItIsNotTokenizedWithoutAToken()
    {
        $this->assertFalse(TokenizeResponse::fromArray(['status' => self::OK])->isTokenized());
        $this->assertFalse(TokenizeResponse::fromArray(['status' => self::OK, 'instrument' => ['token' => ['subtoken' => '8613420011350081']]])->isTokenized());
    }

    public function testItSerializesBackTheResponse()
    {
        $array = TokenizeResponse::fromArray([
            'status' => self::OK,
            'provider' => 'PAYSTUDIO',
            'instrument' => ['token' => self::TOKEN],
        ])->toArray();

        $this->assertSame(self::OK, $array['status']);
        $this->assertSame(self::TOKEN['token'], $array['instrument']['token']['token']);
        $this->assertArrayNotHasKey('otp', $array['instrument']);
        $this->assertArrayNotHasKey('additional', $array);

        $rejected = TokenizeResponse::fromArray(['status' => ['status' => 'REJECTED', 'reason' => 'NV', 'message' => 'Rechazada']])->toArray();
        $this->assertArrayNotHasKey('instrument', $rejected);
    }
}
