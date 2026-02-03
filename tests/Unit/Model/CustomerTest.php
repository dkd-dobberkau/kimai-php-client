<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\Customer;
use PHPUnit\Framework\TestCase;

final class CustomerTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'name' => 'ACME Corp',
            'number' => 'C-001',
            'comment' => 'Important client',
            'visible' => true,
            'billable' => true,
            'currency' => 'EUR',
            'color' => '#ff0000',
        ];

        $customer = Customer::fromArray($data);

        $this->assertSame(1, $customer->id);
        $this->assertSame('ACME Corp', $customer->name);
        $this->assertSame('C-001', $customer->number);
        $this->assertSame('#ff0000', $customer->color);
    }

    public function testFromArrayWithMinimalData(): void
    {
        $data = ['id' => 1, 'name' => 'Test'];

        $customer = Customer::fromArray($data);

        $this->assertSame(1, $customer->id);
        $this->assertNull($customer->number);
        $this->assertSame('EUR', $customer->currency);
    }
}
