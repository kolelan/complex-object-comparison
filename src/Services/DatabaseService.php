<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Services;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception;
use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;
use ComplexObjectComparison\Models\Employee;
use ComplexObjectComparison\Models\EconomicIndicators;
use ComplexObjectComparison\Services\ClassifierService;
use ComplexObjectComparison\Repositories\RepositoryFactory;
use DateTime;

class DatabaseService
{
    private ?Connection $exportConnection = null;
    private ?Connection $importConnection = null;
    private ClassifierService $classifierService;
    private ?RepositoryFactory $repositoryFactory = null;

    public function __construct()
    {
        $this->classifierService = new ClassifierService();
    }

    public function getExportConnection(): Connection
    {
        if ($this->exportConnection === null) {
            $this->exportConnection = $this->createConnection([
                'host' => $_ENV['EXPORT_DB_HOST'] ?? 'export-db',
                'port' => $_ENV['EXPORT_DB_PORT'] ?? '5432',
                'dbname' => $_ENV['EXPORT_DB_NAME'] ?? 'export_db',
                'user' => $_ENV['EXPORT_DB_USER'] ?? 'export_user',
                'password' => $_ENV['EXPORT_DB_PASSWORD'] ?? 'export_password',
            ]);
        }

        return $this->exportConnection;
    }

    public function getImportConnection(): Connection
    {
        if ($this->importConnection === null) {
            $this->importConnection = $this->createConnection([
                'host' => $_ENV['IMPORT_DB_HOST'] ?? 'import-db',
                'port' => $_ENV['IMPORT_DB_PORT'] ?? '5432',
                'dbname' => $_ENV['IMPORT_DB_NAME'] ?? 'import_db',
                'user' => $_ENV['IMPORT_DB_USER'] ?? 'import_user',
                'password' => $_ENV['IMPORT_DB_PASSWORD'] ?? 'import_password',
            ]);
        }

        return $this->importConnection;
    }

    private function createConnection(array $params): Connection
    {
        $connectionParams = [
            'dbname' => $params['dbname'],
            'user' => $params['user'],
            'password' => $params['password'],
            'host' => $params['host'],
            'port' => $params['port'],
            'driver' => 'pdo_pgsql',
        ];

        return DriverManager::getConnection($connectionParams);
    }

    public function getRepositoryFactory(): RepositoryFactory
    {
        if ($this->repositoryFactory === null) {
            $this->repositoryFactory = new RepositoryFactory(
                $this->getExportConnection(),
                $this->getImportConnection(),
                $this->classifierService
            );
        }
        return $this->repositoryFactory;
    }

    public function getHoldingsFromExport(): array
    {
        return $this->getRepositoryFactory()->getExportHoldingRepository()->findAllWithBusinessLines();
    }

    public function getHoldingsFromImport(): array
    {
        return $this->getRepositoryFactory()->getImportHoldingRepository()->findAllWithBusinessLines();
    }

    public function getHoldingFromExport(string $id): ?Holding
    {
        return $this->getRepositoryFactory()->getExportHoldingRepository()->findByIdWithRelations($id);
    }

    public function getHoldingFromImport(string $id): ?Holding
    {
        return $this->getRepositoryFactory()->getImportHoldingRepository()->findByIdWithRelations($id);
    }

    private function buildHoldingFromRow(array $row, Connection $connection): Holding
    {
        // Build economic indicators
        $indicators = new EconomicIndicators(
            (float) $row['revenue'],
            (float) $row['profit'],
            (float) $row['employees_count'],
            new DateTime($row['report_date'])
        );

        // Create holding
        $holding = new Holding(
            $row['id'],
            $row['name'],
            $indicators
        );

        // Load business lines
        $this->loadBusinessLines($holding, $connection);

        return $holding;
    }

    private function loadBusinessLines(Holding $holding, Connection $connection): void
    {
        $sql = 'SELECT * FROM business_lines WHERE holding_id = ?';
        $result = $connection->executeQuery($sql, [$holding->getId()]);
        
        while ($row = $result->fetchAssociative()) {
            $indicators = new EconomicIndicators(
                (float) $row['revenue'],
                (float) $row['profit'],
                (float) $row['employees_count'],
                new DateTime($row['report_date'])
            );

            $businessLine = new BusinessLine($row['name'], $indicators);
            
            // Load companies
            $this->loadCompanies($businessLine, $connection);
            
            $holding->addBusinessLine($businessLine);
        }
    }

