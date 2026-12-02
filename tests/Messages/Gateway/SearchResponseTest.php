<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Messages\Gateway;

use PlacetoPay\PlacetoPaySdk\Entities\Status;
use PlacetoPay\PlacetoPaySdk\Enums\StatusType;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\SearchResponse;
use PlacetoPay\PlacetoPaySdk\Message\Gateway\TransactionInformation;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;
use PlacetoPay\PlacetoPaySdk\Tests\Mocks\RestCarrierMock;

class SearchResponseTest extends BaseTestCase
{
    private function transaction(int $internalReference, StatusType $status = StatusType::APPROVED): array
    {
        return RestCarrierMock::instance()->gatewayTransactionData([
            'internalReference' => $internalReference,
            'status' => Status::quick($status, '00', 'Message', '2021-09-20T21:56:29-05:00')->toArray(),
        ]);
    }

    public function testItParsesTheTransactions()
    {
        $response = SearchResponse::fromArray([
            'status' => ['status' => 'OK', 'reason' => '00', 'message' => 'OK'],
            'transactions' => [
                $this->transaction(453, StatusType::REJECTED),
                'not a transaction',
                $this->transaction(454),
                $this->transaction(455),
            ],
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertCount(3, $response->transactions());
        $this->assertSame([0, 1, 2], array_keys($response->transactions()));
        $this->assertContainsOnlyInstancesOf(TransactionInformation::class, $response->transactions());
    }

    public function testItFindsTheFirstApprovedTransaction()
    {
        $response = SearchResponse::fromArray([
            'status' => ['status' => 'OK', 'reason' => '00', 'message' => 'OK'],
            'transactions' => [$this->transaction(453, StatusType::REJECTED), $this->transaction(454), $this->transaction(455)],
        ]);

        $this->assertSame(454, $response->lastApprovedTransaction()->internalReference());
    }

    public function testItHandlesAResponseWithoutApprovedTransactions()
    {
        $response = SearchResponse::fromArray([
            'status' => ['status' => 'OK', 'reason' => '00', 'message' => 'OK'],
            'transactions' => [$this->transaction(453, StatusType::REJECTED)],
        ]);

        $this->assertNull($response->lastApprovedTransaction());
        $this->assertSame([], SearchResponse::fromArray(['status' => ['status' => 'OK']])->transactions());
    }

    public function testItSerializesBackTheTransactions()
    {
        $array = SearchResponse::fromArray([
            'status' => ['status' => 'OK', 'reason' => '00', 'message' => 'OK', 'date' => '2021-09-20T21:56:29-05:00'],
            'transactions' => [$this->transaction(454)],
        ])->toArray();

        $this->assertSame('OK', $array['status']['status']);
        $this->assertSame(454, $array['transactions'][0]['internalReference']);
    }
}
