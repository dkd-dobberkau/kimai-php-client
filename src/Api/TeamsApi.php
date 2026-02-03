<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Team;

final class TeamsApi extends AbstractApi
{
    /**
     * List teams with pagination.
     *
     * @return array<Team>
     */
    public function list(int $page = 1, int $size = 50): array
    {
        $data = $this->get('teams', [
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): Team => Team::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all teams with automatic pagination.
     *
     * @return Generator<Team>
     */
    public function iterate(int $size = 50): Generator
    {
        $page = 1;

        do {
            $teams = $this->list(page: $page, size: $size);

            foreach ($teams as $team) {
                yield $team;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get a single team by ID.
     */
    public function getById(int $id): Team
    {
        $data = $this->client->get("teams/{$id}");

        return Team::fromArray($data);
    }

    /**
     * Create a new team.
     *
     * @param array<int> $members User IDs to add as members
     */
    public function create(string $name, ?string $color = null, array $members = []): Team
    {
        $data = $this->post('teams', array_filter([
            'name' => $name,
            'color' => $color,
            'members' => $members !== [] ? $members : null,
        ], fn($v): bool => $v !== null));

        return Team::fromArray($data);
    }

    /**
     * Update a team.
     */
    public function update(int $id, ?string $name = null, ?string $color = null): Team
    {
        $data = $this->patch("teams/{$id}", array_filter([
            'name' => $name,
            'color' => $color,
        ], fn($v): bool => $v !== null));

        return Team::fromArray($data);
    }

    /**
     * Delete a team.
     */
    public function deleteById(int $id): void
    {
        $this->client->delete("teams/{$id}");
    }

    /**
     * Add a member to a team.
     */
    public function addMember(int $teamId, int $userId): Team
    {
        $data = $this->post("teams/{$teamId}/members/{$userId}");

        return Team::fromArray($data);
    }

    /**
     * Remove a member from a team.
     */
    public function removeMember(int $teamId, int $userId): void
    {
        $this->client->delete("teams/{$teamId}/members/{$userId}");
    }
}
