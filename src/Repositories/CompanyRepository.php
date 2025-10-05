<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\EconomicIndicators;
use DateTime;

class CompanyRepository extends BaseRepository
{
    private DepartmentRepository $departmentRepository;

    public function __construct(Connection $connection, DepartmentRepository $departmentRepository)
    {
        parent::__construct($connection);
        $this->tableName = 'companies';
        $this->entityClass = Company::class;
        $this->departmentRepository = $departmentRepository;
    }

    public function findByBusinessLineId(int $businessLineId): array
    {
        return $this->findBy(['business_line_id' => $businessLineId]);
    }

    public function findByTaxId(string $taxId): ?Company
    {
        return $this->findOneBy(['tax_id' => $taxId]);
    }

    public function findByIdWithDepartments(string $taxId): ?Company
    {
        $company = $this->findByTaxId($taxId);
        if (!$company) {
            return null;
        }

        // Load departments
        $departments = $this->departmentRepository->findBy(['company_id' => $taxId]);
        foreach ($departments as $department) {
            $company->addDepartment($department);
        }

        return $company;
    }

    protected function mapRowToEntity(array $row): Company
    {
        $indicators = new EconomicIndicators(
            (float) $row['revenue'],
            (float) $row['profit'],
            (float) $row['employees_count'],
            new DateTime($row['report_date'])
        );

        return new Company(
            $row['tax_id'],
            $row['name'],
            $indicators
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Company) {
            throw new \InvalidArgumentException('Entity must be an instance of Company');
        }

        return [
            'tax_id' => $entity->getTaxId(),
            'business_line_id' => null, // Should be set by parent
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

    protected function getEntityId(object $entity): string
    {
        if (!$entity instanceof Company) {
            throw new \InvalidArgumentException('Entity must be an instance of Company');
        }

        return $entity->getTaxId();
    }
}
