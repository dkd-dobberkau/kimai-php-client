<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Activity;

final class ActivitiesApi extends AbstractApi
{
    /**
     * List activities with optional filters.
     *
     * @return array<Activity>
     */
    public function list(
        ?int $project = null,
        ?bool $visible = null,
        ?bool $globals = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('activities', [
            'project' => $project,
            'visible' => $visible,
            'globals' => $globals,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): Activity => Activity::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all activities with automatic pagination.
     *
     * @return Generator<Activity>
     */
    public function iterate(
        ?int $project = null,
        ?bool $visible = null,
        ?bool $globals = null,
        ?string $term = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $activities = $this->list(
                project: $project,
                visible: $visible,
                globals: $globals,
                term: $term,
                page: $page,
                size: $size,
            );

            foreach ($activities as $activity) {
                yield $activity;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get all activities (fetches all pages).
     *
     * @return array<Activity>
     */
    public function all(
        ?int $project = null,
        ?bool $visible = null,
        ?bool $globals = null,
        ?string $term = null,
    ): array {
        return iterator_to_array($this->iterate(
            project: $project,
            visible: $visible,
            globals: $globals,
            term: $term,
        ));
    }

    /**
     * Get a single activity by ID.
     */
    public function getById(int $id): Activity
    {
        $data = $this->client->get("activities/{$id}");
        return Activity::fromArray($data);
    }

    /**
     * Create a new activity.
     */
    public function create(
        string $name,
        ?int $project = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
    ): Activity {
        $data = $this->post('activities', $this->filterParams([
            'name' => $name,
            'project' => $project,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
        ]));

        return Activity::fromArray($data);
    }

    /**
     * Update an existing activity.
     */
    public function update(
        int $id,
        ?string $name = null,
        ?int $project = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
    ): Activity {
        $data = $this->patch("activities/{$id}", $this->filterParams([
            'name' => $name,
            'project' => $project,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
        ]));

        return Activity::fromArray($data);
    }

    /**
     * Delete an activity.
     */
    public function deleteById(int $id): void
    {
        $this->client->delete("activities/{$id}");
    }
}
