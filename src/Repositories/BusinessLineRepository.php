<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\EconomicIndicators;
use DateTime;

class BusinessLineRepository extends BaseRepository
{
    private CompanyRepository $companyRepository;

    public function __construct(Connection $connection, CompanyRepository $companyRepository)
    {
        parent::__construct($connection);
        $this->tableName = 'business_lines';
        $this->entityClass = BusinessLine::class;
        $this->companyRepository = $companyRepository;
    }

    public function findByHoldingId(string $holdingId): array
    {
        return $this->findBy(['holding_id' => $holdingId]);
    }

    public function findByIdWithCompanies(int $id): ?BusinessLine
    {
        $businessLine = $this->findById($id);
        if (!$businessLine) {
            return null;
        }

        // Load companies
        $companies = $this->companyRepository->findBy(['business_line_id' => $id]);
        foreach ($companies as $company) {
            $businessLine->addCompany($company);
        }

        return $businessLine;
    }

    protected function mapRowToEntity(array $row): BusinessLine
    {
        $indicators = new EconomicIndicators(
            (float) $row['revenue'],
            (float) $row['profit'],
            (float) $row['employees_count'],
            new DateTime($row['report_date'])
        );

        return new BusinessLine(
            $row['name'],
            $indicators
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof BusinessLine) {
            throw new \InvalidArgumentException('Entity must be an instance of BusinessLine');
        }

        return [
            'id' => null, // Will be set by database
            'holding_id' => null, // Should be set by parent
            'name' => $entity->getName(),
            'revenue' => $entity->getIndicators()->getRevenue(),
            'profit' => $entity->getIndicators()->getProfit(),
            'employees_count' => $entity->getIndicators()->getEmployeesCount(),
            'report_date' => $entity->getIndicators()->getReportDate()->format('Y-m-d'),
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): int
    {
        if (!$entity instanceof BusinessLine) {
            throw new \InvalidArgumentException('Entity must be an instance of BusinessLine');
        }

        // BusinessLine doesn't have a direct ID in the model, so we need to find it
        $existing = $this->findOneBy(['name' => $entity->getName()]);
        return $existing ? $this->getEntityId($existing) : 0;
    }
}
