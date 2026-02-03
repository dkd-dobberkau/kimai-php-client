<?php

declare(strict_types=1);

namespace Kimai\Api;

use DateTimeInterface;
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
        return array_filter($params, fn($value) => $value !== null);
    }

    protected function formatDateTime(?DateTimeInterface $dateTime): ?string
    {
        return $dateTime?->format('Y-m-d\TH:i:s');
    }
}