    private function loadCompanies(BusinessLine $businessLine, Connection $connection): void
    {
        $sql = 'SELECT * FROM companies WHERE business_line_id = ?';
        $result = $connection->executeQuery($sql, [$businessLine->getName()]);
        
        while ($row = $result->fetchAssociative()) {
            $indicators = new EconomicIndicators(
                (float) $row['revenue'],
                (float) $row['profit'],
                (float) $row['employees_count'],
                new DateTime($row['report_date'])
            );

            $company = new Company($row['tax_id'], $row['name'], $indicators);
            
            // Load departments
            $this->loadDepartments($company, $connection);
            
            $businessLine->addCompany($company);
        }
    }

    private function loadDepartments(Company $company, Connection $connection): void
    {
        $sql = 'SELECT * FROM departments WHERE company_id = ?';
        $result = $connection->executeQuery($sql, [$company->getTaxId()]);
        
        while ($row = $result->fetchAssociative()) {
            // Load building
            $building = $this->loadBuilding($row['building_id'], $connection);
            
            $department = new Department($row['name'], $building);
            
            // Load employees
            $this->loadEmployees($department, $connection);
            
            $company->addDepartment($department);
        }
    }

    private function loadBuilding(int $buildingId, Connection $connection): Building
    {
        $sql = 'SELECT b.*, a.city, a.street, a.building as building_number 
                FROM buildings b 
                JOIN addresses a ON b.address_id = a.id 
                WHERE b.id = ?';
        $result = $connection->executeQuery($sql, [$buildingId]);
        $row = $result->fetchAssociative();

        $address = new Address($row['city'], $row['street'], $row['building_number']);
        
        $buildingType = $this->classifierService->getBuildingTypeById($row['type_id']);
        $buildingMaterial = $this->classifierService->getBuildingMaterialById($row['material_id']);

        return new Building(
            $row['name'],
            $address,
            (float) $row['area'],
            $buildingType,
            $buildingMaterial
        );
    }

    private function loadEmployees(Department $department, Connection $connection): void
    {
        $sql = 'SELECT * FROM employees WHERE department_id = ?';
        $result = $connection->executeQuery($sql, [$department->getName()]);
        
        while ($row = $result->fetchAssociative()) {
            $indicators = new EconomicIndicators(
                (float) $row['revenue'],
                (float) $row['profit'],
                (float) $row['employees_count'],
                new DateTime($row['report_date'])
            );

            $employee = new Employee(
                $row['id'],
                $row['name'],
                $row['position'],
                $indicators
            );
            
            $department->addEmployee($employee);
        }
    }

    public function exportData(array $criteria = []): array
    {
        $connection = $this->getExportConnection();
        
        $sql = 'SELECT h.*, bl.name as business_line_name, c.name as company_name, 
                       d.name as department_name, b.name as building_name,
                       a.city, a.street, a.building as building_number
                FROM holdings h
                LEFT JOIN business_lines bl ON h.id = bl.holding_id
                LEFT JOIN companies c ON bl.name = c.business_line_id
                LEFT JOIN departments d ON c.tax_id = d.company_id
                LEFT JOIN buildings b ON d.building_id = b.id
                LEFT JOIN addresses a ON b.address_id = a.id
                WHERE 1=1';
        
        $params = [];
        
        if (!empty($criteria['holding_id'])) {
            $sql .= ' AND h.id = ?';
            $params[] = $criteria['holding_id'];
        }
        
        if (!empty($criteria['date_from'])) {
            $sql .= ' AND h.report_date >= ?';
            $params[] = $criteria['date_from'];
        }
        
        if (!empty($criteria['date_to'])) {
            $sql .= ' AND h.report_date <= ?';
            $params[] = $criteria['date_to'];
        }
        
        if (empty($criteria['include_inactive'])) {
            $sql .= ' AND h.is_active = true';
        }
        
        $sql .= ' ORDER BY h.id, bl.name, c.name, d.name';
        
        $result = $connection->executeQuery($sql, $params);
        return $result->fetchAllAssociative();
    }

