# Kimai PHP REST Client - Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a complete, type-safe PHP client for the Kimai REST API with PSR-18 compatibility.

**Architecture:** Fluent API with method groups (`$kimai->timesheets()->list()`), readonly DTOs for responses, Guzzle with middleware for retry/rate-limiting, PSR-6 caching support.

**Tech Stack:** PHP 8.2+, Guzzle 7, PSR-18/PSR-6, PHPUnit 10, PHPStan Level 8

---

## Task 1: Project Setup

**Files:**
- Create: `composer.json`
- Create: `phpunit.xml`
- Create: `phpstan.neon`
- Create: `.php-cs-fixer.php`
- Create: `.gitignore`

**Step 1: Create composer.json**

```json
{
    "name": "kimai/api-client",
    "description": "PHP client for the Kimai REST API",
    "type": "library",
    "license": "MIT",
    "authors": [
        {
            "name": "Olivier",
            "email": "olivier@example.com"
        }
    ],
    "require": {
        "php": "^8.2",
        "guzzlehttp/guzzle": "^7.0",
        "psr/http-client": "^1.0",
        "psr/cache": "^3.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^10.0",
        "phpstan/phpstan": "^1.10",
        "friendsofphp/php-cs-fixer": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "Kimai\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Kimai\\Tests\\": "tests/"
        }
    },
    "scripts": {
        "test": "phpunit",
        "analyse": "phpstan analyse",
        "cs-fix": "php-cs-fixer fix",
        "cs-check": "php-cs-fixer fix --dry-run --diff"
    }
}
```

**Step 2: Create phpunit.xml**

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
         cacheDirectory=".phpunit.cache">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Integration">
            <directory>tests/Integration</directory>
        </testsuite>
    </testsuites>
    <coverage>
        <report>
            <html outputDirectory="coverage"/>
        </report>
    </coverage>
    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

**Step 3: Create phpstan.neon**

```neon
parameters:
    level: 8
    paths:
        - src
    tmpDir: .phpstan.cache
```

**Step 4: Create .php-cs-fixer.php**

```php
<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/tests');

return (new PhpCsFixer\Config())
    ->setRules([
        '@PER-CS' => true,
        '@PHP82Migration' => true,
        'strict_param' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
    ])
    ->setFinder($finder)
    ->setRiskyAllowed(true);
```

**Step 5: Create .gitignore**

```
/vendor/
/.phpunit.cache/
/.phpstan.cache/
/.php-cs-fixer.cache
/coverage/
composer.lock
.env
```

**Step 6: Create directory structure**

```bash
mkdir -p src/{Api,Model,Http/Middleware,Exception}
mkdir -p tests/{Unit/{Model,Api},Integration}
```

**Step 7: Install dependencies**

Run: `composer install`

**Step 8: Commit**

```bash
git add .
git commit -m "chore: initial project setup with composer, phpunit, phpstan"
```

---

## Task 2: Exception Classes

**Files:**
- Create: `src/Exception/KimaiException.php`
- Create: `src/Exception/AuthenticationException.php`
- Create: `src/Exception/ForbiddenException.php`
- Create: `src/Exception/NotFoundException.php`
- Create: `src/Exception/ValidationException.php`
- Create: `src/Exception/RateLimitException.php`
- Create: `src/Exception/ServerException.php`
- Create: `tests/Unit/Exception/KimaiExceptionTest.php`

**Step 1: Write failing test for KimaiException**

```php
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
```

**Step 2: Run test to verify it fails**

Run: `./vendor/bin/phpunit tests/Unit/Exception/KimaiExceptionTest.php -v`
Expected: FAIL (class not found)

**Step 3: Create KimaiException**

```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

use Exception;

class KimaiException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $statusCode = 0,
        private readonly ?string $responseBody = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
```

**Step 4: Run test to verify it passes**

Run: `./vendor/bin/phpunit tests/Unit/Exception/KimaiExceptionTest.php -v`
Expected: PASS

**Step 5: Create child exceptions**

`src/Exception/AuthenticationException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class AuthenticationException extends KimaiException
{
}
```

`src/Exception/ForbiddenException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class ForbiddenException extends KimaiException
{
}
```

`src/Exception/NotFoundException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class NotFoundException extends KimaiException
{
}
```

`src/Exception/ValidationException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class ValidationException extends KimaiException
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, string> $errors */
    public function setErrors(array $errors): void
    {
        $this->errors = $errors;
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
```

`src/Exception/RateLimitException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class RateLimitException extends KimaiException
{
    public function __construct(
        string $message,
        private readonly ?int $retryAfter = null,
        ?string $responseBody = null,
    ) {
        parent::__construct($message, 429, $responseBody);
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
```

`src/Exception/ServerException.php`:
```php
<?php

declare(strict_types=1);

namespace Kimai\Exception;

final class ServerException extends KimaiException
{
}
```

**Step 6: Run PHPStan**

Run: `./vendor/bin/phpstan analyse`
Expected: No errors

**Step 7: Commit**

```bash
git add src/Exception tests/Unit/Exception
git commit -m "feat: add exception classes hierarchy"
```

---

## Task 3: Base Models (Customer, User)

