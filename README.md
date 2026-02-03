# Kimai PHP Client

A type-safe PHP client for the [Kimai](https://www.kimai.org/) time-tracking REST API.

> **Disclaimer:** This is an unofficial client library. "Kimai" is a trademark of [Kevin Papst](https://www.kevinpapst.de/). This project is not affiliated with, endorsed by, or sponsored by the Kimai project or its maintainers.

## Requirements

- PHP 8.2+
- Guzzle 7.0+
- Kimai 2.x instance with API access

## Installation

```bash
composer require dkd-dobberkau/kimai-php-client
```

## Usage

```php
use Kimai\KimaiClient;

$kimai = new KimaiClient(
    baseUrl: 'https://your-kimai-instance.com',
    apiToken: 'your-api-token',  // Bearer token from Kimai API Access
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
- `getById(id)` - Get single timesheet
- `active()` - Get active/running timesheets
- `start()` - Start new timesheet
- `stop(id)` - Stop running timesheet
- `update(id)` - Update timesheet
- `deleteById(id)` - Delete timesheet
- `iterate()` - Iterate all (handles pagination)

### Customers
- `list()`, `getById(id)`, `create()`, `update(id)`, `deleteById(id)`, `iterate()`

### Projects
- `list()`, `getById(id)`, `create()`, `update(id)`, `deleteById(id)`, `iterate()`

### Activities
- `list()`, `getById(id)`, `create()`, `update(id)`, `deleteById(id)`, `iterate()`

### Users
- `list()`, `getById(id)`, `me()`, `iterate()`

### Teams
- `list()`, `getById(id)`, `create()`, `update(id)`, `deleteById(id)`, `addMember()`, `removeMember()`, `iterate()`

## Error Handling

```php
use Kimai\Exception\NotFoundException;
use Kimai\Exception\AuthenticationException;
use Kimai\Exception\KimaiException;

try {
    $timesheet = $kimai->timesheets()->getById(999);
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
