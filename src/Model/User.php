<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class User
{
    /**
     * @param array<string, mixed> $metaFields
     */
    public function __construct(
        public int $id,
        public string $username,
        public ?string $alias = null,
        public ?string $email = null,
        public bool $enabled = true,
        public ?string $language = null,
        public ?string $timezone = null,
        public ?string $color = null,
        public array $metaFields = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     */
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
