<?php

declare(strict_types=1);

namespace Kimai\Model;

use DateTimeImmutable;

readonly class Timesheet
{
    /**
     * @param array<string, mixed> $metaFields
     * @param array<string> $tags
     */
    public function __construct(
        public int $id,
        public DateTimeImmutable $begin,
        public ?DateTimeImmutable $end,
        public float $rate,
        public float $internalRate,
        public ?int $duration = null,
        public ?string $description = null,
        public bool $exported = false,
        public bool $billable = true,
        public ?Project $project = null,
        public ?Activity $activity = null,
        public ?User $user = null,
        public array $metaFields = [],
        public array $tags = [],
    ) {}

    public function isRunning(): bool
    {
        return $this->end === null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            begin: new DateTimeImmutable($data['begin']),
            end: isset($data['end']) ? new DateTimeImmutable($data['end']) : null,
            rate: (float) $data['rate'],
            internalRate: (float) $data['internalRate'],
            duration: $data['duration'] ?? null,
            description: $data['description'] ?? null,
            exported: $data['exported'] ?? false,
            billable: $data['billable'] ?? true,
            project: isset($data['project']) && \is_array($data['project']) ? Project::fromArray($data['project']) : null,
            activity: isset($data['activity']) && \is_array($data['activity']) ? Activity::fromArray($data['activity']) : null,
            user: isset($data['user']) && \is_array($data['user']) ? User::fromArray($data['user']) : null,
            metaFields: $data['metaFields'] ?? [],
            tags: $data['tags'] ?? [],
        );
    }
}
