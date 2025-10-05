<?php

namespace ComplexObjectComparison\Models;

use DateTime;

/**
 * Базовый класс для экономических показателей
 */
class EconomicIndicators
{
    private float $revenue;
    private float $profit;
    private float $employeesCount;
    private DateTime $reportDate;

    public function __construct(float $revenue, float $profit, float $employeesCount, DateTime $reportDate)
    {
        $this->revenue = $revenue;
        $this->profit = $profit;
        $this->employeesCount = $employeesCount;
        $this->reportDate = $reportDate;
    }

    public function getRevenue(): float 
    { 
        return $this->revenue; 
    }

    public function getProfit(): float 
    { 
        return $this->profit; 
    }

    public function getEmployeesCount(): float 
    { 
        return $this->employeesCount; 
    }

    public function getReportDate(): DateTime 
    { 
        return $this->reportDate; 
    }

    public function updateFrom(EconomicIndicators $newIndicators): void
    {
        if ($newIndicators->getReportDate() > $this->reportDate) {
            $this->revenue = $newIndicators->getRevenue();
            $this->profit = $newIndicators->getProfit();
            $this->employeesCount = $newIndicators->getEmployeesCount();
            $this->reportDate = $newIndicators->getReportDate();
        }
    }

    public function equals(EconomicIndicators $other): bool
    {
        return $this->revenue === $other->revenue &&
            $this->profit === $other->profit &&
            $this->employeesCount === $other->employeesCount;
    }

    public function __toString(): string
    {
        return json_encode([
            'revenue' => $this->revenue,
            'profit' => $this->profit,
            'employees_count' => $this->employeesCount,
            'report_date' => $this->reportDate->format('Y-m-d'),
            'profit_margin' => $this->revenue > 0 ? round(($this->profit / $this->revenue) * 100, 2) : 0,
            'revenue_per_employee' => $this->employeesCount > 0 ? round($this->revenue / $this->employeesCount, 2) : 0
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
