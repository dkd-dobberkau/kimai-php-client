<?php

declare(strict_types=1);

namespace Kimai\Api;

use DateTimeImmutable;
use DateTimeInterface;
use Generator;
use Kimai\Model\Timesheet;

final class TimesheetsApi extends AbstractApi
{
    /**
     * List timesheets with optional filters.
     *
     * @return array<Timesheet>
     */
    public function list(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?DateTimeInterface $begin = null,
        ?DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
        ?bool $active = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('timesheets', [
            'user' => $user,
            'customer' => $customer,
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin),
            'end' => $this->formatDateTime($end),
            'exported' => $exported,
            'billable' => $billable,
            'active' => $active,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): Timesheet => Timesheet::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all timesheets with automatic pagination.
     *
     * @return Generator<Timesheet>
     */
    public function iterate(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?DateTimeInterface $begin = null,
        ?DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $timesheets = $this->list(
                user: $user,
                customer: $customer,
                project: $project,
                activity: $activity,
                begin: $begin,
                end: $end,
                exported: $exported,
                billable: $billable,
                page: $page,
                size: $size,
            );

            foreach ($timesheets as $timesheet) {
                yield $timesheet;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get all timesheets (fetches all pages).
     *
     * @return array<Timesheet>
     */
    public function all(
        ?int $user = null,
        ?int $customer = null,
        ?int $project = null,
        ?int $activity = null,
        ?DateTimeInterface $begin = null,
        ?DateTimeInterface $end = null,
        ?bool $exported = null,
        ?bool $billable = null,
    ): array {
        return iterator_to_array($this->iterate(
            user: $user,
            customer: $customer,
            project: $project,
            activity: $activity,
            begin: $begin,
            end: $end,
            exported: $exported,
            billable: $billable,
        ));
    }

    /**
     * Get a single timesheet by ID.
     */
    public function getById(int $id): Timesheet
    {
        $data = $this->client->get("timesheets/{$id}");
        return Timesheet::fromArray($data);
    }

    /**
     * Get all currently active/running timesheets.
     *
     * @return array<Timesheet>
     */
    public function active(): array
    {
        $data = $this->client->get('timesheets/active');
        return array_map(
            fn(array $item): Timesheet => Timesheet::fromArray($item),
            $data,
        );
    }

    /**
     * Start a new timesheet entry.
     *
     * @param array<string> $tags
     */
    public function start(
        int $project,
        int $activity,
        ?DateTimeInterface $begin = null,
        ?string $description = null,
        array $tags = [],
    ): Timesheet {
        $data = $this->post('timesheets', $this->filterParams([
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin ?? new DateTimeImmutable()),
            'description' => $description,
            'tags' => $tags !== [] ? implode(',', $tags) : null,
        ]));

        return Timesheet::fromArray($data);
    }

    /**
     * Stop a running timesheet.
     */
    public function stop(int $id): Timesheet
    {
        $data = $this->patch("timesheets/{$id}/stop");
        return Timesheet::fromArray($data);
    }

    /**
     * Update a timesheet entry.
     */
    public function update(
        int $id,
        ?int $project = null,
        ?int $activity = null,
        ?DateTimeInterface $begin = null,
        ?DateTimeInterface $end = null,
        ?string $description = null,
        ?bool $exported = null,
        ?bool $billable = null,
    ): Timesheet {
        $data = $this->patch("timesheets/{$id}", $this->filterParams([
            'project' => $project,
            'activity' => $activity,
            'begin' => $this->formatDateTime($begin),
            'end' => $this->formatDateTime($end),
            'description' => $description,
            'exported' => $exported,
            'billable' => $billable,
        ]));

        return Timesheet::fromArray($data);
    }

    /**
     * Delete a timesheet entry.
     */
    public function deleteById(int $id): void
    {
        $this->client->delete("timesheets/{$id}");
    }
}
