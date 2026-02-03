<?php

declare(strict_types=1);

namespace Kimai\Api;

use Generator;
use Kimai\Model\Customer;

final class CustomersApi extends AbstractApi
{
    /**
     * List customers with optional filters.
     *
     * @return array<Customer>
     */
    public function list(
        ?bool $visible = null,
        ?string $term = null,
        int $page = 1,
        int $size = 50,
    ): array {
        $data = $this->get('customers', [
            'visible' => $visible,
            'term' => $term,
            'page' => $page,
            'size' => $size,
        ]);

        return array_map(
            fn(array $item): Customer => Customer::fromArray($item),
            $data,
        );
    }

    /**
     * Iterate over all customers with automatic pagination.
     *
     * @return Generator<Customer>
     */
    public function iterate(
        ?bool $visible = null,
        ?string $term = null,
        int $size = 50,
    ): Generator {
        $page = 1;

        do {
            $customers = $this->list(
                visible: $visible,
                term: $term,
                page: $page,
                size: $size,
            );

            foreach ($customers as $customer) {
                yield $customer;
            }

            $pagination = $this->getPaginationInfo();
            $page++;
        } while ($pagination !== null && $page <= $pagination['totalPages']);
    }

    /**
     * Get all customers (fetches all pages).
     *
     * @return array<Customer>
     */
    public function all(
        ?bool $visible = null,
        ?string $term = null,
    ): array {
        return iterator_to_array($this->iterate(
            visible: $visible,
            term: $term,
        ));
    }

    /**
     * Get a single customer by ID.
     */
    public function getById(int $id): Customer
    {
        $data = $this->client->get("customers/{$id}");
        return Customer::fromArray($data);
    }

    /**
     * Create a new customer.
     */
    public function create(
        string $name,
        ?string $number = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $currency = null,
        ?string $color = null,
    ): Customer {
        $data = $this->post('customers', $this->filterParams([
            'name' => $name,
            'number' => $number,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'currency' => $currency,
            'color' => $color,
        ]));

        return Customer::fromArray($data);
    }

    /**
     * Update an existing customer.
     */
    public function update(
        int $id,
        ?string $name = null,
        ?string $number = null,
        ?string $comment = null,
        ?bool $visible = null,
        ?bool $billable = null,
        ?string $currency = null,
        ?string $color = null,
    ): Customer {
        $data = $this->patch("customers/{$id}", $this->filterParams([
            'name' => $name,
            'number' => $number,
            'comment' => $comment,
            'visible' => $visible,
            'billable' => $billable,
            'currency' => $currency,
            'color' => $color,
        ]));

        return Customer::fromArray($data);
    }

    /**
     * Delete a customer.
     */
    public function deleteById(int $id): void
    {
        $this->client->delete("customers/{$id}");
    }
}
