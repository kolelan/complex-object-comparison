<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

interface RepositoryInterface
{
    /**
     * Find entity by ID
     */
    public function findById(string|int $id): ?object;

    /**
     * Find all entities
     */
    public function findAll(): array;

    /**
     * Find entities by criteria
     */
    public function findBy(array $criteria): array;

    /**
     * Find one entity by criteria
     */
    public function findOneBy(array $criteria): ?object;

    /**
     * Save entity
     */
    public function save(object $entity): bool;

    /**
     * Update entity
     */
    public function update(object $entity): bool;

    /**
     * Delete entity
     */
    public function delete(string|int $id): bool;

    /**
     * Count entities
     */
    public function count(array $criteria = []): int;

    /**
     * Check if entity exists
     */
    public function exists(string|int $id): bool;
}