**Files:**
- Create: `src/Model/Customer.php`
- Create: `src/Model/User.php`
- Create: `tests/Unit/Model/CustomerTest.php`
- Create: `tests/Unit/Model/UserTest.php`

**Step 1: Write failing test for Customer**

```php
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
        $this->assertSame('Important client', $customer->comment);
        $this->assertTrue($customer->visible);
        $this->assertTrue($customer->billable);
        $this->assertSame('EUR', $customer->currency);
        $this->assertSame('#ff0000', $customer->color);
    }

    public function testFromArrayWithMinimalData(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Test',
        ];

        $customer = Customer::fromArray($data);

        $this->assertSame(1, $customer->id);
        $this->assertSame('Test', $customer->name);
        $this->assertNull($customer->number);
        $this->assertNull($customer->comment);
        $this->assertTrue($customer->visible);
        $this->assertTrue($customer->billable);
        $this->assertSame('EUR', $customer->currency);
        $this->assertNull($customer->color);
    }
}
```

**Step 2: Run test to verify it fails**

Run: `./vendor/bin/phpunit tests/Unit/Model/CustomerTest.php -v`
Expected: FAIL (class not found)

**Step 3: Create Customer model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Customer
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $number = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public string $currency = 'EUR',
        public ?string $color = null,
        /** @var array<string, mixed> */
        public array $metaFields = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            number: $data['number'] ?? null,
            comment: $data['comment'] ?? null,
            visible: $data['visible'] ?? true,
            billable: $data['billable'] ?? true,
            currency: $data['currency'] ?? 'EUR',
            color: $data['color'] ?? null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
```

**Step 4: Run test to verify it passes**

Run: `./vendor/bin/phpunit tests/Unit/Model/CustomerTest.php -v`
Expected: PASS

**Step 5: Write failing test for User**

```php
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
        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue($user->enabled);
        $this->assertSame('de', $user->language);
        $this->assertSame('Europe/Berlin', $user->timezone);
        $this->assertSame('#00ff00', $user->color);
    }
}
```

**Step 6: Create User model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class User
{
    public function __construct(
        public int $id,
        public string $username,
        public ?string $alias = null,
        public ?string $email = null,
        public bool $enabled = true,
        public ?string $language = null,
        public ?string $timezone = null,
        public ?string $color = null,
        /** @var array<string, mixed> */
        public array $metaFields = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            username: $data['username'],
            alias: $data['alias'] ?? null,
            email: $data['email'] ?? null,
            enabled: $data['enabled'] ?? true,
            language: $data['language'] ?? null,
            timezone: $data['timezone'] ?? null,
            color: $data['color'] ?? null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
```

**Step 7: Run all tests**

Run: `./vendor/bin/phpunit tests/Unit/Model/ -v`
Expected: PASS

**Step 8: Commit**

```bash
git add src/Model tests/Unit/Model
git commit -m "feat: add Customer and User models"
```

---

## Task 4: Dependent Models (Activity, Project)

**Files:**
- Create: `src/Model/Activity.php`
- Create: `src/Model/Project.php`
- Create: `tests/Unit/Model/ActivityTest.php`
- Create: `tests/Unit/Model/ProjectTest.php`

**Step 1: Write failing test for Project**

```php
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
            'customer' => [
                'id' => 1,
                'name' => 'ACME Corp',
            ],
            'visible' => true,
            'billable' => true,
            'color' => '#0000ff',
            'comment' => 'Main project',
        ];

        $project = Project::fromArray($data);

        $this->assertSame(1, $project->id);
        $this->assertSame('Website Redesign', $project->name);
        $this->assertInstanceOf(Customer::class, $project->customer);
        $this->assertSame('ACME Corp', $project->customer->name);
        $this->assertTrue($project->visible);
        $this->assertTrue($project->billable);
        $this->assertSame('#0000ff', $project->color);
    }

    public function testFromArrayWithoutCustomer(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Internal',
            'customer' => 5, // Sometimes API returns just the ID
        ];

        $project = Project::fromArray($data);

        $this->assertSame(1, $project->id);
        $this->assertNull($project->customer);
        $this->assertSame(5, $project->customerId);
    }
}
```

