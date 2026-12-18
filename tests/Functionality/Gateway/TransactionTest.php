<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;

class TransactionTest extends GatewayTestCase
{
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

    public function testItHoldsTheFundsWithAToken()
    {
        $gateway = $this->gateway();
        $token = $gateway->tokenize($this->tokenizeRequest())->token();

        $response = $gateway->process($this->processRequest([
            'action' => 'checkin',
            'instrument' => ['card' => null, 'token' => ['token' => $token->token()]],
        ]));

        $this->assertSame('checkin', $this->sent()['action']);
        $this->assertSame(['token' => ['token' => $token->token()]], $this->sent()['instrument']);
        $this->assertSame('CHECKIN', $response->type());

        $this->assertTrue($gateway->checkout($response->internalReference(), ['currency' => 'CLP', 'total' => 12000])->isApproved());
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

        $this->assertTrue($gateway->reverse(455, '000000')->isApproved());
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

    public function testItRequiresTheAuthorizationToReverse()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The authorization is required to reverse');

        $this->gateway()->reverse(455, '');
    }

    public function testItHandlesAFailedTransactionAction()
    {
        $response = $this->gateway()->reverse(404, '000000');

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(StatusType::FAILED, $response->status()->type());
    }
}
