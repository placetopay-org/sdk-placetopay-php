<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Functionality\Gateway;

class QueryTest extends GatewayTestCase
{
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

    public function testItAlwaysDigestsWithSha256()
    {
        $response = $this->gateway(['algorithm' => 'sha1'])->query(230364);

        $this->assertTrue($response->isSuccessful());
    }
}
