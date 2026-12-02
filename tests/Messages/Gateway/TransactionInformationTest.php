<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionInformation;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;
use PlacetoPay\PlacetoPaySdk\Tests\Mocks\RestCarrierMock;

class TransactionInformationTest extends BaseTestCase
{
    private function data(array $overrides = []): array
    {
        return RestCarrierMock::instance()->gatewayTransactionData($overrides);
    }

    public function testItParsesTheTransaction()
    {
        $transaction = TransactionInformation::fromArray($this->data());

        $this->assertTrue($transaction->isApproved());
        $this->assertSame(455, $transaction->internalReference());
        $this->assertSame('1945768', $transaction->reference());
        $this->assertSame('visa', $transaction->franchise());
        $this->assertSame('Visa', $transaction->franchiseName());
        $this->assertSame('000000', $transaction->authorization());
        $this->assertSame('455', $transaction->receipt());
        $this->assertSame('AUTH_ONLY', $transaction->type());
        $this->assertSame('CREDIBANCO', $transaction->provider());
        $this->assertSame(3714.0, $transaction->amount()->total());
        $this->assertSame(1.0, $transaction->conversion()->factor());
        $this->assertNull($transaction->discount());
        $this->assertSame(['id' => 'f4ec45ea4c83039384b189df2c1a6891', 'b24' => '000'], $transaction->processorFields());
    }

    public function testItNormalizesTheValuesReturnedAsStrings()
    {
        $transaction = TransactionInformation::fromArray($this->data([
            'internalReference' => '455',
            'refunded' => 'true',
            'agreement' => '30',
        ]));

        $this->assertSame(455, $transaction->internalReference());
        $this->assertTrue($transaction->refunded());
        $this->assertSame(30, $transaction->agreement());

        $this->assertFalse(TransactionInformation::fromArray($this->data(['refunded' => 'false']))->refunded());
        $this->assertNull(TransactionInformation::fromArray($this->data(['internalReference' => null]))->internalReference());
    }

    public function testItReadsTheInstallmentsFromTheAdditionalData()
    {
        $this->assertSame(3, TransactionInformation::fromArray($this->data())->installments());
        $this->assertSame(6, TransactionInformation::fromArray($this->data(['additional' => ['installments' => '6']]))->installments());
        $this->assertNull(TransactionInformation::fromArray($this->data(['additional' => []]))->installments());
    }

    public function testItReadsTheProcessUrl()
    {
        $transaction = TransactionInformation::fromArray($this->data([
            'status' => ['status' => 'PENDING', 'reason' => 'PT', 'message' => 'Pendiente', 'date' => '2021-09-20T21:56:29-05:00'],
            'redirection' => ['processURL' => 'https://gateway-test.placetopay.com/3ds/455'],
        ]));

        $this->assertSame(StatusType::PENDING, $transaction->status()->type());
        $this->assertSame('https://gateway-test.placetopay.com/3ds/455', $transaction->processUrl());
        $this->assertSame('', TransactionInformation::fromArray($this->data())->processUrl());
    }

    public function testItParsesTheDispersion()
    {
        $transaction = TransactionInformation::fromArray($this->data([
            'dispersion' => [
                $this->data(['agreement' => 30, 'internalReference' => 456, 'amount' => ['currency' => 'CLP', 'total' => 10000]]),
                'not a transaction',
                $this->data(['agreement' => 31, 'internalReference' => 457, 'amount' => ['currency' => 'CLP', 'total' => 5000]]),
            ],
        ]));

        $this->assertCount(2, $transaction->dispersion());
        $this->assertSame([0, 1], array_keys($transaction->dispersion()));
        $this->assertSame(457, $transaction->dispersionFor(31)->internalReference());
        $this->assertSame(5000.0, $transaction->dispersionFor(31)->amount()->total());
        $this->assertNull($transaction->dispersionFor(99));
    }

    public function testItSerializesBackTheTransaction()
    {
        $data = $this->data(['dispersion' => [$this->data(['agreement' => 30])]]);
        $array = TransactionInformation::fromArray($data)->toArray();

        $this->assertSame($data['status'], $array['status']);
        $this->assertSame(455, $array['internalReference']);
        $this->assertSame(['currency' => 'USD', 'total' => 3714.0], $array['amount']);
        $this->assertSame($data['additional'], $array['additional']);
        $this->assertSame(30, $array['dispersion'][0]['agreement']);
        $this->assertArrayNotHasKey('discount', $array);
        // false is kept, only the empty values are left out
        $this->assertFalse($array['refunded']);
    }

    public function testItDefaultsTheStatusWhenItIsMissing()
    {
        $transaction = TransactionInformation::fromArray([]);

        $this->assertSame(StatusType::ERROR, $transaction->status()->type());
        $this->assertNull($transaction->internalReference());
        $this->assertSame([], $transaction->dispersion());
    }
}
