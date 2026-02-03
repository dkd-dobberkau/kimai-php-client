<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\Activity;
use Kimai\Model\Project;
use Kimai\Model\Timesheet;
use Kimai\Model\User;
use PHPUnit\Framework\TestCase;

final class TimesheetTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'begin' => '2024-01-15T08:00:00+01:00',
            'end' => '2024-01-15T12:00:00+01:00',
            'duration' => 14400,
            'description' => 'Working on feature',
            'rate' => 100.00,
            'internalRate' => 80.00,
            'exported' => false,
            'billable' => true,
            'project' => ['id' => 1, 'name' => 'Project'],
            'activity' => ['id' => 1, 'name' => 'Development'],
            'user' => ['id' => 1, 'username' => 'admin'],
        ];

        $timesheet = Timesheet::fromArray($data);

        $this->assertSame(1, $timesheet->id);
        $this->assertSame('2024-01-15', $timesheet->begin->format('Y-m-d'));
        $this->assertSame(14400, $timesheet->duration);
        $this->assertInstanceOf(Project::class, $timesheet->project);
        $this->assertInstanceOf(Activity::class, $timesheet->activity);
        $this->assertInstanceOf(User::class, $timesheet->user);
    }

    public function testIsRunning(): void
    {
        $running = Timesheet::fromArray([
            'id' => 1,
            'begin' => '2024-01-15T08:00:00+01:00',
            'end' => null,
            'rate' => 0,
            'internalRate' => 0,
        ]);

        $stopped = Timesheet::fromArray([
            'id' => 2,
            'begin' => '2024-01-15T08:00:00+01:00',
            'end' => '2024-01-15T12:00:00+01:00',
            'rate' => 0,
            'internalRate' => 0,
        ]);

        $this->assertTrue($running->isRunning());
        $this->assertFalse($stopped->isRunning());
    }
}
