<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Employee;
use ComplexObjectComparison\Models\EconomicIndicators;
use DateTime;

class EmployeeRepository extends BaseRepository
{
    public function __construct(Connection $connection)
    {
        parent::__construct($connection);
        $this->tableName = 'employees';
        $this->entityClass = Employee::class;
    }

    public function findByDepartmentId(int $departmentId): array
    {
        return $this->findBy(['department_id' => $departmentId]);
    }

    public function findByPosition(string $position): array
    {
        return $this->findBy(['position' => $position]);
    }

    public function findByName(string $name): array
    {
        return $this->findBy(['name' => $name]);
    }

    protected function mapRowToEntity(array $row): Employee
    {
        $indicators = new EconomicIndicators(
            (float) $row['revenue'],
            (float) $row['profit'],
            (float) $row['employees_count'],
            new DateTime($row['report_date'])
        );

        return new Employee(
            $row['id'],
            $row['name'],
            $row['position'],
            $indicators
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Employee) {
            throw new \InvalidArgumentException('Entity must be an instance of Employee');
        }

        return [
            'id' => $entity->getId(),
            'department_id' => null, // Should be set by parent
            'name' => $entity->getName(),
            'position' => $entity->getPosition(),
            'revenue' => $entity->getPerformance()->getRevenue(),
            'profit' => $entity->getPerformance()->getProfit(),
            'employees_count' => $entity->getPerformance()->getEmployeesCount(),
            'report_date' => $entity->getPerformance()->getReportDate()->format('Y-m-d'),
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): string
    {
        if (!$entity instanceof Employee) {
            throw new \InvalidArgumentException('Entity must be an instance of Employee');
        }

        return $entity->getId();
    }
}
