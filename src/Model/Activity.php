<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Activity
{
    /**
     * @param array<string, mixed> $metaFields
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?Project $project = null,
        public ?int $projectId = null,
        public ?string $comment = null,
        public bool $visible = true,
        public bool $billable = true,
        public ?string $color = null,
        public array $metaFields = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $project = null;
        $projectId = null;

        if (isset($data['project'])) {
            if (\is_array($data['project'])) {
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
