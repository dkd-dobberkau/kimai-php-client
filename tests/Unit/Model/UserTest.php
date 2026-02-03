<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Model;

use Kimai\Model\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testFromArray(): void
    {
        $data = [
            'id' => 1,
            'username' => 'admin',
            'alias' => 'Admin User',
            'email' => 'admin@example.com',
            'enabled' => true,
            'language' => 'de',
            'timezone' => 'Europe/Berlin',
            'color' => '#00ff00',
        ];

        $user = User::fromArray($data);

        $this->assertSame(1, $user->id);
        $this->assertSame('admin', $user->username);
        $this->assertSame('Admin User', $user->alias);
        $this->assertSame('Europe/Berlin', $user->timezone);
    }
}
