<?php

declare(strict_types=1);

namespace Kimai\Model;

use DateTimeImmutable;

readonly class Project
{
    /**
     * @param array<string, mixed> $metaFields
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?Customer $customer = null,
        public ?int $customerId = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public ?string $color = null,
        public ?DateTimeImmutable $start = null,
        public ?DateTimeImmutable $end = null,
        public array $metaFields = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $customer = null;
        $customerId = null;

        if (isset($data['customer'])) {
            if (\is_array($data['customer'])) {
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
            start: isset($data['start']) ? new DateTimeImmutable($data['start']) : null,
            end: isset($data['end']) ? new DateTimeImmutable($data['end']) : null,
            metaFields: $data['metaFields'] ?? [],
        );
    }
}
