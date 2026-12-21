<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PHPUnit\Framework\Attributes\DataProvider;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionInformation;

class ProcessTest extends GatewayTestCase
{
    public function testItProcessesACardPayment()
    {
        $response = $this->gateway()->process($this->processRequest([
            'instrument' => ['credit' => ['code' => '1', 'type' => '03', 'groupCode' => 'X', 'installment' => 3]],
        ]));

        $this->assertTrue($response->isApproved());
        $this->assertSame(455, $response->internalReference());
        $this->assertSame('ORDER_1', $response->reference());
        $this->assertSame('000000', $response->authorization());
        $this->assertSame('0008', $response->lastDigits());
        $this->assertSame(15000.0, $response->amount()->total());
        $this->assertSame(3, $response->installments());
        $this->assertFalse($response->refunded());

        $this->assertSame(['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'], $this->sent()['instrument']['card']);
        $this->assertSame(3, $this->sent()['instrument']['credit']['installment']);
        $this->assertSame('CLRUT', $this->sent()['payer']['documentType']);
        $this->assertArrayNotHasKey('action', $this->sent());
    }

    public function testItProcessesATokenPayment()
    {
        $response = $this->gateway()->process($this->processRequest([
            'instrument' => ['card' => null, 'token' => ['token' => 'cbdfb8e3304270a8ef107eeb19729f397a1fe1e045bf2e704e4f62c5242e91b6', 'cvv' => '123']],
        ]));

        $this->assertTrue($response->isApproved());
        $this->assertArrayNotHasKey('card', $this->sent()['instrument']);
        $this->assertSame('123', $this->sent()['instrument']['token']['cvv']);
    }

    public function testItHandlesARejectedPayment()
    {
        $response = $this->gateway()->process($this->processRequest(['payment' => ['reference' => 'REJECTED']]));

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isApproved());
        $this->assertTrue($response->isRejected());
        $this->assertSame('05', $response->status()->reason());
    }

    public function testItProcessesAPaymentWithDispersion()
    {
        $response = $this->gateway()->process($this->processRequest([
            'payment' => [
                'amount' => ['currency' => 'CLP', 'total' => 15000],
                'dispersion' => [
                    ['agreement' => 30, 'agreementType' => 'MERCHANT', 'amount' => ['currency' => 'CLP', 'total' => 10000]],
                    ['agreement' => 31, 'agreementType' => 'MERCHANT', 'amount' => ['currency' => 'CLP', 'total' => 5000]],
                ],
            ],
        ]));

        $this->assertCount(2, $this->sent()['payment']['dispersion']);
        $this->assertCount(2, $response->dispersion());
        $this->assertContainsOnlyInstancesOf(TransactionInformation::class, $response->dispersion());

        $child = $response->dispersionFor(31);
        $this->assertTrue($child->isApproved());
        $this->assertSame(5000.0, $child->amount()->total());
        $this->assertSame('000001', $child->authorization());
        $this->assertNull($response->dispersionFor(99));
    }

    public static function invalidProcessRequests(): array
    {
        return [
            'without payer' => [['payer' => null], 'The payer is required to process'],
            'without payment' => [['payment' => null], 'The payment is required to process'],
            'without card or token' => [['instrument' => ['pin' => '1234']], 'The instrument card number or token is required'],
            'with an unknown action' => [['action' => 'checkout'], 'The only action allowed to process is checkin'],
        ];
    }

    #[DataProvider('invalidProcessRequests')]
    public function testItValidatesTheProcessRequest(array $overrides, string $message)
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage($message);

        $this->gateway()->process(array_filter(array_replace($this->processRequest(), $overrides), fn ($value) => $value !== null));
    }

    public function testItDoesNotLogTheSensitiveCardData()
    {
        $logger = $this->logger();

        $this->gateway(['logger' => $logger])->process($this->processRequest([
            'instrument' => ['otp' => '987654', 'pin' => '1234'],
        ]));

        $logged = json_encode($logger->records);
        $this->assertStringNotContainsString('4110760000000081', $logged);
        $this->assertStringNotContainsString('"123"', $logged);
        $this->assertStringNotContainsString('987654', $logged);

        $instrument = $logger->records[0][1]['instrument'];
        $this->assertSame('****0081', $instrument['card']['number']);
        $this->assertSame('***', $instrument['card']['cvv']);
        $this->assertSame('***', $instrument['otp']);
        $this->assertSame('***', $instrument['pin']);
        $this->assertSame('***', $instrument['card']['expiration']);
        $this->assertSame(['login'], array_keys($logger->records[0][1]['auth']));

        // The request sent to the service keeps the real data
        $this->assertSame('4110760000000081', $this->sent()['instrument']['card']['number']);
    }

    public function testItChargesEachStoreOfAMallWithTheInstallmentsQueried()
    {
        $mall = [
            'payment' => ['reference' => 'MALL_1', 'description' => 'Mall', 'amount' => ['currency' => 'CLP', 'total' => 1500]],
            'dispersions' => [
                ['payment' => ['agreementType' => 'MERCHANT', 'reference' => 'STORE_A', 'amount' => ['currency' => 'CLP', 'total' => 500]]],
                ['payment' => ['agreement' => 12, 'agreementType' => 'MERCHANT', 'reference' => 'STORE_B', 'amount' => ['currency' => 'CLP', 'total' => 1000]]],
            ],
        ];
        $mall['dispersions'][0]['instrument']['credit'] = ['kind' => 'ISSUER_UNKNOWN', 'installment' => 5];
        $mall['dispersions'][1]['instrument']['credit'] = ['kind' => 'MERCHANT_WITHOUT_INTEREST', 'installment' => 3];

        $interests = $this->gateway()->interests(['instrument' => ['card' => self::CARD], ...$mall]);
        $mall['dispersions'][0]['metadata'] = ['interestQueryCode' => $interests->dispersionFor(null)->interestQueryCode()];

        $response = $this->gateway()->process($this->processRequest($mall));

        $sent = $this->sent();
        $this->assertArrayNotHasKey('dispersion', $sent['payment']);
        $this->assertSame(['interestQueryCode' => 'IQC-MAIN'], $sent['dispersions'][0]['metadata']);
        $this->assertSame(['credit' => ['installment' => 3, 'kind' => 'MERCHANT_WITHOUT_INTEREST']], $sent['dispersions'][1]['instrument']);
        $this->assertArrayNotHasKey('metadata', $sent['dispersions'][1]);
        $this->assertTrue($response->isApproved());
        $this->assertSame('STORE_A', $response->dispersionFor(null)->reference());
        $this->assertSame('STORE_B', $response->dispersionFor(12)->reference());
        $this->assertSame(3, $response->dispersionFor(12)->additional()['installments']);
    }

    public function testItDoesNotMixBothDispersionFormats()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('Send the dispersion on dispersions or on payment.dispersion, not on both');

        $this->gateway()->process($this->processRequest([
            'payment' => ['dispersion' => [['agreement' => 31, 'agreementType' => 'MERCHANT', 'amount' => ['currency' => 'CLP', 'total' => 15000]]]],
            'dispersions' => [['payment' => ['agreementType' => 'MERCHANT', 'reference' => 'STORE_A', 'amount' => ['currency' => 'CLP', 'total' => 15000]]]],
        ]));
    }
}
