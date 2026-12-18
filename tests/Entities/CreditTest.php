<?php

namespace PlacetoPay\PlacetoPaySdk\Tests\Entities;

use PlacetoPay\PlacetoPaySdk\Entities\Credit;
use PlacetoPay\PlacetoPaySdk\Entities\CreditOption;
use PlacetoPay\PlacetoPaySdk\Tests\BaseTestCase;

class CreditTest extends BaseTestCase
{
    public function testItHandlesACreditWithoutAllItsData()
    {
        $credit = Credit::fromArray(['installment' => 3]);

        $this->assertNull($credit->code());
        $this->assertSame(['installment' => 3], $credit->toArray());
    }

    public function testItChargesASingleInstallmentByDefault()
    {
        $this->assertSame(1, (Credit::fromArray(['code' => '1', 'type' => '02', 'groupCode' => 'C']))->installment());
    }

    public function testItCreatesASingleInstallmentCredit()
    {
        $this->assertSame(['installment' => 1], Credit::oneInstallment()->toArray());
        $this->assertSame(
            ['code' => '1', 'type' => '02', 'groupCode' => 'C', 'installment' => 1],
            Credit::oneInstallment(code: '1', type: '02', groupCode: 'C')->toArray()
        );
    }

    public function testItSendsTheKindOfTheCredit()
    {
        $credit = Credit::fromArray(['kind' => 'MERCHANT_WITHOUT_INTEREST', 'installment' => 3]);

        $this->assertSame('MERCHANT_WITHOUT_INTEREST', $credit->kind());
        $this->assertSame(['installment' => 3, 'kind' => 'MERCHANT_WITHOUT_INTEREST'], $credit->toArray());
    }

    public function testItReadsTheOptionsIdentifiedByKind()
    {
        $option = CreditOption::fromArray(['installment' => 3, 'description' => 'Sin interés', 'kind' => 'MERCHANT_WITHOUT_INTEREST']);

        $this->assertSame([3], $option->installments());
        $this->assertSame('MERCHANT_WITHOUT_INTEREST', $option->kind());
        $this->assertSame(['installment' => 3, 'kind' => 'MERCHANT_WITHOUT_INTEREST'], $option->toCredit(3)->toArray());
    }

    public function testItKeepsTheOptionsWithCodes()
    {
        $option = CreditOption::fromArray(['code' => '1', 'type' => '02', 'groupCode' => 'C', 'installments' => ['1', '3']]);

        $this->assertSame([1, 3], $option->installments());
        $this->assertSame(['code' => '1', 'type' => '02', 'groupCode' => 'C', 'installment' => 3], $option->toCredit(3)->toArray());
    }
}
