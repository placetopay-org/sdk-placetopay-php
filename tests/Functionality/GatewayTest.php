<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality;

use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Gateway;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionInformation;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;
use PlacetoPay\PlacetoPaySdk\Tests\Mocks\RestCarrierMock;
use Psr\Log\AbstractLogger;
use Stringable;

class GatewayTest extends BaseTestCase
{
    private const PAYER = [
        'documentType' => 'CLRUT',
        'document' => '11.111.111-1',
        'name' => 'Cassie',
        'surname' => 'Walsh',
        'email' => 'lance04@lockman.com',
    ];

    private const CARD = ['number' => '4110 7600 0000 0081', 'expiration' => '12/29', 'cvv' => '123'];

    private function gateway(array $overrides = []): Gateway
    {
        return new Gateway($this->getDefaultSettings(array_replace(['baseUrl' => 'https://gateway-test.placetopay.com'], $overrides)));
    }

    private function processRequest(array $overrides = []): array
    {
        return array_replace_recursive([
            'payer' => self::PAYER,
            'instrument' => ['card' => self::CARD],
            'payment' => [
                'reference' => 'ORDER_1',
                'description' => 'Testing direct payment',
                'amount' => ['currency' => 'CLP', 'total' => 15000],
            ],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
        ], $overrides);
    }

    private function sent(): array
    {
        return RestCarrierMock::instance()->parameters();
    }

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

    public function testItHoldsTheFundsAndCapturesThem()
    {
        $gateway = $this->gateway();

        $response = $gateway->process($this->processRequest(['action' => 'checkin']));
        $this->assertSame('checkin', $this->sent()['action']);
        $this->assertSame('CHECKIN', $response->type());

        $capture = $gateway->checkout($response->internalReference(), ['currency' => 'CLP', 'total' => 12000]);
        $this->assertSame(['internalReference' => 455, 'action' => 'checkout', 'payment' => ['amount' => ['currency' => 'CLP', 'total' => 12000]]], array_diff_key($this->sent(), ['auth' => null]));
        $this->assertTrue($capture->isApproved());
        $this->assertSame('CHECKOUT', $capture->type());
        $this->assertSame(456, $capture->internalReference());

        $gateway->reauthorize(455, ['currency' => 'CLP', 'total' => 20000]);
        $this->assertSame('reauthorization', $this->sent()['action']);
        $this->assertArrayNotHasKey('authorization', $this->sent());
    }

    public function testItSendsTheAuthorizationOfTheOriginalTransaction()
    {
        $gateway = $this->gateway();
        $amount = ['currency' => 'CLP', 'total' => 3000];

        $gateway->reverse(455, '000000');
        $this->assertSame('000000', $this->sent()['authorization']);
        $this->assertArrayNotHasKey('payment', $this->sent());

        $gateway->refund(455, $amount, '000001');
        $this->assertSame('000001', $this->sent()['authorization']);
        $this->assertEquals(3000, $this->sent()['payment']['amount']['total']);

        $gateway->refund(455, authorization: '000002');
        $this->assertSame('000002', $this->sent()['authorization']);
        $this->assertArrayNotHasKey('payment', $this->sent());

        $gateway->checkout(455, $amount, '000003');
        $this->assertSame(['internalReference' => 455, 'action' => 'checkout', 'authorization' => '000003', 'payment' => ['amount' => $amount]], array_diff_key($this->sent(), ['auth' => null]));

        $gateway->reauthorize(455, $amount, '000004');
        $this->assertSame('000004', $this->sent()['authorization']);
    }

    public function testItReversesAndRefundsTransactions()
    {
        $gateway = $this->gateway();

        $this->assertTrue($gateway->reverse(455)->isApproved());
        $this->assertSame('reverse', $this->sent()['action']);
        $this->assertArrayNotHasKey('payment', $this->sent());

        $this->assertTrue($gateway->refund(455, ['currency' => 'CLP', 'total' => 3000])->isApproved());
        $this->assertSame('refund', $this->sent()['action']);
        $this->assertEquals(3000, $this->sent()['payment']['amount']['total']);

        $gateway->confirm(455);
        $this->assertSame('confirm', $this->sent()['action']);
        $gateway->cancel(455);
        $this->assertSame('cancel', $this->sent()['action']);
    }

    public function testItHandlesAFailedTransactionAction()
    {
        $response = $this->gateway()->reverse(404);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(StatusType::FAILED, $response->status()->type());
    }

    public function testItQueriesATransactionByItsInternalReference()
    {
        $response = $this->gateway()->query(230364);

        $this->assertSame(['internalReference' => 230364], array_diff_key($this->sent(), ['auth' => null]));
        $this->assertSame(230364, $response->internalReference());
        $this->assertTrue($response->isApproved());

        $this->assertFalse($this->gateway()->query(404)->isSuccessful());
    }

    public function testItSearchesTransactionsByReference()
    {
        $response = $this->gateway()->search('ORDER_1', ['currency' => 'CLP', 'total' => 15000]);

        $this->assertSame('ORDER_1', $this->sent()['reference']);
        $this->assertSame(['currency' => 'CLP', 'total' => 15000], $this->sent()['amount']);
        $this->assertTrue($response->isSuccessful());
        $this->assertCount(2, $response->transactions());
        $this->assertSame(454, $response->lastApprovedTransaction()->internalReference());

        $notFound = $this->gateway()->search('NOT_FOUND', ['currency' => 'CLP', 'total' => 15000]);
        $this->assertSame([], $notFound->transactions());
        $this->assertNull($notFound->lastApprovedTransaction());
    }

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
        $this->gateway()->interests(['instrument' => ['card' => ['number' => '4110760000000081']]]);
    }

    public function testItAlwaysDigestsWithSha256()
    {
        $response = $this->gateway(['algorithm' => 'sha1'])->query(230364);

        $this->assertTrue($response->isSuccessful());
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

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidProcessRequests')]
    public function testItValidatesTheProcessRequest(array $overrides, string $message)
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage($message);

        $this->gateway()->process(array_filter(array_replace($this->processRequest(), $overrides), fn ($value) => $value !== null));
    }

    public function testItDoesNotLogTheSensitiveCardData()
    {
        $logger = new class() extends AbstractLogger {
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [(string)$message, $context];
            }
        };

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
        $this->assertSame('12/29', $instrument['card']['expiration']);

        // The request sent to the service keeps the real data
        $this->assertSame('4110760000000081', $this->sent()['instrument']['card']['number']);
    }

    private function tokenizeRequest(array $overrides = []): array
    {
        return array_replace_recursive([
            'payer' => self::PAYER,
            'instrument' => ['card' => self::CARD],
            'subscription' => ['reference' => 'CARD_1', 'description' => 'Testing tokenization'],
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
        ], $overrides);
    }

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
        $logger = new class() extends AbstractLogger {
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [(string)$message, $context];
            }
        };

        $this->gateway(['logger' => $logger])->tokenize($this->tokenizeRequest());

        $logged = json_encode($logger->records);
        $this->assertStringNotContainsString('4110760000000081', $logged);
        $this->assertStringNotContainsString('"123"', $logged);
        $this->assertSame('****0081', $logger->records[0][1]['instrument']['card']['number']);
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
