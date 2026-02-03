<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit;

use Kimai\Api\ActivitiesApi;
use Kimai\Api\CustomersApi;
use Kimai\Api\ProjectsApi;
use Kimai\Api\TeamsApi;
use Kimai\Api\TimesheetsApi;
use Kimai\Api\UsersApi;
use Kimai\Http\HttpClientInterface;
use Kimai\KimaiClient;
use PHPUnit\Framework\TestCase;

final class KimaiClientTest extends TestCase
{
    public function testProvidesApiAccessors(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $client = new KimaiClient('https://example.com', 'token', 'user', $httpClient);

        $this->assertInstanceOf(TimesheetsApi::class, $client->timesheets());
        $this->assertInstanceOf(CustomersApi::class, $client->customers());
        $this->assertInstanceOf(ProjectsApi::class, $client->projects());
        $this->assertInstanceOf(ActivitiesApi::class, $client->activities());
        $this->assertInstanceOf(UsersApi::class, $client->users());
        $this->assertInstanceOf(TeamsApi::class, $client->teams());
    }

    public function testLazyLoadsApiInstances(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $client = new KimaiClient('https://example.com', 'token', 'user', $httpClient);

        $this->assertSame($client->timesheets(), $client->timesheets());
        $this->assertSame($client->customers(), $client->customers());
        $this->assertSame($client->projects(), $client->projects());
        $this->assertSame($client->activities(), $client->activities());
        $this->assertSame($client->users(), $client->users());
        $this->assertSame($client->teams(), $client->teams());
    }
}
