<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\User;

final class UsersApi extends AbstractApi
{
    /**
     * List users with optional filters.
     *
     * @return array<User>
     */
    public function list(?bool $visible = null, ?string $term = null, int $page = 1, int $size = 50): array
    {
        $data = $this->get('users', [
            'visible' => $visible,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): User => User::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all users with automatic pagination.
     *
     * @return Generator<User>
     */
    public function iterate(?bool $visible = null, ?string $term = null, int $size = 50): Generator
    {
        $page = 1;

        do {
            $users = $this->list(
                visible: $visible,
                term: $term,
                page: $page,
                size: $size,
            );

            foreach ($users as $user) {
                yield $user;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get a single user by ID.
     */
    public function getById(int $id): User
    {
        $data = $this->client->get("users/{$id}");

        return User::fromArray($data);
    }

    /**
     * Get the currently authenticated user.
     */
    public function me(): User
    {
        $data = $this->client->get('users/me');

        return User::fromArray($data);
    }
}
