<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Holding;

interface HoldingRepositoryInterface extends RepositoryInterface
{
    /**
     * Find holding by ID with all related data
     */
    public function findByIdWithRelations(string $id): ?Holding;

    /**
     * Find all holdings with their business lines
     */
    public function findAllWithBusinessLines(): array;

    /**
     * Find holdings by date range
     */
    public function findByDateRange(\DateTime $from, \DateTime $to): array;

    /**
     * Find holdings by revenue range
     */
    public function findByRevenueRange(float $minRevenue, float $maxRevenue): array;

    /**
     * Find active holdings
     */
    public function findActive(): array;

    /**
     * Get holding statistics
     */
    public function getStatistics(): array;

    /**
     * Update holding indicators
     */
    public function updateIndicators(string $id, float $revenue, float $profit, int $employeesCount, \DateTime $reportDate): bool;
}
