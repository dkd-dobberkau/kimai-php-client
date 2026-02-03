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

    /** @phpstan-ignore property.onlyWritten (reserved for future caching implementation) */
    private ?CacheItemPoolInterface $cache;

    /** @phpstan-ignore property.onlyWritten (reserved for future caching implementation) */
    private int $cacheTtl;

    /** @phpstan-ignore property.onlyWritten (reserved for future retry implementation) */
    private int $retryAttempts;

    /** @phpstan-ignore property.onlyWritten (reserved for future retry implementation) */
    private int $retryDelay;

    /** @phpstan-ignore property.onlyWritten (reserved for future retry implementation) */
    private float $retryMultiplier;

    /** @phpstan-ignore property.onlyWritten (reserved for future rate limiting implementation) */
    private int $requestsPerMinute;

    private ?TimesheetsApi $timesheets = null;
    private ?CustomersApi $customers = null;
    private ?ProjectsApi $projects = null;
    private ?ActivitiesApi $activities = null;
    private ?UsersApi $users = null;
    private ?TeamsApi $teams = null;

    public function __construct(
        string $baseUrl,
        string $apiToken,
        ?string $username = null,
        ?HttpClientInterface $httpClient = null,
        ?CacheItemPoolInterface $cache = null,
        int $cacheTtl = 300,
        int $retryAttempts = 3,
        int $retryDelay = 1000,
        float $retryMultiplier = 2.0,
        int $requestsPerMinute = 60,
    ) {
        $this->httpClient = $httpClient ?? new GuzzleHttpClient($baseUrl, $apiToken, $username);
        $this->cache = $cache;
        $this->cacheTtl = $cacheTtl;
        $this->retryAttempts = $retryAttempts;
        $this->retryDelay = $retryDelay;
        $this->retryMultiplier = $retryMultiplier;
        $this->requestsPerMinute = $requestsPerMinute;
    }

    /**
     * Access the Timesheets API.
     */
    public function timesheets(): TimesheetsApi
    {
        return $this->timesheets ??= new TimesheetsApi($this->httpClient);
    }

    /**
     * Access the Customers API.
     */
    public function customers(): CustomersApi
    {
        return $this->customers ??= new CustomersApi($this->httpClient);
    }

    /**
     * Access the Projects API.
     */
    public function projects(): ProjectsApi
    {
        return $this->projects ??= new ProjectsApi($this->httpClient);
    }

    /**
     * Access the Activities API.
     */
    public function activities(): ActivitiesApi
    {
        return $this->activities ??= new ActivitiesApi($this->httpClient);
    }

    /**
     * Access the Users API.
     */
    public function users(): UsersApi
    {
        return $this->users ??= new UsersApi($this->httpClient);
    }

    /**
     * Access the Teams API.
     */
    public function teams(): TeamsApi
    {
        return $this->teams ??= new TeamsApi($this->httpClient);
    }
}
