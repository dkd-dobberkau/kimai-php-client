<?php

declare(strict_types=1);

namespace Kimai\Tests\Unit\Exception;

use Kimai\Exception\KimaiException;
use PHPUnit\Framework\TestCase;

final class KimaiExceptionTest extends TestCase
{
    public function testCanBeCreatedWithStatusCodeAndBody(): void
    {
        $exception = new KimaiException('Error message', 400, '{"error": "details"}');
        $this->assertSame('Error message', $exception->getMessage());
        $this->assertSame(400, $exception->getStatusCode());
        $this->assertSame('{"error": "details"}', $exception->getResponseBody());
    }

    public function testDefaultValues(): void
    {
        $exception = new KimaiException('Error');
        $this->assertSame(0, $exception->getStatusCode());
        $this->assertNull($exception->getResponseBody());
    }
}
