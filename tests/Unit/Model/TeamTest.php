<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\Team;
use Kimai\Model\User;
use PHPUnit\Framework\TestCase;

final class TeamTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Development Team',
            'color' => '#ff0000',
            'members' => [
                ['id' => 1, 'username' => 'admin'],
                ['id' => 2, 'username' => 'developer'],
            ],
        ];

        $team = Team::fromArray($data);

        $this->assertSame(1, $team->id);
        $this->assertSame('Development Team', $team->name);
        $this->assertCount(2, $team->members);
        $this->assertInstanceOf(User::class, $team->members[0]);
    }
}
