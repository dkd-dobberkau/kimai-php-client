<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\Customer;
use Kimai\Model\Project;
use PHPUnit\Framework\TestCase;

final class ProjectTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Website Redesign',
            'customer' => ['id' => 1, 'name' => 'ACME Corp'],
            'visible' => true,
            'billable' => true,
            'color' => '#0000ff',
        ];
        $project = Project::fromArray($data);
        $this->assertSame(1, $project->id);
        $this->assertSame('Website Redesign', $project->name);
        $this->assertInstanceOf(Customer::class, $project->customer);
        $this->assertSame('ACME Corp', $project->customer->name);
    }

    public function testFromArrayWithCustomerId(): void
    {
        $data = ['id' => 1, 'name' => 'Internal', 'customer' => 5];
        $project = Project::fromArray($data);
        $this->assertNull($project->customer);
        $this->assertSame(5, $project->customerId);
    }
}
