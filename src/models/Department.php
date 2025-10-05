<?php

namespace ComplexObjectComparison\Models;

/**
 * Отдел (агрегация Employee и Building)
 */
class Department
{
    private string $name;
    private Building $building;
    private array $employees = [];

    public function __construct(string $name, Building $building)
    {
        $this->name = $name;
        $this->building = $building;
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getBuilding(): Building 
    { 
        return $this->building; 
    }

    public function getEmployees(): array 
    { 
        return $this->employees; 
    }

    public function addEmployee(Employee $employee): void
    {
        $this->employees[$employee->getId()] = $employee;
    }

    public function findEmployeeById(string $id): ?Employee
    {
        return $this->employees[$id] ?? null;
    }

    public function equals(Department $other): bool
    {
        return $this->name === $other->name &&
            $this->building->equals($other->building);
    }

    public function __toString(): string
    {
        $employees = [];
        foreach ($this->employees as $employee) {
            $employees[] = json_decode($employee->__toString(), true);
        }

        return json_encode([
            'name' => $this->name,
            'building' => json_decode($this->building->__toString(), true),
            'employees' => $employees,
            'employees_count' => count($this->employees),
            'name_normalized' => mb_strtolower(trim($this->name))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
