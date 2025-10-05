<?php

require_once __DIR__ . '/../vendor/autoload.php';

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;
use ComplexObjectComparison\Models\EconomicIndicators;
use ComplexObjectComparison\Services\HoldingComparisonService;
use ComplexObjectComparison\Services\ClassifierService;
use DateTime;

// Пример использования
$reportDate = new DateTime('2024-01-15');

// Существующий холдинг в системе
$existingHolding = new Holding(
    'HOLD-001',
    'ТехноХолдинг',
    new EconomicIndicators(1000000, 150000, 500, $reportDate)
);

// Новые данные от поставщика
$newReportDate = new DateTime('2024-01-20');
$incomingHolding = new Holding(
    'HOLD-001', // Тот же ID
    'ТехноХолдинг Обновленный',
    new EconomicIndicators(1200000, 180000, 550, $newReportDate)
);

// Добавляем бизнес-линии и компании во входящие данные
$itBusiness = new BusinessLine(
    'IT решения',
    new EconomicIndicators(800000, 120000, 300, $newReportDate)
);

$techCompany = new Company(
    '1234567890',
    'ТехноСофт',
    new EconomicIndicators(500000, 80000, 150, $newReportDate)
);

// Создание здания для отдела
$classifierService = new ClassifierService();
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
$concreteMaterial = $classifierService->getBuildingMaterialByCode('CONCRETE');

$officeAddress = new Address('Москва', 'Тверская улица', 'д. 1');
$officeBuilding = new Building(
    'Офисный центр',
    $officeAddress,
    1000.0,
    $officeType,
    $concreteMaterial
);

// Создание отдела
$developmentDept = new Department('Разработка', $officeBuilding);
$techCompany->addDepartment($developmentDept);

$itBusiness->addCompany($techCompany);
$incomingHolding->addBusinessLine($itBusiness);

// Сравниваем и обновляем
$comparisonService = new HoldingComparisonService();
$result = $comparisonService->compareAndUpdate($existingHolding, $incomingHolding);

echo "Выполненные изменения:\n";
foreach ($result->getChanges() as $change) {
    echo "- {$change}\n";
}
