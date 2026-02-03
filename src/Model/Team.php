<?php

declare(strict_types=1);

namespace Kimai\Model;

readonly class Team
{
    /**
     * @param array<User> $members
     * @param array<Customer> $customers
     * @param array<Project> $projects
     * @param array<Activity> $activities
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $color = null,
        public array $members = [],
        public array $customers = [],
        public array $projects = [],
        public array $activities = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $members = [];
        if (isset($data['members']) && \is_array($data['members'])) {
            foreach ($data['members'] as $member) {
                if (\is_array($member)) {
                    $members[] = User::fromArray($member);
                }
            }
        }

        $customers = [];
        if (isset($data['customers']) && \is_array($data['customers'])) {
            foreach ($data['customers'] as $customer) {
                if (\is_array($customer)) {
                    $customers[] = Customer::fromArray($customer);
                }
            }
        }

        $projects = [];
        if (isset($data['projects']) && \is_array($data['projects'])) {
            foreach ($data['projects'] as $project) {
                if (\is_array($project)) {
                    $projects[] = Project::fromArray($project);
                }
            }
        }

        $activities = [];
        if (isset($data['activities']) && \is_array($data['activities'])) {
            foreach ($data['activities'] as $activity) {
                if (\is_array($activity)) {
                    $activities[] = Activity::fromArray($activity);
                }
            }
        }

        return new self(
            id: $data['id'],
            name: $data['name'],
            color: $data['color'] ?? null,
            members: $members,
            customers: $customers,
            projects: $projects,
            activities: $activities,
        );
    }
}
