<?php

require_once __DIR__ . '/../vendor/autoload.php';

use ComplexObjectComparison\Services\DatabaseService;
use ComplexObjectComparison\Services\ClassifierService;
use ComplexObjectComparison\Services\HoldingComparisonService;
use ComplexObjectComparison\Services\JsonComparisonService;
use ComplexObjectComparison\Factories\HoldingFactory;
use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\EconomicIndicators;
use DateTime;

echo "=== Repository Usage Example ===\n\n";

// Initialize services
$databaseService = new DatabaseService();
$classifierService = new ClassifierService();
$holdingFactory = new HoldingFactory($classifierService);

try {
    // Get repository factory
    $repositoryFactory = $databaseService->getRepositoryFactory();
    
    echo "1. Loading holdings from export database...\n";
    $exportHoldings = $repositoryFactory->getExportHoldingRepository()->findAllWithBusinessLines();
    echo "Found " . count($exportHoldings) . " holdings in export database\n\n";
    
    echo "2. Loading holdings from import database...\n";
    $importHoldings = $repositoryFactory->getImportHoldingRepository()->findAllWithBusinessLines();
    echo "Found " . count($importHoldings) . " holdings in import database\n\n";
    
    if (!empty($exportHoldings)) {
        $firstHolding = $exportHoldings[0];
        echo "3. First holding details:\n";
        echo "- ID: " . $firstHolding->getId() . "\n";
        echo "- Name: " . $firstHolding->getName() . "\n";
        echo "- Revenue: " . $firstHolding->getIndicators()->getRevenue() . "\n";
        echo "- Business Lines: " . count($firstHolding->getBusinessLines()) . "\n";
        
        // Show business lines
        foreach ($firstHolding->getBusinessLines() as $businessLine) {
            echo "  - Business Line: " . $businessLine->getName() . "\n";
            echo "    Companies: " . count($businessLine->getCompanies()) . "\n";
            
            foreach ($businessLine->getCompanies() as $company) {
                echo "    - Company: " . $company->getName() . " (Tax ID: " . $company->getTaxId() . ")\n";
                echo "      Departments: " . count($company->getDepartments()) . "\n";
                
                foreach ($company->getDepartments() as $department) {
                    echo "      - Department: " . $department->getName() . "\n";
                    echo "        Building: " . $department->getBuilding()->getName() . "\n";
                    echo "        Employees: " . count($department->getEmployees()) . "\n";
                }
            }
        }
        echo "\n";
    }
    
    echo "4. Repository statistics:\n";
    $exportStats = $repositoryFactory->getExportHoldingRepository()->getStatistics();
    echo "Export Database Statistics:\n";
    echo "- Total Holdings: " . $exportStats['total_holdings'] . "\n";
    echo "- Active Holdings: " . $exportStats['active_holdings'] . "\n";
    echo "- Total Revenue: " . number_format($exportStats['total_revenue'], 2) . "\n";
    echo "- Total Profit: " . number_format($exportStats['total_profit'], 2) . "\n";
    echo "- Total Employees: " . $exportStats['total_employees'] . "\n\n";
    
    echo "5. Finding holdings by criteria:\n";
    
    // Find by revenue range
    $highRevenueHoldings = $repositoryFactory->getExportHoldingRepository()->findByRevenueRange(5000000, 50000000);
    echo "- Holdings with revenue 5M-50M: " . count($highRevenueHoldings) . "\n";
    
    // Find by date range
    $recentHoldings = $repositoryFactory->getExportHoldingRepository()->findByDateRange(
        new DateTime('2024-01-01'),
        new DateTime('2024-12-31')
    );
    echo "- Holdings from 2024: " . count($recentHoldings) . "\n";
    
    // Find active holdings
    $activeHoldings = $repositoryFactory->getExportHoldingRepository()->findActive();
    echo "- Active holdings: " . count($activeHoldings) . "\n\n";
    
    echo "6. Comparison example:\n";
    if (!empty($exportHoldings) && !empty($importHoldings)) {
        $exportHolding = $exportHoldings[0];
        $importHolding = $importHoldings[0] ?? null;
        
        if ($importHolding) {
            // Traditional comparison
            $traditionalService = new HoldingComparisonService();
            $traditionalResult = $traditionalService->compareAndUpdate($exportHolding, $importHolding);
            
            echo "Traditional comparison result:\n";
            echo "- Changes: " . count($traditionalResult->getChanges()) . "\n";
            foreach ($traditionalResult->getChanges() as $change) {
                echo "  - " . $change . "\n";
            }
            
            // JSON comparison
            $jsonService = new JsonComparisonService();
            $jsonResult = $jsonService->compareHoldings($exportHolding, $importHolding);
            
            echo "\nJSON comparison result:\n";
            echo "- Changes: " . count($jsonResult->getChanges()) . "\n";
            $stats = $jsonService->getComparisonStats($jsonResult);
            echo "- Statistics: " . json_encode($stats, JSON_UNESCAPED_UNICODE) . "\n";
        }
    }
    
    echo "\n7. Creating and saving new holding:\n";
    $newHolding = $holdingFactory->createSampleHolding();
    echo "Created sample holding: " . $newHolding->getName() . "\n";
    
    // Note: In a real scenario, you would save this to the database
    // $repositoryFactory->getExportHoldingRepository()->save($newHolding);
    echo "Sample holding created (not saved to database in this example)\n\n";
    
    echo "8. Building repository operations:\n";
    $buildings = $repositoryFactory->getExportBuildingRepository()->findAll();
    echo "- Total buildings: " . count($buildings) . "\n";
    
    if (!empty($buildings)) {
        $firstBuilding = $buildings[0];
        echo "- First building: " . $firstBuilding->getName() . "\n";
        echo "- Type: " . $firstBuilding->getType()->getKlsNamef() . "\n";
        echo "- Material: " . $firstBuilding->getMaterial()->getKlsNamef() . "\n";
        echo "- Area: " . $firstBuilding->getArea() . " m²\n";
    }
    
    echo "\n9. Employee repository operations:\n";
    $employees = $repositoryFactory->getExportEmployeeRepository()->findAll();
    echo "- Total employees: " . count($employees) . "\n";
    
    if (!empty($employees)) {
        $firstEmployee = $employees[0];
        echo "- First employee: " . $firstEmployee->getName() . "\n";
        echo "- Position: " . $firstEmployee->getPosition() . "\n";
        echo "- Revenue: " . $firstEmployee->getPerformance()->getRevenue() . "\n";
    }
    
    echo "\n✅ Repository operations completed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
