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
     * @return array{page: int, perPage: int, totalCount: int, totalPages: int}|null
     */
    public function getPaginationInfo(): ?array;
}
