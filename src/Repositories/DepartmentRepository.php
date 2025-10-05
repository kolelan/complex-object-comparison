<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Employee;

class DepartmentRepository extends BaseRepository
{
    private BuildingRepository $buildingRepository;
    private EmployeeRepository $employeeRepository;

    public function __construct(Connection $connection, BuildingRepository $buildingRepository, EmployeeRepository $employeeRepository)
    {
        parent::__construct($connection);
        $this->tableName = 'departments';
        $this->entityClass = Department::class;
        $this->buildingRepository = $buildingRepository;
        $this->employeeRepository = $employeeRepository;
    }

    public function findByCompanyId(string $companyId): array
    {
        return $this->findBy(['company_id' => $companyId]);
    }

    public function findByIdWithEmployees(int $id): ?Department
    {
        $department = $this->findById($id);
        if (!$department) {
            return null;
        }

        // Load employees
        $employees = $this->employeeRepository->findBy(['department_id' => $id]);
        foreach ($employees as $employee) {
            $department->addEmployee($employee);
        }

        return $department;
    }

    protected function mapRowToEntity(array $row): Department
    {
        // Load building
        $building = $this->buildingRepository->findById($row['building_id']);
        if (!$building) {
            throw new \RuntimeException("Building not found for department ID: {$row['id']}");
        }

        return new Department(
            $row['name'],
            $building
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Department) {
            throw new \InvalidArgumentException('Entity must be an instance of Department');
        }

        return [
            'id' => null, // Will be set by database
            'company_id' => null, // Should be set by parent
            'building_id' => $entity->getBuilding()->getId(),
            'name' => $entity->getName(),
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): int
    {
        if (!$entity instanceof Department) {
            throw new \InvalidArgumentException('Entity must be an instance of Department');
        }

        // Department doesn't have a direct ID in the model, so we need to find it
        $existing = $this->findOneBy(['name' => $entity->getName()]);
        return $existing ? $this->getEntityId($existing) : 0;
    }
}
