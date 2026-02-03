<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Customer
{
    /**
     * @param array<string, mixed> $metaFields
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $number = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public string $currency = 'EUR',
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
