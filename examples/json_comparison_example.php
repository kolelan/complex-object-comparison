<?php

require_once __DIR__ . '/../vendor/autoload.php';

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;
use ComplexObjectComparison\Models\Employee;
use ComplexObjectComparison\Models\EconomicIndicators;
use ComplexObjectComparison\Services\HoldingComparisonService;
use ComplexObjectComparison\Services\JsonComparisonService;
use ComplexObjectComparison\Services\ClassifierService;
use DateTime;

echo "=== Пример сравнения объектов на основе JSON ===\n\n";

// Инициализация сервисов
$classifierService = new ClassifierService();
$jsonComparisonService = new JsonComparisonService();

// Создание первого холдинга
$reportDate1 = new DateTime('2024-01-15');
$holding1 = new Holding(
    'HOLD-001',
    'ТехноХолдинг',
    new EconomicIndicators(1000000, 150000, 500, $reportDate1)
);

// Создание бизнес-линии для первого холдинга
$itBusiness1 = new BusinessLine(
    'IT решения',
    new EconomicIndicators(800000, 120000, 300, $reportDate1)
);

// Создание компании для первого холдинга
$techCompany1 = new Company(
    '1234567890',
    'ТехноСофт',
    new EconomicIndicators(500000, 80000, 150, $reportDate1)
);

// Создание здания для первого холдинга
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
$concreteMaterial = $classifierService->getBuildingMaterialByCode('CONCRETE');

$officeAddress1 = new Address('Москва', 'Тверская улица', 'д. 1');
$officeBuilding1 = new Building(
    'Офисный центр "Тверской"',
    $officeAddress1,
    2500.0,
    $officeType,
    $concreteMaterial
);

// Создание отдела для первого холдинга
$developmentDept1 = new Department('Разработка', $officeBuilding1);

// Создание сотрудника для первого холдинга
$employee1 = new Employee(
    'EMP-001',
    'Иван Петров',
    'Senior Developer',
    new EconomicIndicators(100000, 15000, 1, $reportDate1)
);

$developmentDept1->addEmployee($employee1);
$techCompany1->addDepartment($developmentDept1);
$itBusiness1->addCompany($techCompany1);
$holding1->addBusinessLine($itBusiness1);

// Создание второго холдинга (с изменениями)
$reportDate2 = new DateTime('2024-01-20');
$holding2 = new Holding(
    'HOLD-001', // Тот же ID
    'ТехноХолдинг Обновленный', // Изменено название
    new EconomicIndicators(1200000, 180000, 550, $reportDate2) // Изменены показатели
);

// Создание бизнес-линии для второго холдинга
$itBusiness2 = new BusinessLine(
    'IT решения',
    new EconomicIndicators(900000, 140000, 320, $reportDate2) // Изменены показатели
);

// Создание компании для второго холдинга
$techCompany2 = new Company(
    '1234567890',
    'ТехноСофт',
    new EconomicIndicators(600000, 90000, 160, $reportDate2) // Изменены показатели
);

// Создание здания для второго холдинга (с изменениями)
$officeAddress2 = new Address('Москва', 'Тверская улица', 'д. 1'); // Тот же адрес
$officeBuilding2 = new Building(
    'Офисный центр "Тверской"',
    $officeAddress2,
    2500.0, // Тот же размер
    $officeType,
    $concreteMaterial
);

// Создание отдела для второго холдинга
$developmentDept2 = new Department('Разработка', $officeBuilding2);

// Создание сотрудника для второго холдинга (с изменениями)
$employee2 = new Employee(
    'EMP-001',
    'Иван Петров',
    'Lead Developer', // Изменена должность
    new EconomicIndicators(120000, 18000, 1, $reportDate2) // Изменены показатели
);

$developmentDept2->addEmployee($employee2);
$techCompany2->addDepartment($developmentDept2);
$itBusiness2->addCompany($techCompany2);
$holding2->addBusinessLine($itBusiness2);

echo "=== JSON представление первого холдинга ===\n";
echo $holding1->__toString() . "\n\n";

echo "=== JSON представление второго холдинга ===\n";
echo $holding2->__toString() . "\n\n";

echo "=== Сравнение холдингов через JSON ===\n";
$jsonComparisonResult = $jsonComparisonService->compareHoldings($holding1, $holding2);
echo $jsonComparisonResult->__toString() . "\n\n";

echo "=== Статистика сравнения ===\n";
$stats = $jsonComparisonService->getComparisonStats($jsonComparisonResult);
echo json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";

echo "=== Сравнение отдельных объектов ===\n";

// Сравнение экономических показателей
echo "Сравнение экономических показателей:\n";
$indicatorsComparison = $jsonComparisonService->compareObjects(
    $holding1->getIndicators(),
    $holding2->getIndicators()
);
echo $indicatorsComparison->__toString() . "\n\n";

// Сравнение зданий
echo "Сравнение зданий:\n";
$buildingComparison = $jsonComparisonService->compareObjects($officeBuilding1, $officeBuilding2);
echo $buildingComparison->__toString() . "\n\n";

// Сравнение сотрудников
echo "Сравнение сотрудников:\n";
$employeeComparison = $jsonComparisonService->compareObjects($employee1, $employee2);
echo $employeeComparison->__toString() . "\n\n";

echo "=== Демонстрация различных типов сравнения ===\n";

// Создание объектов с разными типами изменений
$address1 = new Address('Москва', 'Тверская улица', 'д. 1');
$address2 = new Address('Москва', 'Тверская улица', 'д. 2'); // Изменен номер дома

echo "Сравнение адресов:\n";
$addressComparison = $jsonComparisonService->compareObjects($address1, $address2);
echo $addressComparison->__toString() . "\n\n";

// Создание объектов с добавленными полями (симуляция)
$building3 = new Building(
    'Новое здание',
    $address1,
    3000.0,
    $officeType,
    $concreteMaterial
);

echo "Сравнение зданий с разными названиями:\n";
$buildingComparison2 = $jsonComparisonService->compareObjects($officeBuilding1, $building3);
echo $buildingComparison2->__toString() . "\n\n";

echo "=== Настройка правил сравнения ===\n";

// Добавление пользовательского правила
$jsonComparisonService->addComparisonRule('numeric_tolerance', 'area', 100.0);
$jsonComparisonService->addIgnoreField('full_description');

echo "Правила сравнения обновлены. Повторное сравнение зданий:\n";
$buildingComparison3 = $jsonComparisonService->compareObjects($officeBuilding1, $building3);
echo $buildingComparison3->__toString() . "\n\n";

echo "=== Сравнение с традиционным сервисом ===\n";
$traditionalService = new HoldingComparisonService();
$traditionalResult = $traditionalService->compareAndUpdate($holding1, $holding2);

echo "Результат традиционного сравнения:\n";
echo $traditionalResult->__toString() . "\n\n";

echo "=== Анализ различий между методами ===\n";
echo "JSON сравнение находит изменения на уровне полей и значений.\n";
echo "Традиционное сравнение фокусируется на бизнес-логике и обновлениях.\n";
echo "Оба метода дополняют друг друга для полного анализа изменений.\n";