**Step 2: Create Project model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Project
{
    public function __construct(
        public int $id,
        public string $name,
        public ?Customer $customer = null,
        public ?int $customerId = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public ?string $color = null,
        public ?\DateTimeImmutable $start = null,
        public ?\DateTimeImmutable $end = null,
        /** @var array<string, mixed> */
        public array $metaFields = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $customer = null;
        $customerId = null;

        if (isset($data['customer'])) {
            if (is_array($data['customer'])) {
                $customer = Customer::fromArray($data['customer']);
                $customerId = $customer->id;
            } else {
                $customerId = (int) $data['customer'];
            }
        }

        return new self(
            id: $data['id'],
            name: $data['name'],
            customer: $customer,
            customerId: $customerId,
            comment: $data['comment'] ?? null,
            visible: $data['visible'] ?? true,
            billable: $data['billable'] ?? true,
            color: $data['color'] ?? null,
            start: isset($data['start']) ? new \DateTimeImmutable($data['start']) : null,
            end: isset($data['end']) ? new \DateTimeImmutable($data['end']) : null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
```

**Step 3: Run test**

Run: `./vendor/bin/phpunit tests/Unit/Model/ProjectTest.php -v`
Expected: PASS

**Step 4: Write Activity test and model**

```php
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
            'project' => [
                'id' => 1,
                'name' => 'Website',
            ],
            'visible' => true,
            'billable' => true,
            'color' => '#ffff00',
        ];

        $activity = Activity::fromArray($data);

        $this->assertSame(1, $activity->id);
        $this->assertSame('Development', $activity->name);
        $this->assertInstanceOf(Project::class, $activity->project);
        $this->assertTrue($activity->visible);
        $this->assertTrue($activity->billable);
    }

    public function testGlobalActivity(): void
    {
        $data = [
            'id' => 1,
            'name' => 'Meeting',
            'project' => null,
        ];

        $activity = Activity::fromArray($data);

        $this->assertNull($activity->project);
        $this->assertNull($activity->projectId);
    }
}
```

**Step 5: Create Activity model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Activity
{
    public function __construct(
        public int $id,
        public string $name,
        public ?Project $project = null,
        public ?int $projectId = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public ?string $color = null,
        /** @var array<string, mixed> */
        public array $metaFields = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $project = null;
        $projectId = null;

        if (isset($data['project'])) {
            if (is_array($data['project'])) {
                $project = Project::fromArray($data['project']);
                $projectId = $project->id;
            } else {
                $projectId = (int) $data['project'];
            }
        }

        return new self(
            id: $data['id'],
            name: $data['name'],
            project: $project,
            projectId: $projectId,
            comment: $data['comment'] ?? null,
            visible: $data['visible'] ?? true,
            billable: $data['billable'] ?? true,
            color: $data['color'] ?? null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
```

**Step 6: Run all model tests**

Run: `./vendor/bin/phpunit tests/Unit/Model/ -v`
Expected: All PASS

**Step 7: Commit**

```bash
git add src/Model tests/Unit/Model
git commit -m "feat: add Project and Activity models"
```

---

## Task 5: Timesheet and Team Models

**Files:**
- Create: `src/Model/Timesheet.php`
- Create: `src/Model/Team.php`
- Create: `tests/Unit/Model/TimesheetTest.php`
- Create: `tests/Unit/Model/TeamTest.php`

**Step 1: Write Timesheet test**

```php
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
        $this->assertSame('2024-01-15', $timesheet->end->format('Y-m-d'));
        $this->assertSame(14400, $timesheet->duration);
        $this->assertSame('Working on feature', $timesheet->description);
        $this->assertSame(100.00, $timesheet->rate);
        $this->assertSame(80.00, $timesheet->internalRate);
        $this->assertFalse($timesheet->exported);
        $this->assertTrue($timesheet->billable);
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
```

**Step 2: Create Timesheet model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Timesheet
{
    public function __construct(
        public int $id,
        public \DateTimeImmutable $begin,
        public ?\DateTimeImmutable $end,
        public float $rate,
        public float $internalRate,
        public ?int $duration = null,
        public ?string $description = null,
        public bool $exported = false,
        public bool $billable = true,
        public ?Project $project = null,
        public ?Activity $activity = null,
        public ?User $user = null,
        /** @var array<string, mixed> */
        public array $metaFields = [],
        /** @var array<string> */
        public array $tags = [],
    ) {}

    public function isRunning(): bool
    {
        return $this->end === null;
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            begin: new \DateTimeImmutable($data['begin']),
            end: isset($data['end']) ? new \DateTimeImmutable($data['end']) : null,
            rate: (float) $data['rate'],
            internalRate: (float) $data['internalRate'],
            duration: $data['duration'] ?? null,
            description: $data['description'] ?? null,
            exported: $data['exported'] ?? false,
            billable: $data['billable'] ?? true,
            project: isset($data['project']) && is_array($data['project']) ? Project::fromArray($data['project']) : null,
            activity: isset($data['activity']) && is_array($data['activity']) ? Activity::fromArray($data['activity']) : null,
            user: isset($data['user']) && is_array($data['user']) ? User::fromArray($data['user']) : null,
            metaFields: $data['metaFields'] ?? [],
            tags: $data['tags'] ?? [],
        );
    }
}
```

**Step 3: Write Team test**

```php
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
        $this->assertSame('#ff0000', $team->color);
        $this->assertCount(2, $team->members);
        $this->assertInstanceOf(User::class, $team->members[0]);
    }
}
```

**Step 4: Create Team model**

```php
<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Team
{
    /**
     * @param array<User> $members
     * @param array<Customer> $customers
     * @param array<Project> $projects
     * @param array<Activity> $activities
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $color = null,
        public array $members = [],
        public array $customers = [],
        public array $projects = [],
        public array $activities = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $members = [];
        if (isset($data['members']) && is_array($data['members'])) {
            foreach ($data['members'] as $member) {
                if (is_array($member)) {
                    $members[] = User::fromArray($member);
                }
            }
        }

        $customers = [];
        if (isset($data['customers']) && is_array($data['customers'])) {
            foreach ($data['customers'] as $customer) {
                if (is_array($customer)) {
                    $customers[] = Customer::fromArray($customer);
                }
            }
        }

        $projects = [];
        if (isset($data['projects']) && is_array($data['projects'])) {
            foreach ($data['projects'] as $project) {
                if (is_array($project)) {
                    $projects[] = Project::fromArray($project);
                }
            }
        }

        $activities = [];
        if (isset($data['activities']) && is_array($data['activities'])) {
            foreach ($data['activities'] as $activity) {
                if (is_array($activity)) {
                    $activities[] = Activity::fromArray($activity);
                }
            }
        }

        return new self(
            id: $data['id'],
            name: $data['name'],
            color: $data['color'] ?? null,
            members: $members,
            customers: $customers,
            projects: $projects,
            activities: $activities,
        );
    }
}
```

**Step 5: Run all tests and PHPStan**

Run: `./vendor/bin/phpunit tests/Unit/Model/ -v && ./vendor/bin/phpstan analyse`
Expected: All PASS, no errors

**Step 6: Commit**

```bash
git add src/Model tests/Unit/Model
git commit -m "feat: add Timesheet and Team models"
```

---

## Task 6: HTTP Layer - AbstractApi

**Files:**
- Create: `src/Http/HttpClientInterface.php`
- Create: `src/Http/GuzzleHttpClient.php`
- Create: `src/Api/AbstractApi.php`
- Create: `tests/Unit/Api/AbstractApiTest.php`

**Step 1: Create HttpClientInterface**

```php
<?php

declare(strict_types=1);

namespace Kimai\Http;

interface HttpClientInterface
{
    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function get(string $endpoint, array $query = []): array;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function post(string $endpoint, array $data = []): array;

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function patch(string $endpoint, array $data = []): array;

    public function delete(string $endpoint): void;

    /**
     * Get pagination info from last response
     * @return array{page: int, perPage: int, totalCount: int, totalPages: int}|null
     */
    public function getPaginationInfo(): ?array;
}
```

**Step 2: Create GuzzleHttpClient**

```php
<?php

