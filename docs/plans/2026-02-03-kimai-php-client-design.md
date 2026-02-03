# Kimai PHP REST Client - Design

## Overview

Vollständiger PHP-Client für die Kimai REST API mit modernem, typsicherem Design.

## Anforderungen

- **PHP Version:** 8.2+
- **HTTP Client:** PSR-18 kompatibel (Guzzle als Default)
- **API Struktur:** Methoden-Gruppen (`$kimai->timesheets()->list()`)
- **Responses:** Typisierte DTOs/Models
- **Features:** Pagination, Caching, Rate Limiting, Retry
- **Quality:** PHPUnit, PHPStan Level 8, PHP-CS-Fixer, GitHub Actions CI

## Projektstruktur

```
kimai-php-client/
├── src/
│   ├── KimaiClient.php              # Haupt-Entry-Point
│   ├── Api/                         # API-Gruppen
│   │   ├── AbstractApi.php
│   │   ├── TimesheetsApi.php
│   │   ├── ProjectsApi.php
│   │   ├── CustomersApi.php
│   │   ├── ActivitiesApi.php
│   │   ├── UsersApi.php
│   │   └── TeamsApi.php
│   ├── Model/                       # DTOs
│   │   ├── Timesheet.php
│   │   ├── Project.php
│   │   ├── Customer.php
│   │   ├── Activity.php
│   │   ├── User.php
│   │   └── Team.php
│   ├── Http/                        # HTTP Layer
│   │   ├── HttpClientFactory.php
│   │   ├── Middleware/
│   │   │   ├── RetryMiddleware.php
│   │   │   └── RateLimitMiddleware.php
│   │   └── Paginator.php
│   └── Exception/                   # Exceptions
│       ├── KimaiException.php
│       ├── AuthenticationException.php
│       ├── NotFoundException.php
│       └── RateLimitException.php
├── tests/
│   ├── Unit/
│   │   ├── Model/
│   │   └── Api/
│   └── Integration/
├── .github/workflows/ci.yml
├── composer.json
├── phpunit.xml
├── phpstan.neon
└── .php-cs-fixer.php
```

## Dependencies

```json
{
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
    }
}
```

## API-Nutzung

### Initialisierung

```php
use Kimai\KimaiClient;

$kimai = new KimaiClient(
    baseUrl: 'https://demo.kimai.org',
    apiToken: 'your-api-token',
    username: 'admin@example.com',
);

// Mit eigenem PSR-18 Client:
$kimai = new KimaiClient(
    baseUrl: 'https://demo.kimai.org',
    apiToken: 'your-api-token',
    username: 'admin@example.com',
    httpClient: $customPsr18Client,
);
```

### Typische Nutzung

```php
// Timesheets
$timesheets = $kimai->timesheets()->list();
$active = $kimai->timesheets()->active();
$timesheet = $kimai->timesheets()->get(123);
$kimai->timesheets()->start(project: 1, activity: 5);
$kimai->timesheets()->stop(123);

// Projekte & Kunden
$projects = $kimai->projects()->list(customer: 1);
$project = $kimai->projects()->create(name: 'Neues Projekt', customer: 1);

// Pagination - automatisch alle Seiten durchlaufen
foreach ($kimai->timesheets()->iterate() as $timesheet) {
    echo $timesheet->getDescription();
}

// Mit Filtern
$timesheets = $kimai->timesheets()->list(
    begin: new DateTime('2024-01-01'),
    end: new DateTime('2024-12-31'),
    project: 5,
);
```

## DTOs/Models

Alle Models nutzen `readonly class` für Immutability:

