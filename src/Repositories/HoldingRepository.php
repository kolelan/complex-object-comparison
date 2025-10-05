<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\BusinessLine;
use ComplexObjectComparison\Models\Company;
use ComplexObjectComparison\Models\Department;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;
use ComplexObjectComparison\Models\Employee;
use ComplexObjectComparison\Models\EconomicIndicators;
use ComplexObjectComparison\Services\ClassifierService;
use DateTime;

class HoldingRepository extends BaseRepository implements HoldingRepositoryInterface
{
    private ClassifierService $classifierService;
    private BusinessLineRepository $businessLineRepository;
    private CompanyRepository $companyRepository;
    private DepartmentRepository $departmentRepository;
    private EmployeeRepository $employeeRepository;
    private BuildingRepository $buildingRepository;

    public function __construct(
        Connection $connection,
        ClassifierService $classifierService,
        BusinessLineRepository $businessLineRepository,
        CompanyRepository $companyRepository,
        DepartmentRepository $departmentRepository,
        EmployeeRepository $employeeRepository,
        BuildingRepository $buildingRepository
    ) {
        parent::__construct($connection);
        $this->tableName = 'holdings';
        $this->entityClass = Holding::class;
        $this->classifierService = $classifierService;
        $this->businessLineRepository = $businessLineRepository;
        $this->companyRepository = $companyRepository;
        $this->departmentRepository = $departmentRepository;
        $this->employeeRepository = $employeeRepository;
        $this->buildingRepository = $buildingRepository;
    }

    public function findByIdWithRelations(string $id): ?Holding
    {
        $holding = $this->findById($id);
        if (!$holding) {
            return null;
        }

        // Load business lines
        $businessLines = $this->businessLineRepository->findBy(['holding_id' => $id]);
        foreach ($businessLines as $businessLine) {
            $holding->addBusinessLine($businessLine);
        }

        return $holding;
    }

    public function findAllWithBusinessLines(): array
    {
        $holdings = $this->findAll();
        
        foreach ($holdings as $holding) {
            $businessLines = $this->businessLineRepository->findBy(['holding_id' => $holding->getId()]);
            foreach ($businessLines as $businessLine) {
                $holding->addBusinessLine($businessLine);
            }
        }
        
        return $holdings;
    }

    public function findByDateRange(DateTime $from, DateTime $to): array
    {
        $sql = "SELECT * FROM {$this->tableName} WHERE report_date BETWEEN ? AND ? ORDER BY report_date DESC";
        $result = $this->executeQuery($sql, [$from->format('Y-m-d'), $to->format('Y-m-d')]);
        
        $holdings = [];
        while ($row = $result->fetchAssociative()) {
            $holdings[] = $this->mapRowToEntity($row);
        }
        
        return $holdings;
    }

    public function findByRevenueRange(float $minRevenue, float $maxRevenue): array
    {
        $sql = "SELECT * FROM {$this->tableName} WHERE revenue BETWEEN ? AND ? ORDER BY revenue DESC";
        $result = $this->executeQuery($sql, [$minRevenue, $maxRevenue]);
        
        $holdings = [];
        while ($row = $result->fetchAssociative()) {
            $holdings[] = $this->mapRowToEntity($row);
        }
        
        return $holdings;
    }

    public function findActive(): array
    {
        return $this->findBy(['is_active' => true]);
    }

    public function getStatistics(): array
    {
        $sql = "
            SELECT 
                COUNT(*) as total_holdings,
                COUNT(CASE WHEN is_active = true THEN 1 END) as active_holdings,
                AVG(revenue) as avg_revenue,
                SUM(revenue) as total_revenue,
                AVG(profit) as avg_profit,
                SUM(profit) as total_profit,
                AVG(employees_count) as avg_employees,
                SUM(employees_count) as total_employees
            FROM {$this->tableName}
        ";
        
        $result = $this->executeQuery($sql);
        $row = $result->fetchAssociative();
        
        return [
            'total_holdings' => (int) $row['total_holdings'],
            'active_holdings' => (int) $row['active_holdings'],
            'avg_revenue' => (float) $row['avg_revenue'],
            'total_revenue' => (float) $row['total_revenue'],
            'avg_profit' => (float) $row['avg_profit'],
            'total_profit' => (float) $row['total_profit'],
            'avg_employees' => (float) $row['avg_employees'],
            'total_employees' => (int) $row['total_employees']
        ];
    }

    public function updateIndicators(string $id, float $revenue, float $profit, int $employeesCount, DateTime $reportDate): bool
    {
        $sql = "
            UPDATE {$this->tableName} 
            SET revenue = ?, profit = ?, employees_count = ?, report_date = ?, updated_at = NOW()
            WHERE id = ?
        ";
        
        $this->executeStatement($sql, [$revenue, $profit, $employeesCount, $reportDate->format('Y-m-d'), $id]);
        return true;
    }

    protected function mapRowToEntity(array $row): Holding
    {
        $indicators = new EconomicIndicators(
            (float) $row['revenue'],
            (float) $row['profit'],
            (float) $row['employees_count'],
            new DateTime($row['report_date'])
        );

        return new Holding(
            $row['id'],
            $row['name'],
            $indicators
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Holding) {
            throw new \InvalidArgumentException('Entity must be an instance of Holding');
        }

        return [
            'id' => $entity->getId(),
            'name' => $entity->getName(),
            'revenue' => $entity->getIndicators()->getRevenue(),
            'profit' => $entity->getIndicators()->getProfit(),
            'employees_count' => $entity->getIndicators()->getEmployeesCount(),
            'report_date' => $entity->getIndicators()->getReportDate()->format('Y-m-d'),
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): string
    {
        if (!$entity instanceof Holding) {
            throw new \InvalidArgumentException('Entity must be an instance of Holding');
        }

        return $entity->getId();
    }
}
