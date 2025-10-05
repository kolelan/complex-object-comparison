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

echo "=== Пример использования зданий с классификаторами ===\n\n";

// Инициализация сервиса классификаторов
$classifierService = new ClassifierService();

// Создание адреса
$address = new Address('Москва', 'Тверская улица', 'д. 1');

// Получение типа здания (офисное здание)
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
if (!$officeType) {
    throw new Exception('Тип здания не найден');
}

// Получение материала здания (бетон + кирпич)
$concreteBrickMaterial = $classifierService->getBuildingMaterialByCode('CONCRETE_BRICK');
if (!$concreteBrickMaterial) {
    throw new Exception('Материал здания не найден');
}

// Создание здания с типом и материалом
$officeBuilding = new Building(
    'Офисный центр "Тверской"',
    $address,
    2500.5,
    $officeType,
    $concreteBrickMaterial
);

echo "Создано здание:\n";
echo "- " . $officeBuilding->getFullDescription() . "\n";
echo "- Тип: " . $officeBuilding->getType()->getKlsNamef() . " (" . $officeBuilding->getType()->getKlsCode() . ")\n";
echo "- Материал: " . $officeBuilding->getMaterial()->getKlsNamef() . " (" . $officeBuilding->getMaterial()->getKlsCode() . ")\n";
echo "- Иерархия типа: " . $officeBuilding->getType()->getFullPath() . "\n\n";

// Создание другого здания (производственный цех)
$factoryAddress = new Address('Санкт-Петербург', 'Промышленная улица', 'д. 15');
$factoryType = $classifierService->getBuildingTypeByCode('IND_FACTORY');
$metalMaterial = $classifierService->getBuildingMaterialByCode('METAL');

$factoryBuilding = new Building(
    'Производственный цех №1',
    $factoryAddress,
    5000.0,
    $factoryType,
    $metalMaterial
);

echo "Создано здание:\n";
echo "- " . $factoryBuilding->getFullDescription() . "\n";
echo "- Тип: " . $factoryBuilding->getType()->getKlsNamef() . " (" . $factoryBuilding->getType()->getKlsCode() . ")\n";
echo "- Материал: " . $factoryBuilding->getMaterial()->getKlsNamef() . " (" . $factoryBuilding->getMaterial()->getKlsCode() . ")\n\n";

// Демонстрация иерархии классификаторов
echo "=== Иерархия типов зданий ===\n";
$rootTypes = $classifierService->getBuildingTypesByParentId(null);
foreach ($rootTypes as $type) {
    echo "- " . $type->getKlsNamef() . " (" . $type->getKlsCode() . ")\n";
    
    $subTypes = $classifierService->getBuildingTypesByParentId($type->getKlsId());
    foreach ($subTypes as $subType) {
        echo "  └─ " . $subType->getKlsNamef() . " (" . $subType->getKlsCode() . ")\n";
    }
}

echo "\n=== Иерархия материалов зданий ===\n";
$rootMaterials = $classifierService->getBuildingMaterialsByParentId(null);
foreach ($rootMaterials as $material) {
    echo "- " . $material->getKlsNamef() . " (" . $material->getKlsCode() . ")\n";
    
    $subMaterials = $classifierService->getBuildingMaterialsByParentId($material->getKlsId());
    foreach ($subMaterials as $subMaterial) {
        echo "  └─ " . $subMaterial->getKlsNamef() . " (" . $subMaterial->getKlsCode() . ")\n";
    }
}

// Создание полной структуры холдинга с новыми зданиями
echo "\n=== Создание структуры холдинга ===\n";

$reportDate = new DateTime('2024-01-15');

// Создание холдинга
$holding = new Holding(
    'HOLD-001',
    'ТехноХолдинг',
    new EconomicIndicators(1000000, 150000, 500, $reportDate)
);

// Создание бизнес-линии
$itBusiness = new BusinessLine(
    'IT решения',
    new EconomicIndicators(800000, 120000, 300, $reportDate)
);

// Создание компании
$techCompany = new Company(
    '1234567890',
    'ТехноСофт',
    new EconomicIndicators(500000, 80000, 150, $reportDate)
);

// Создание отдела в офисном здании
$developmentDept = new Department('Разработка', $officeBuilding);
$techCompany->addDepartment($developmentDept);

// Создание отдела в производственном здании
$productionDept = new Department('Производство', $factoryBuilding);
$techCompany->addDepartment($productionDept);

$itBusiness->addCompany($techCompany);
$holding->addBusinessLine($itBusiness);

echo "Создан холдинг с компанией, имеющей отделы в разных типах зданий:\n";
foreach ($holding->getBusinessLines() as $businessLine) {
    echo "- Бизнес-линия: " . $businessLine->getName() . "\n";
    foreach ($businessLine->getCompanies() as $company) {
        echo "  - Компания: " . $company->getName() . "\n";
        foreach ($company->getDepartments() as $department) {
            echo "    - Отдел: " . $department->getName() . "\n";
            echo "      - Здание: " . $department->getBuilding()->getFullDescription() . "\n";
        }
    }
}

echo "\n=== Поиск зданий по типу ===\n";
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
$industrialType = $classifierService->getBuildingTypeByCode('INDUSTRIAL');

echo "Офисные здания:\n";
if ($officeBuilding->getType()->equals($officeType)) {
    echo "- " . $officeBuilding->getName() . "\n";
}

echo "Промышленные здания:\n";
if ($factoryBuilding->getType()->isSubtypeOf($industrialType)) {
    echo "- " . $factoryBuilding->getName() . " (подтип промышленного здания)\n";
}
