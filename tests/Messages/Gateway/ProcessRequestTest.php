<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Entities\Card;
use PlacetoPay\PlacetoPaySdk\Entities\DispersionPayment;
use PlacetoPay\PlacetoPaySdk\Entities\Instrument;
use PlacetoPay\PlacetoPaySdk\Entities\Person;
use PlacetoPay\PlacetoPaySdk\Entities\Token;
use PlacetoPay\PlacetoPaySdk\Exceptions\PlacetoPayException;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\ProcessRequest;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class ProcessRequestTest extends BaseTestCase
{
    private function data(array $overrides = []): array
    {
        return array_replace([
            'payer' => ['documentType' => 'CLRUT', 'document' => '11.111.111-1', 'name' => 'John', 'surname' => 'Doe', 'email' => 'john@doe.com'],
            'instrument' => ['card' => ['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123']],
            'payment' => ['reference' => 'ORDER_1', 'description' => 'Order', 'amount' => ['currency' => 'CLP', 'total' => 15000]],
        ], $overrides);
    }

    public function testItParsesAndSerializesTheRequest()
    {
        $request = ProcessRequest::fromArray($this->data([
            'buyer' => ['name' => 'Jane', 'email' => 'jane@doe.com'],
            'action' => 'checkin',
            'locale' => 'es_CL',
            'additional' => ['source' => 'app'],
            'metadata' => ['interestQueryCode' => 'IQC-123'],
            'idempotenceKey' => 'IDEMPOTENCE_1',
            'notificationURL' => 'https://merchant.test/notify',
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'PHPUnit',
        ]));

        $this->assertSame('John', $request->payer()->name());
        $this->assertSame('Jane', $request->buyer()->name());
        $this->assertSame('4110760000000081', $request->instrument()->card()->number());
        $this->assertSame('ORDER_1', $request->payment()->reference());
        $this->assertTrue($request->isCheckin());
        $this->assertSame(['interestQueryCode' => 'IQC-123'], $request->metadata());

        $array = $request->toArray();
        $this->assertSame('checkin', $array['action']);
        $this->assertSame('es_CL', $array['locale']);
        $this->assertSame('IDEMPOTENCE_1', $array['idempotenceKey']);
        $this->assertSame('https://merchant.test/notify', $array['notificationURL']);
        $this->assertSame(['source' => 'app'], $array['additional']);
        $this->assertSame(['number' => '4110760000000081', 'expiration' => '12/29', 'cvv' => '123'], $array['instrument']['card']);
    }

    public function testItLeavesOutTheEmptyFields()
    {
        $array = ProcessRequest::fromArray($this->data())->toArray();

        $this->assertSame(['payer', 'instrument', 'payment'], array_keys($array));
        $this->assertFalse(ProcessRequest::fromArray($this->data())->isCheckin());
    }

    public function testItCanBeBuiltWithTheEntities()
    {
        $request = new ProcessRequest(
            payer: new Person(name: 'John', email: 'john@doe.com'),
            instrument: new Instrument(token: new Token(token: 'a_token')),
            payment: DispersionPayment::fromArray(['reference' => 'ORDER_1', 'amount' => ['currency' => 'CLP', 'total' => 15000]]),
        );

        $this->assertSame(['token' => 'a_token'], $request->toArray()['instrument']['token']);
    }

    public function testTheConstructorValidatesTheInstrument()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The instrument card number or token is required');

        new ProcessRequest(
            payer: new Person(name: 'John'),
            instrument: new Instrument(card: new Card(expiration: '12/29')),
            payment: DispersionPayment::fromArray(['reference' => 'ORDER_1']),
        );
    }

    public function testTheConstructorValidatesTheAction()
    {
        $this->expectException(PlacetoPayException::class);
        $this->expectExceptionMessage('The only action allowed to process is checkin');

        ProcessRequest::fromArray($this->data(['action' => 'refund']));
    }
}
