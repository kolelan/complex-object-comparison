<?php

namespace ComplexObjectComparison\Services;

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\ValueObjects\ComparisonResult;

/**
 * Сервис для сравнения и обновления данных холдингов
 */
class HoldingComparisonService
{
    public function compareAndUpdate(Holding $existing, Holding $incoming): ComparisonResult
    {
        $result = new ComparisonResult();

        // Сравниваем основные показатели холдинга
        if (!$existing->getIndicators()->equals($incoming->getIndicators())) {
            $result->addChange("Холдинг '{$existing->getName()}': обновлены экономические показатели");
            $existing->updateIndicators($incoming->getIndicators());
        }

        // Сравниваем и обновляем направления бизнеса
        $this->compareBusinessLines($existing, $incoming, $result);

        return $result;
    }

    private function compareBusinessLines(Holding $existing, Holding $incoming, ComparisonResult $result): void
    {
        foreach ($incoming->getBusinessLines() as $incomingLine) {
            $existingLine = $existing->findBusinessLineByName($incomingLine->getName());

            if ($existingLine === null) {
                // Новое направление бизнеса
                $existing->addBusinessLine($incomingLine);
                $result->addChange("Добавлено новое направление бизнеса: '{$incomingLine->getName()}'");
            } else {
                // Обновляем существующее направление
                if (!$existingLine->getIndicators()->equals($incomingLine->getIndicators())) {
                    $result->addChange("Направление '{$incomingLine->getName()}': обновлены показатели");
                    $existingLine->updateIndicators($incomingLine->getIndicators());
                }
                $this->compareCompanies($existingLine, $incomingLine, $result);
            }
        }
    }

    private function compareCompanies(BusinessLine $existingLine, BusinessLine $incomingLine, ComparisonResult $result): void
    {
        foreach ($incomingLine->getCompanies() as $incomingCompany) {
            $existingCompany = $existingLine->findCompanyByTaxId($incomingCompany->getTaxId());

            if ($existingCompany === null) {
                // Новая компания
                $existingLine->addCompany($incomingCompany);
                $result->addChange("Добавлена новая компания: '{$incomingCompany->getName()}'");
            } else {
                // Обновляем существующую компанию
                if (!$existingCompany->getIndicators()->equals($incomingCompany->getIndicators())) {
                    $result->addChange("Компания '{$incomingCompany->getName()}': обновлены показатели");
                    $existingCompany->updateIndicators($incomingCompany->getIndicators());
                }
                $this->compareDepartments($existingCompany, $incomingCompany, $result);
            }
        }
    }

    private function compareDepartments(Company $existingCompany, Company $incomingCompany, ComparisonResult $result): void
    {
        foreach ($incomingCompany->getDepartments() as $incomingDept) {
            $existingDept = $existingCompany->findDepartmentByName($incomingDept->getName());

            if ($existingDept === null) {
                // Новый отдел
                $existingCompany->addDepartment($incomingDept);
                $result->addChange("Компания '{$existingCompany->getName()}': добавлен отдел '{$incomingDept->getName()}'");
            } else {
                $this->compareEmployees($existingDept, $incomingDept, $result);
            }
        }
    }

    private function compareEmployees(Department $existingDept, Department $incomingDept, ComparisonResult $result): void
    {
        foreach ($incomingDept->getEmployees() as $incomingEmployee) {
            $existingEmployee = $existingDept->findEmployeeById($incomingEmployee->getId());

            if ($existingEmployee === null) {
                // Новый сотрудник
                $existingDept->addEmployee($incomingEmployee);
                $result->addChange("Отдел '{$existingDept->getName()}': новый сотрудник '{$incomingEmployee->getName()}'");
            } else {
                // Обновляем показатели сотрудника
                if (!$existingEmployee->getPerformance()->equals($incomingEmployee->getPerformance())) {
                    $result->addChange("Сотрудник '{$existingEmployee->getName()}': обновлены показатели эффективности");
                    $existingEmployee->updatePerformance($incomingEmployee->getPerformance());
                }
            }
        }
    }
}