```php
namespace Kimai\Model;

readonly class Timesheet
{
    public function __construct(
        public int $id,
        public \DateTimeImmutable $begin,
        public ?\DateTimeImmutable $end,
        public ?int $duration,
        public ?string $description,
        public float $rate,
        public float $internalRate,
        public bool $exported,
        public bool $billable,
        public ?Project $project,
        public ?Activity $activity,
        public ?User $user,
        public array $metaFields = [],
    ) {}

    public function isRunning(): bool
    {
        return $this->end === null;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            begin: new \DateTimeImmutable($data['begin']),
            end: isset($data['end']) ? new \DateTimeImmutable($data['end']) : null,
            duration: $data['duration'] ?? null,
            description: $data['description'] ?? null,
            rate: (float) $data['rate'],
            internalRate: (float) $data['internalRate'],
            exported: $data['exported'] ?? false,
            billable: $data['billable'] ?? true,
            project: isset($data['project']) ? Project::fromArray($data['project']) : null,
            activity: isset($data['activity']) ? Activity::fromArray($data['activity']) : null,
            user: isset($data['user']) ? User::fromArray($data['user']) : null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
```

## HTTP-Layer

### Retry-Middleware

```php
$kimai = new KimaiClient(
    // ...
    retryAttempts: 3,           // Max 3 Versuche
    retryDelay: 1000,           // 1 Sekunde Basis-Delay
    retryMultiplier: 2.0,       // Exponential backoff
);
```

### Rate Limiting

```php
$kimai = new KimaiClient(
    // ...
    requestsPerMinute: 60,      // Max 60 Requests/Minute
);
```

### Caching (PSR-6)

```php
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

$cache = new FilesystemAdapter();
$kimai = new KimaiClient(
    // ...
    cache: $cache,
    cacheTtl: 300,              // 5 Minuten Default-TTL
);
```

### Pagination

```php
// Manuell
$page1 = $kimai->timesheets()->list(page: 1, size: 50);
$page2 = $kimai->timesheets()->list(page: 2, size: 50);

// Automatisch - liefert Generator
foreach ($kimai->timesheets()->iterate(size: 100) as $timesheet) {
    // Lädt automatisch nächste Seite wenn nötig
}

// Oder als Collection
$all = $kimai->timesheets()->all();
```

## Exception Handling

### Hierarchie

```
KimaiException                      # Basis für alle Exceptions
├── AuthenticationException         # 401 - Ungültiger Token/User
├── ForbiddenException             # 403 - Keine Berechtigung
├── NotFoundException              # 404 - Resource nicht gefunden
├── ValidationException            # 400 - Ungültige Daten
├── RateLimitException             # 429 - Rate Limit erreicht
└── ServerException                # 5xx - Server-Fehler
```

### Nutzung

```php
use Kimai\Exception\NotFoundException;
use Kimai\Exception\ValidationException;
use Kimai\Exception\KimaiException;

try {
    $timesheet = $kimai->timesheets()->get(999999);
} catch (NotFoundException $e) {
    echo "Nicht gefunden: " . $e->getMessage();
} catch (ValidationException $e) {
    echo "Validierungsfehler: " . $e->getMessage();
    print_r($e->getErrors());
} catch (KimaiException $e) {
    echo "Fehler: " . $e->getMessage();
    echo "HTTP Status: " . $e->getStatusCode();
}
```

## Testing & CI

### Test-Struktur

- `tests/Unit/Model/` - Unit Tests für DTOs
- `tests/Unit/Api/` - Mock HTTP Response Tests
- `tests/Integration/` - Tests gegen echte API (optional)

### PHPStan

```neon
parameters:
    level: 8
    paths: [src]
```

### GitHub Actions

- PHP 8.2, 8.3, 8.4
- PHPUnit Tests
- PHPStan Analyse
- PHP-CS-Fixer (dry-run)
- Code Coverage Report

## Kimai API Referenz

- **Basis-URL:** `/api`
- **Auth Headers:** `X-AUTH-TOKEN`, `X-AUTH-USER`
- **Datum-Format:** ISO 8601 / RFC 3339 (`Y-m-d\TH:i:s`)
- **Pagination Headers:** `X-Page`, `X-Total-Count`, `X-Total-Pages`, `X-Per-Page`
- **Dokumentation:** `/api/doc` (erfordert Authentifizierung)
