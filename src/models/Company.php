<?php

namespace ComplexObjectComparison\Models;

/**
 * Компания (агрегация Department и EconomicIndicators)
 */
class Company
{
    private string $taxId;
    private string $name;
    private EconomicIndicators $indicators;
    private array $departments = [];

    public function __construct(string $taxId, string $name, EconomicIndicators $indicators)
    {
        $this->taxId = $taxId;
        $this->name = $name;
        $this->indicators = $indicators;
    }

    public function getTaxId(): string 
    { 
        return $this->taxId; 
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getIndicators(): EconomicIndicators 
    { 
        return $this->indicators; 
    }

    public function getDepartments(): array 
    { 
        return $this->departments; 
    }

    public function addDepartment(Department $department): void
    {
        $this->departments[$department->getName()] = $department;
    }

    public function findDepartmentByName(string $name): ?Department
    {
        return $this->departments[$name] ?? null;
    }

    public function updateIndicators(EconomicIndicators $newIndicators): void
    {
        $this->indicators->updateFrom($newIndicators);
    }

    public function equals(Company $other): bool
    {
        return $this->taxId === $other->taxId;
    }

    public function __toString(): string
    {
        $departments = [];
        foreach ($this->departments as $department) {
            $departments[] = json_decode($department->__toString(), true);
        }

        return json_encode([
            'tax_id' => $this->taxId,
            'name' => $this->name,
            'indicators' => json_decode($this->indicators->__toString(), true),
            'departments' => $departments,
            'departments_count' => count($this->departments),
            'name_normalized' => mb_strtolower(trim($this->name)),
            'tax_id_normalized' => preg_replace('/[^0-9]/', '', $this->taxId)
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
