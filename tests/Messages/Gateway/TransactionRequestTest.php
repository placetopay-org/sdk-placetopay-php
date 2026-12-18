<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PHPUnit\Framework\Attributes\DataProvider;
use PlacetoPay\PlacetoPaySdk\Entities\AmountBase;
use PlacetoPay\PlacetoPaySdk\Enums\GatewayAction;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionRequest;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class TransactionRequestTest extends BaseTestCase
{
    public function testItAcceptsTheActionAsStringOrEnum()
    {
        $this->assertSame(GatewayAction::REFUND, TransactionRequest::fromArray(['internalReference' => 455, 'action' => 'refund'])->action());
        $this->assertSame(GatewayAction::CHECKOUT, TransactionRequest::fromArray(['internalReference' => 455, 'action' => GatewayAction::CHECKOUT])->action());
    }

    public function testItCastsTheInternalReference()
    {
        $this->assertSame(455, TransactionRequest::fromArray(['internalReference' => '455', 'action' => 'reverse'])->internalReference());
    }

    public function testItSendsTheAmountInsideThePayment()
    {
        $request = new TransactionRequest(
            internalReference: 455,
            action: GatewayAction::REFUND,
            amount: new AmountBase('CLP', 3000),
            authorization: '000000',
            locale: 'es_CL',
        );

        $this->assertSame([
            'locale' => 'es_CL',
            'internalReference' => 455,
            'action' => 'refund',
            'authorization' => '000000',
            'payment' => ['amount' => ['currency' => 'CLP', 'total' => 3000.0]],
        ], $request->toArray());
    }

    public function testItLeavesOutThePaymentWithoutAmount()
    {
        $this->assertSame(
            ['internalReference' => 455, 'action' => 'reverse'],
            TransactionRequest::fromArray(['internalReference' => 455, 'action' => 'reverse'])->toArray()
        );
    }

    public static function invalidRequests(): array
    {
        return [
            'without internalReference' => [['action' => 'reverse'], 'The internalReference and the action are required'],
            'without action' => [['internalReference' => 455], 'The internalReference and the action are required'],
            'with an unknown action' => [['internalReference' => 455, 'action' => 'void'], 'Unknown transaction action void'],
        ];
    }

    #[DataProvider('invalidRequests')]
    public function testItValidatesTheRequest(array $data, string $message)
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage($message);

        TransactionRequest::fromArray($data);
    }
}
