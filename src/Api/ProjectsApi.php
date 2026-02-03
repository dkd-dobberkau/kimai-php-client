<?php

declare(strict_types=1);

namespace Kimai\Api;

use DateTimeInterface;
use Generator;
use Kimai\Model\Project;

final class ProjectsApi extends AbstractApi
{
    /**
     * List projects with optional filters.
     *
     * @return array<Project>
     */
    public function list(
        ?int $customer = null,
        ?bool $visible = null,
        ?DateTimeInterface $start = null,
        ?DateTimeInterface $end = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('projects', [
            'customer' => $customer,
            'visible' => $visible,
            'start' => $this->formatDateTime($start),
            'end' => $this->formatDateTime($end),
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): Project => Project::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all projects with automatic pagination.
     *
     * @return Generator<Project>
     */
    public function iterate(
        ?int $customer = null,
        ?bool $visible = null,
        ?string $term = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $projects = $this->list(
                customer: $customer,
                visible: $visible,
                term: $term,
                page: $page,
                size: $size,
            );

            foreach ($projects as $project) {
                yield $project;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get all projects (fetches all pages).
     *
     * @return array<Project>
     */
    public function all(
        ?int $customer = null,
        ?bool $visible = null,
        ?string $term = null,
    ): array {
        return iterator_to_array($this->iterate(
            customer: $customer,
            visible: $visible,
            term: $term,
        ));
    }

    /**
     * Get a single project by ID.
     */
    public function getById(int $id): Project
    {
        $data = $this->client->get("projects/{$id}");
        return Project::fromArray($data);
    }

    /**
     * Create a new project.
     */
    public function create(
        string $name,
        int $customer,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
        ?DateTimeInterface $start = null,
        ?DateTimeInterface $end = null,
    ): Project {
        $data = $this->post('projects', $this->filterParams([
            'name' => $name,
            'customer' => $customer,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
            'start' => $this->formatDateTime($start),
            'end' => $this->formatDateTime($end),
        ]));

        return Project::fromArray($data);
    }

    /**
     * Update an existing project.
     */
    public function update(
        int $id,
        ?string $name = null,
        ?int $customer = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $color = null,
        ?DateTimeInterface $start = null,
        ?DateTimeInterface $end = null,
    ): Project {
        $data = $this->patch("projects/{$id}", $this->filterParams([
            'name' => $name,
            'customer' => $customer,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'color' => $color,
            'start' => $this->formatDateTime($start),
            'end' => $this->formatDateTime($end),
        ]));

        return Project::fromArray($data);
    }

    /**
     * Delete a project.
     */
    public function deleteById(int $id): void
    {
        $this->client->delete("projects/{$id}");
    }
}
