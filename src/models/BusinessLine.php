<?php

namespace ComplexObjectComparison\Models;

/**
 * Направление бизнеса (агрегация Company)
 */
class BusinessLine
{
    private string $name;
    private EconomicIndicators $indicators;
    private array $companies = [];

    public function __construct(string $name, EconomicIndicators $indicators)
    {
        $this->name = $name;
        $this->indicators = $indicators;
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getIndicators(): EconomicIndicators 
    { 
        return $this->indicators; 
    }

    public function getCompanies(): array 
    { 
        return $this->companies; 
    }

    public function addCompany(Company $company): void
    {
        $this->companies[$company->getTaxId()] = $company;
    }

    public function findCompanyByTaxId(string $taxId): ?Company
    {
        return $this->companies[$taxId] ?? null;
    }

    public function updateIndicators(EconomicIndicators $newIndicators): void
    {
        $this->indicators->updateFrom($newIndicators);
    }

    public function equals(BusinessLine $other): bool
    {
        return $this->name === $other->name;
    }

    public function __toString(): string
    {
        $companies = [];
        foreach ($this->companies as $company) {
            $companies[] = json_decode($company->__toString(), true);
        }

        return json_encode([
            'name' => $this->name,
            'indicators' => json_decode($this->indicators->__toString(), true),
            'companies' => $companies,
            'companies_count' => count($this->companies),
            'name_normalized' => mb_strtolower(trim($this->name))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