    public function importBatch(array $data): void
    {
        $connection = $this->getImportConnection();
        
        $connection->beginTransaction();
        
        try {
            foreach ($data as $record) {
                $this->importRecord($record, $connection);
            }
            
            $connection->commit();
        } catch (Exception $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    private function importRecord(array $record, Connection $connection): void
    {
        // Import holding
        $holdingId = $record['id'];
        $sql = 'INSERT INTO holdings (id, name, revenue, profit, employees_count, report_date, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, true, NOW())
                ON CONFLICT (id) DO UPDATE SET
                name = EXCLUDED.name,
                revenue = EXCLUDED.revenue,
                profit = EXCLUDED.profit,
                employees_count = EXCLUDED.employees_count,
                report_date = EXCLUDED.report_date,
                updated_at = NOW()';
        
        $connection->executeStatement($sql, [
            $holdingId,
            $record['name'],
            $record['revenue'],
            $record['profit'],
            $record['employees_count'],
            $record['report_date'] ?? date('Y-m-d')
        ]);
    }

    public function initializeDatabases(): void
    {
        $this->initializeExportDatabase();
        $this->initializeImportDatabase();
    }

    private function initializeExportDatabase(): void
    {
        $connection = $this->getExportConnection();
        $this->createTables($connection);
        $this->insertSampleData($connection);
    }

    private function initializeImportDatabase(): void
    {
        $connection = $this->getImportConnection();
        $this->createTables($connection);
    }

    private function createTables(Connection $connection): void
    {
        $sql = file_get_contents(__DIR__ . '/../../database/migrations/001_create_classifiers_table.sql');
        $connection->executeStatement($sql);
        
        // Create additional tables for the application
        $additionalTables = [
            'CREATE TABLE IF NOT EXISTS holdings (
                id VARCHAR(50) PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                revenue DECIMAL(15,2) NOT NULL,
                profit DECIMAL(15,2) NOT NULL,
                employees_count INTEGER NOT NULL,
                report_date DATE NOT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT NOW(),
                updated_at TIMESTAMP
            )',
            
            'CREATE TABLE IF NOT EXISTS business_lines (
                id SERIAL PRIMARY KEY,
                holding_id VARCHAR(50) REFERENCES holdings(id),
                name VARCHAR(255) NOT NULL,
                revenue DECIMAL(15,2) NOT NULL,
                profit DECIMAL(15,2) NOT NULL,
                employees_count INTEGER NOT NULL,
                report_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )',
            
            'CREATE TABLE IF NOT EXISTS companies (
                tax_id VARCHAR(20) PRIMARY KEY,
                business_line_id VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                revenue DECIMAL(15,2) NOT NULL,
                profit DECIMAL(15,2) NOT NULL,
                employees_count INTEGER NOT NULL,
                report_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )',
            
            'CREATE TABLE IF NOT EXISTS addresses (
                id SERIAL PRIMARY KEY,
                city VARCHAR(100) NOT NULL,
                street VARCHAR(255) NOT NULL,
                building VARCHAR(50) NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )',
            
            'CREATE TABLE IF NOT EXISTS buildings (
                id SERIAL PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                address_id INTEGER REFERENCES addresses(id),
                type_id INTEGER REFERENCES classifiers(kls_id),
                material_id INTEGER REFERENCES classifiers(kls_id),
                area DECIMAL(10,2) NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )',
            
            'CREATE TABLE IF NOT EXISTS departments (
                id SERIAL PRIMARY KEY,
                company_id VARCHAR(20) REFERENCES companies(tax_id),
                building_id INTEGER REFERENCES buildings(id),
                name VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )',
            
            'CREATE TABLE IF NOT EXISTS employees (
                id VARCHAR(50) PRIMARY KEY,
                department_id VARCHAR(255) NOT NULL,
                name VARCHAR(255) NOT NULL,
                position VARCHAR(255) NOT NULL,
                revenue DECIMAL(15,2) NOT NULL,
                profit DECIMAL(15,2) NOT NULL,
                employees_count INTEGER NOT NULL,
                report_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT NOW()
            )'
        ];
        
        foreach ($additionalTables as $tableSql) {
            $connection->executeStatement($tableSql);
        }
    }

    private function insertSampleData(Connection $connection): void
    {
        // Insert sample data for testing
        $sampleData = [
            'holdings' => [
                ['HOLD-001', 'ТехноХолдинг', 1000000, 150000, 500, '2024-01-15'],
                ['HOLD-002', 'ИнвестГрупп', 2000000, 300000, 800, '2024-01-15']
            ]
        ];
        
        foreach ($sampleData['holdings'] as $holding) {
            $sql = 'INSERT INTO holdings (id, name, revenue, profit, employees_count, report_date)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON CONFLICT (id) DO NOTHING';
            $connection->executeStatement($sql, $holding);
        }
    }
}
