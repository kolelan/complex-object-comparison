<?php

namespace ComplexObjectComparison\Models;

/**
 * Холдинг (корневой объект агрегации)
 */
class Holding
{
    private string $id;
    private string $name;
    private EconomicIndicators $indicators;
    private array $businessLines = [];

    public function __construct(string $id, string $name, EconomicIndicators $indicators)
    {
        $this->id = $id;
        $this->name = $name;
        $this->indicators = $indicators;
    }

    public function getId(): string 
    { 
        return $this->id; 
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getIndicators(): EconomicIndicators 
    { 
        return $this->indicators; 
    }

    public function getBusinessLines(): array 
    { 
        return $this->businessLines; 
    }

    public function addBusinessLine(BusinessLine $businessLine): void
    {
        $this->businessLines[$businessLine->getName()] = $businessLine;
    }

    public function findBusinessLineByName(string $name): ?BusinessLine
    {
        return $this->businessLines[$name] ?? null;
    }

    public function updateIndicators(EconomicIndicators $newIndicators): void
    {
        $this->indicators->updateFrom($newIndicators);
    }

    public function equals(Holding $other): bool
    {
        return $this->id === $other->id;
    }

    public function __toString(): string
    {
        $businessLines = [];
        foreach ($this->businessLines as $businessLine) {
            $businessLines[] = json_decode($businessLine->__toString(), true);
        }

        return json_encode([
            'id' => $this->id,
            'name' => $this->name,
            'indicators' => json_decode($this->indicators->__toString(), true),
            'business_lines' => $businessLines,
            'business_lines_count' => count($this->businessLines),
            'name_normalized' => mb_strtolower(trim($this->name)),
            'id_normalized' => mb_strtolower(trim($this->id))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