declare(strict_types=1);

namespace Kimai\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException as GuzzleServerException;
use Kimai\Exception\AuthenticationException;
use Kimai\Exception\ForbiddenException;
use Kimai\Exception\KimaiException;
use Kimai\Exception\NotFoundException;
use Kimai\Exception\RateLimitException;
use Kimai\Exception\ServerException;
use Kimai\Exception\ValidationException;
use Psr\Http\Message\ResponseInterface;

final class GuzzleHttpClient implements HttpClientInterface
{
    private Client $client;
    /** @var array{page: int, perPage: int, totalCount: int, totalPages: int}|null */
    private ?array $paginationInfo = null;

    public function __construct(
        string $baseUrl,
        string $apiToken,
        string $username,
        ?Client $client = null,
    ) {
        $this->client = $client ?? new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/api/',
            'headers' => [
                'X-AUTH-TOKEN' => $apiToken,
                'X-AUTH-USER' => $username,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'http_errors' => true,
        ]);
    }

    /** @inheritDoc */
    public function get(string $endpoint, array $query = []): array
    {
        $response = $this->request('GET', $endpoint, ['query' => $query]);
        $this->extractPaginationInfo($response);
        return $this->decodeResponse($response);
    }

    /** @inheritDoc */
    public function post(string $endpoint, array $data = []): array
    {
        $response = $this->request('POST', $endpoint, ['json' => $data]);
        return $this->decodeResponse($response);
    }

    /** @inheritDoc */
    public function patch(string $endpoint, array $data = []): array
    {
        $response = $this->request('PATCH', $endpoint, ['json' => $data]);
        return $this->decodeResponse($response);
    }

    public function delete(string $endpoint): void
    {
        $this->request('DELETE', $endpoint);
    }

    /** @inheritDoc */
    public function getPaginationInfo(): ?array
    {
        return $this->paginationInfo;
    }

    /** @param array<string, mixed> $options */
    private function request(string $method, string $endpoint, array $options = []): ResponseInterface
    {
        try {
            return $this->client->request($method, ltrim($endpoint, '/'), $options);
        } catch (ClientException $e) {
            $this->handleClientException($e);
        } catch (GuzzleServerException $e) {
            $response = $e->getResponse();
            $body = (string) $response->getBody();
            throw new ServerException(
                'Server error: ' . $e->getMessage(),
                $response->getStatusCode(),
                $body,
                $e,
            );
        }
    }

    private function handleClientException(ClientException $e): never
    {
        $response = $e->getResponse();
        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();
        $message = $this->extractErrorMessage($body) ?? $e->getMessage();

        throw match ($statusCode) {
            401 => new AuthenticationException($message, $statusCode, $body, $e),
            403 => new ForbiddenException($message, $statusCode, $body, $e),
            404 => new NotFoundException($message, $statusCode, $body, $e),
            429 => new RateLimitException(
                $message,
                $this->extractRetryAfter($response),
                $body,
            ),
            400 => $this->createValidationException($message, $statusCode, $body, $e),
            default => new KimaiException($message, $statusCode, $body, $e),
        };
    }

    private function createValidationException(string $message, int $statusCode, string $body, \Throwable $previous): ValidationException
    {
        $exception = new ValidationException($message, $statusCode, $body, $previous);

        $decoded = json_decode($body, true);
        if (is_array($decoded) && isset($decoded['errors']) && is_array($decoded['errors'])) {
            /** @var array<string, string> $errors */
            $errors = $decoded['errors'];
            $exception->setErrors($errors);
        }

        return $exception;
    }

    private function extractErrorMessage(string $body): ?string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            return $decoded['message'] ?? $decoded['error'] ?? null;
        }
        return null;
    }

    private function extractRetryAfter(ResponseInterface $response): ?int
    {
        $retryAfter = $response->getHeaderLine('Retry-After');
        return $retryAfter !== '' ? (int) $retryAfter : null;
    }

    /** @return array<string, mixed> */
    private function decodeResponse(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();
        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return [];
        }

        return $decoded;
    }

    private function extractPaginationInfo(ResponseInterface $response): void
    {
        $page = $response->getHeaderLine('X-Page');
        if ($page === '') {
            $this->paginationInfo = null;
            return;
        }

        $this->paginationInfo = [
            'page' => (int) $page,
            'perPage' => (int) $response->getHeaderLine('X-Per-Page'),
            'totalCount' => (int) $response->getHeaderLine('X-Total-Count'),
            'totalPages' => (int) $response->getHeaderLine('X-Total-Pages'),
        ];
    }
}
```

**Step 3: Create AbstractApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Kimai\Http\HttpClientInterface;

abstract class AbstractApi
{
    public function __construct(
        protected readonly HttpClientInterface $client,
    ) {}

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function get(string $endpoint, array $params = []): array
    {
        return $this->client->get($endpoint, $this->filterParams($params));
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function post(string $endpoint, array $data = []): array
    {
        return $this->client->post($endpoint, $data);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function patch(string $endpoint, array $data = []): array
    {
        return $this->client->patch($endpoint, $data);
    }

    protected function delete(string $endpoint): void
    {
        $this->client->delete($endpoint);
    }

    /**
     * @return array{page: int, perPage: int, totalCount: int, totalPages: int}|null
     */
    protected function getPaginationInfo(): ?array
    {
        return $this->client->getPaginationInfo();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected function filterParams(array $params): array
    {
        return array_filter($params, fn ($value) => $value !== null);
    }

    protected function formatDateTime(?\DateTimeInterface $dateTime): ?string
    {
        return $dateTime?->format('Y-m-d\TH:i:s');
    }
}
```

