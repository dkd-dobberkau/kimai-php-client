<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\Activity;
use Kimai\Model\Project;
use PHPUnit\Framework\TestCase;

final class ActivityTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Development',
            'project' => ['id' => 1, 'name' => 'Website'],
            'visible' => true,
            'billable' => true,
        ];
        $activity = Activity::fromArray($data);
        $this->assertSame(1, $activity->id);
        $this->assertSame('Development', $activity->name);
        $this->assertInstanceOf(Project::class, $activity->project);
    }

    public function testGlobalActivity(): void
    {
        $data = ['id' => 1, 'name' => 'Meeting', 'project' => null];
        $activity = Activity::fromArray($data);
        $this->assertNull($activity->project);
        $this->assertNull($activity->projectId);
    }
}
