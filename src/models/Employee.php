<?php

namespace ComplexObjectComparison\Models;

/**
 * Сотрудник
 */
class Employee
{
    private string $id;
    private string $name;
    private string $position;
    private EconomicIndicators $personalPerformance;

    public function __construct(string $id, string $name, string $position, EconomicIndicators $performance)
    {
        $this->id = $id;
        $this->name = $name;
        $this->position = $position;
        $this->personalPerformance = $performance;
    }

    public function getId(): string 
    { 
        return $this->id; 
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getPerformance(): EconomicIndicators 
    { 
        return $this->personalPerformance; 
    }

    public function updatePerformance(EconomicIndicators $newPerformance): void
    {
        $this->personalPerformance->updateFrom($newPerformance);
    }

    public function __toString(): string
    {
        return json_encode([
            'id' => $this->id,
            'name' => $this->name,
            'position' => $this->position,
            'performance' => json_decode($this->personalPerformance->__toString(), true),
            'name_normalized' => mb_strtolower(trim($this->name)),
            'position_normalized' => mb_strtolower(trim($this->position))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