**Step 4: Run PHPStan**

Run: `./vendor/bin/phpstan analyse`
Expected: No errors

**Step 5: Commit**

```bash
git add src/Http src/Api
git commit -m "feat: add HTTP client and AbstractApi base class"
```

---

## Task 7: API Classes (Timesheets, Customers, Projects, Activities)

**Files:**
- Create: `src/Api/TimesheetsApi.php`
- Create: `src/Api/CustomersApi.php`
- Create: `src/Api/ProjectsApi.php`
- Create: `src/Api/ActivitiesApi.php`
- Create: `tests/Unit/Api/TimesheetsApiTest.php`

**Step 1: Create TimesheetsApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Timesheet;

final class TimesheetsApi extends AbstractApi
{
    /**
     * @return array<Timesheet>
     */
    public function list(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?\DateTimeInterface $begin = null,
        ?\DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
        ?bool $active = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('timesheets', [
            'user' => $user,
            'customer' => $customer,
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin),
            'end' => $this->formatDateTime($end),
            'exported' => $exported,
            'billable' => $billable,
            'active' => $active,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => Timesheet::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<Timesheet>
     */
    public function iterate(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?\DateTimeInterface $begin = null,
        ?\DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $timesheets = $this->list(
                user: $user,
                customer: $customer,
                project: $project,
                activity: $activity,
                begin: $begin,
                end: $end,
                exported: $exported,
                billable: $billable,
                page: $page,
                size: $size,
            );

            foreach ($timesheets as $timesheet) {
                yield $timesheet;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * @return array<Timesheet>
     */
    public function all(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?\DateTimeInterface $begin = null,
        ?\DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
    ): array {
        return iterator_to_array($this->iterate(
            user: $user,
            customer: $customer,
            project: $project,
            activity: $activity,
            begin: $begin,
            end: $end,
            exported: $exported,
            billable: $billable,
        ));
    }

    public function get(int $id): Timesheet
    {
        $data = $this->client->get("timesheets/{$id}");
        return Timesheet::fromArray($data);
    }

    /**
     * @return array<Timesheet>
     */
    public function active(): array
    {
        $data = $this->client->get('timesheets/active');
        return array_map(
            fn (array $item) => Timesheet::fromArray($item),
            $data,
        );
    }

    public function start(
        int $project,
        int $activity,
        ?\DateTimeInterface $begin = null,
        ?string $description = null,
        /** @var array<string> $tags */
        array $tags = [],
    ): Timesheet {
        $data = $this->post('timesheets', array_filter([
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin ?? new \DateTimeImmutable()),
            'description' => $description,
            'tags' => $tags !== [] ? implode(',', $tags) : null,
        ]));

        return Timesheet::fromArray($data);
    }

    public function stop(int $id): Timesheet
    {
        $data = $this->patch("timesheets/{$id}/stop");
        return Timesheet::fromArray($data);
    }

    public function update(
        int $id,
        ?int $project = null,
        ?int $activity = null,
        ?\DateTimeInterface $begin = null,
        ?\DateTimeInterface $end = null,
        ?string $description = null,
        ?bool $exported = null,
        ?bool $billable = null,
    ): Timesheet {
        $data = $this->patch("timesheets/{$id}", array_filter([
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin),
            'end' => $this->formatDateTime($end),
            'description' => $description,
            'exported' => $exported,
            'billable' => $billable,
        ], fn ($v) => $v !== null));

        return Timesheet::fromArray($data);
    }

    public function delete(int $id): void
    {
        $this->client->delete("timesheets/{$id}");
    }
}
```

**Step 2: Create CustomersApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Customer;

final class CustomersApi extends AbstractApi
{
    /**
     * @return array<Customer>
     */
    public function list(
        ?bool $visible = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('customers', [
            'visible' => $visible,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => Customer::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<Customer>
     */
    public function iterate(?bool $visible = null, ?string $term = null, int $size = 50): Generator
    {
        $page = 1;

        do {
            $customers = $this->list(visible: $visible, term: $term, page: $page, size: $size);

            foreach ($customers as $customer) {
                yield $customer;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    public function get(int $id): Customer
    {
        $data = $this->client->get("customers/{$id}");
        return Customer::fromArray($data);
    }

    public function create(
        string $name,
        ?string $number = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $currency = null,
        ?string $color = null,
    ): Customer {
        $data = $this->post('customers', array_filter([
            'name' => $name,
            'number' => $number,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'currency' => $currency,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Customer::fromArray($data);
    }

    public function update(
        int $id,
        ?string $name = null,
        ?string $number = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $currency = null,
        ?string $color = null,
    ): Customer {
        $data = $this->patch("customers/{$id}", array_filter([
            'name' => $name,
            'number' => $number,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'currency' => $currency,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Customer::fromArray($data);
    }

    public function delete(int $id): void
    {
        $this->client->delete("customers/{$id}");
    }
}
```

**Step 3: Create ProjectsApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Project;

final class ProjectsApi extends AbstractApi
{
    /**
     * @return array<Project>
     */
    public function list(
        ?int $customer = null,
        ?bool $visible = null,
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('projects', [
            'customer' => $customer,
            'visible' => $visible,
            'start' => $this->formatDateTime($start),
            'end' => $this->formatDateTime($end),
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => Project::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<Project>
     */
    public function iterate(
        ?int $customer = null,
        ?bool $visible = null,
        ?string $term = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $projects = $this->list(customer: $customer, visible: $visible, term: $term, page: $page, size: $size);

            foreach ($projects as $project) {
                yield $project;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    public function get(int $id): Project
    {
        $data = $this->client->get("projects/{$id}");
        return Project::fromArray($data);
    }

    public function create(
        string $name,
        int $customer,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
        ?\DateTimeInterface $start = null,
        ?\DateTimeInterface $end = null,
    ): Project {
        $data = $this->post('projects', array_filter([
            'name' => $name,
            'customer' => $customer,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
            'start' => $this->formatDateTime($start),
            'end' => $this->formatDateTime($end),
        ], fn ($v) => $v !== null));

        return Project::fromArray($data);
    }

    public function update(
        int $id,
        ?string $name = null,
        ?int $customer = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
    ): Project {
        $data = $this->patch("projects/{$id}", array_filter([
            'name' => $name,
            'customer' => $customer,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Project::fromArray($data);
    }

    public function delete(int $id): void
    {
        $this->client->delete("projects/{$id}");
    }
}
```

**Step 4: Create ActivitiesApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Activity;

final class ActivitiesApi extends AbstractApi
{
    /**
     * @return array<Activity>
     */
    public function list(
        ?int $project = null,
        ?bool $visible = null,
        ?bool $globals = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('activities', [
            'project' => $project,
            'visible' => $visible,
            'globals' => $globals,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => Activity::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<Activity>
     */
    public function iterate(
        ?int $project = null,
        ?bool $visible = null,
        ?bool $globals = null,
        ?string $term = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $activities = $this->list(
                project: $project,
                visible: $visible,
                globals: $globals,
                term: $term,
                page: $page,
                size: $size,
            );

            foreach ($activities as $activity) {
                yield $activity;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    public function get(int $id): Activity
    {
        $data = $this->client->get("activities/{$id}");
        return Activity::fromArray($data);
    }

    public function create(
        string $name,
        ?int $project = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
    ): Activity {
        $data = $this->post('activities', array_filter([
            'name' => $name,
            'project' => $project,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Activity::fromArray($data);
    }

    public function update(
        int $id,
        ?string $name = null,
        ?int $project = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
    ): Activity {
        $data = $this->patch("activities/{$id}", array_filter([
            'name' => $name,
            'project' => $project,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Activity::fromArray($data);
    }

    public function delete(int $id): void
    {
        $this->client->delete("activities/{$id}");
    }
}
```

**Step 5: Run PHPStan**

Run: `./vendor/bin/phpstan analyse`
Expected: No errors

**Step 6: Commit**

```bash
git add src/Api
git commit -m "feat: add Timesheets, Customers, Projects, Activities API classes"
```

---

## Task 8: Users and Teams API + KimaiClient

**Files:**
- Create: `src/Api/UsersApi.php`
- Create: `src/Api/TeamsApi.php`
- Create: `src/KimaiClient.php`
- Create: `tests/Unit/KimaiClientTest.php`

**Step 1: Create UsersApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\User;

final class UsersApi extends AbstractApi
{
    /**
     * @return array<User>
     */
    public function list(
        ?bool $visible = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('users', [
            'visible' => $visible,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => User::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<User>
     */
    public function iterate(?bool $visible = null, ?string $term = null, int $size = 50): Generator
    {
        $page = 1;

        do {
            $users = $this->list(visible: $visible, term: $term, page: $page, size: $size);

            foreach ($users as $user) {
                yield $user;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    public function get(int $id): User
    {
        $data = $this->client->get("users/{$id}");
        return User::fromArray($data);
    }

    public function me(): User
    {
        $data = $this->client->get('users/me');
        return User::fromArray($data);
    }
}
```

**Step 2: Create TeamsApi**

```php
<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Team;

final class TeamsApi extends AbstractApi
{
    /**
     * @return array<Team>
     */
    public function list(int $page = 1, int $size = 50): array
    {
        $data = $this->get('teams', [
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn (array $item) => Team::fromArray($item),
            $data,
        );
    }

    /**
     * @return Generator<Team>
     */
    public function iterate(int $size = 50): Generator
    {
        $page = 1;

        do {
            $teams = $this->list(page: $page, size: $size);

            foreach ($teams as $team) {
                yield $team;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    public function get(int $id): Team
    {
        $data = $this->client->get("teams/{$id}");
        return Team::fromArray($data);
    }

    public function create(
        string $name,
        ?string $color = null,
        /** @var array<int> $members */
        array $members = [],
    ): Team {
        $data = $this->post('teams', array_filter([
            'name' => $name,
            'color' => $color,
            'members' => $members !== [] ? $members : null,
        ], fn ($v) => $v !== null));

        return Team::fromArray($data);
    }

    public function update(
        int $id,
        ?string $name = null,
        ?string $color = null,
    ): Team {
        $data = $this->patch("teams/{$id}", array_filter([
            'name' => $name,
            'color' => $color,
        ], fn ($v) => $v !== null));

        return Team::fromArray($data);
    }

    public function delete(int $id): void
    {
        $this->client->delete("teams/{$id}");
    }

    public function addMember(int $teamId, int $userId): Team
    {
        $data = $this->post("teams/{$teamId}/members/{$userId}");
        return Team::fromArray($data);
    }

    public function removeMember(int $teamId, int $userId): void
    {
        $this->client->delete("teams/{$teamId}/members/{$userId}");
    }
}
```

**Step 3: Create KimaiClient**

```php
<?php

declare(strict_types=1);

namespace Kimai;

use Kimai\Api\ActivitiesApi;
use Kimai\Api\CustomersApi;
use Kimai\Api\ProjectsApi;
use Kimai\Api\TeamsApi;
use Kimai\Api\TimesheetsApi;
use Kimai\Api\UsersApi;
use Kimai\Http\GuzzleHttpClient;
use Kimai\Http\HttpClientInterface;
use Psr\Cache\CacheItemPoolInterface;

final class KimaiClient
{
    private HttpClientInterface $httpClient;

    private ?TimesheetsApi $timesheets = null;
    private ?CustomersApi $customers = null;
    private ?ProjectsApi $projects = null;
    private ?ActivitiesApi $activities = null;
    private ?UsersApi $users = null;
    private ?TeamsApi $teams = null;

    public function __construct(
        string $baseUrl,
        string $apiToken,
        string $username,
        ?HttpClientInterface $httpClient = null,
        ?CacheItemPoolInterface $cache = null,
        int $cacheTtl = 300,
        int $retryAttempts = 3,
        int $retryDelay = 1000,
        float $retryMultiplier = 2.0,
        int $requestsPerMinute = 60,
    ) {
        $this->httpClient = $httpClient ?? new GuzzleHttpClient(
            baseUrl: $baseUrl,
            apiToken: $apiToken,
            username: $username,
        );
    }

    public function timesheets(): TimesheetsApi
    {
        return $this->timesheets ??= new TimesheetsApi($this->httpClient);
    }

    public function customers(): CustomersApi
    {
        return $this->customers ??= new CustomersApi($this->httpClient);
    }

    public function projects(): ProjectsApi
    {
        return $this->projects ??= new ProjectsApi($this->httpClient);
    }

    public function activities(): ActivitiesApi
    {
        return $this->activities ??= new ActivitiesApi($this->httpClient);
    }

    public function users(): UsersApi
    {
        return $this->users ??= new UsersApi($this->httpClient);
    }

    public function teams(): TeamsApi
    {
        return $this->teams ??= new TeamsApi($this->httpClient);
    }
}
```

**Step 4: Write KimaiClient test**

```php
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

        $client = new KimaiClient(
            baseUrl: 'https://example.com',
            apiToken: 'token',
            username: 'user',
            httpClient: $httpClient,
        );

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

        $client = new KimaiClient(
            baseUrl: 'https://example.com',
            apiToken: 'token',
            username: 'user',
            httpClient: $httpClient,
        );

        $timesheets1 = $client->timesheets();
        $timesheets2 = $client->timesheets();

        $this->assertSame($timesheets1, $timesheets2);
    }
}
```

**Step 5: Run all tests and PHPStan**

Run: `./vendor/bin/phpunit -v && ./vendor/bin/phpstan analyse`
Expected: All PASS, no errors

**Step 6: Commit**

```bash
git add src tests/Unit/KimaiClientTest.php
git commit -m "feat: add Users, Teams API and KimaiClient entry point"
```

---

## Task 9: GitHub Actions CI

**Files:**
- Create: `.github/workflows/ci.yml`

**Step 1: Create CI workflow**

```yaml
name: CI

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php: ['8.2', '8.3', '8.4']

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
          coverage: xdebug

      - name: Install dependencies
        run: composer install --prefer-dist --no-progress

      - name: Run tests
        run: vendor/bin/phpunit --coverage-text

      - name: Run PHPStan
        run: vendor/bin/phpstan analyse --no-progress

      - name: Check code style
        run: vendor/bin/php-cs-fixer fix --dry-run --diff
```

**Step 2: Commit**

```bash
mkdir -p .github/workflows
git add .github/workflows/ci.yml
git commit -m "ci: add GitHub Actions workflow"
```

---

## Task 10: README and Final Polish

**Files:**
- Create: `README.md`

**Step 1: Create README**

```markdown
# Kimai PHP Client

A type-safe PHP client for the [Kimai](https://www.kimai.org/) REST API.

## Requirements

- PHP 8.2+
- Guzzle 7.0+

## Installation

```bash
composer require kimai/api-client
```

## Usage

```php
use Kimai\KimaiClient;

$kimai = new KimaiClient(
    baseUrl: 'https://your-kimai-instance.com',
    apiToken: 'your-api-token',
    username: 'your-username',
);

// List timesheets
$timesheets = $kimai->timesheets()->list();

// Start a new timesheet
$timesheet = $kimai->timesheets()->start(project: 1, activity: 5);

// Stop a running timesheet
$kimai->timesheets()->stop($timesheet->id);

// Iterate over all timesheets (handles pagination)
foreach ($kimai->timesheets()->iterate() as $timesheet) {
    echo $timesheet->description . "\n";
}

// Work with customers, projects, activities
$customers = $kimai->customers()->list();
$projects = $kimai->projects()->list(customer: 1);
$activities = $kimai->activities()->list(project: 1);

// Get current user
$me = $kimai->users()->me();
```

## API Methods

### Timesheets
- `list()` - List timesheets with filters
- `get(id)` - Get single timesheet
- `active()` - Get active/running timesheets
- `start()` - Start new timesheet
- `stop(id)` - Stop running timesheet
- `update(id)` - Update timesheet
- `delete(id)` - Delete timesheet
- `iterate()` - Iterate all (handles pagination)

### Customers
- `list()`, `get(id)`, `create()`, `update(id)`, `delete(id)`, `iterate()`

### Projects
- `list()`, `get(id)`, `create()`, `update(id)`, `delete(id)`, `iterate()`

### Activities
- `list()`, `get(id)`, `create()`, `update(id)`, `delete(id)`, `iterate()`

### Users
- `list()`, `get(id)`, `me()`, `iterate()`

### Teams
- `list()`, `get(id)`, `create()`, `update(id)`, `delete(id)`, `addMember()`, `removeMember()`, `iterate()`

## Error Handling

```php
use Kimai\Exception\NotFoundException;
use Kimai\Exception\AuthenticationException;
use Kimai\Exception\KimaiException;

try {
    $timesheet = $kimai->timesheets()->get(999);
} catch (NotFoundException $e) {
    echo "Timesheet not found";
} catch (AuthenticationException $e) {
    echo "Invalid credentials";
} catch (KimaiException $e) {
    echo "Error: " . $e->getMessage();
    echo "Status: " . $e->getStatusCode();
}
```

## License

MIT
```

**Step 2: Run final checks**

Run: `./vendor/bin/phpunit -v && ./vendor/bin/phpstan analyse && ./vendor/bin/php-cs-fixer fix --dry-run`

**Step 3: Commit**

```bash
git add README.md
git commit -m "docs: add README with usage examples"
```

---

## Summary

| Task | Description | Files |
|------|-------------|-------|
| 1 | Project Setup | composer.json, phpunit.xml, phpstan.neon, .php-cs-fixer.php |
| 2 | Exceptions | 7 exception classes |
| 3 | Base Models | Customer, User |
| 4 | Dependent Models | Project, Activity |
| 5 | Complex Models | Timesheet, Team |
| 6 | HTTP Layer | HttpClientInterface, GuzzleHttpClient, AbstractApi |
| 7 | Core APIs | TimesheetsApi, CustomersApi, ProjectsApi, ActivitiesApi |
| 8 | Additional APIs | UsersApi, TeamsApi, KimaiClient |
| 9 | CI | GitHub Actions workflow |
| 10 | Documentation | README.md |
