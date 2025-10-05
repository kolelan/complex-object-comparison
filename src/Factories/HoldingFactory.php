<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Factories;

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

class HoldingFactory
{
    private ClassifierService $classifierService;

    public function __construct(ClassifierService $classifierService)
    {
        $this->classifierService = $classifierService;
    }

    public function createFromArray(array $data): Holding
    {
        $indicators = new EconomicIndicators(
            (float) $data['revenue'],
            (float) $data['profit'],
            (float) $data['employees_count'],
            new DateTime($data['report_date'])
        );

        $holding = new Holding(
            $data['id'],
            $data['name'],
            $indicators
        );

        // Add business lines if provided
        if (isset($data['business_lines']) && is_array($data['business_lines'])) {
            foreach ($data['business_lines'] as $businessLineData) {
                $businessLine = $this->createBusinessLineFromArray($businessLineData);
                $holding->addBusinessLine($businessLine);
            }
        }

        return $holding;
    }

    public function createBusinessLineFromArray(array $data): BusinessLine
    {
        $indicators = new EconomicIndicators(
            (float) $data['revenue'],
            (float) $data['profit'],
            (float) $data['employees_count'],
            new DateTime($data['report_date'])
        );

        $businessLine = new BusinessLine(
            $data['name'],
            $indicators
        );

        // Add companies if provided
        if (isset($data['companies']) && is_array($data['companies'])) {
            foreach ($data['companies'] as $companyData) {
                $company = $this->createCompanyFromArray($companyData);
                $businessLine->addCompany($company);
            }
        }

        return $businessLine;
    }

    public function createCompanyFromArray(array $data): Company
    {
        $indicators = new EconomicIndicators(
            (float) $data['revenue'],
            (float) $data['profit'],
            (float) $data['employees_count'],
            new DateTime($data['report_date'])
        );

        $company = new Company(
            $data['tax_id'],
            $data['name'],
            $indicators
        );

        // Add departments if provided
        if (isset($data['departments']) && is_array($data['departments'])) {
            foreach ($data['departments'] as $departmentData) {
                $department = $this->createDepartmentFromArray($departmentData);
                $company->addDepartment($department);
            }
        }

        return $company;
    }

    public function createDepartmentFromArray(array $data): Department
    {
        $building = $this->createBuildingFromArray($data['building']);
        
        $department = new Department(
            $data['name'],
            $building
        );

        // Add employees if provided
        if (isset($data['employees']) && is_array($data['employees'])) {
            foreach ($data['employees'] as $employeeData) {
                $employee = $this->createEmployeeFromArray($employeeData);
                $department->addEmployee($employee);
            }
        }

        return $department;
    }

    public function createBuildingFromArray(array $data): Building
    {
        $address = new Address(
            $data['address']['city'],
            $data['address']['street'],
            $data['address']['building']
        );

        $type = $this->classifierService->getBuildingTypeByCode($data['type']['code']);
        $material = $this->classifierService->getBuildingMaterialByCode($data['material']['code']);

        if (!$type || !$material) {
            throw new \InvalidArgumentException('Invalid building type or material code');
        }

        return new Building(
            $data['name'],
            $address,
            (float) $data['area'],
            $type,
            $material
        );
    }

    public function createEmployeeFromArray(array $data): Employee
    {
        $indicators = new EconomicIndicators(
            (float) $data['revenue'],
            (float) $data['profit'],
            (float) $data['employees_count'],
            new DateTime($data['report_date'])
        );

        return new Employee(
            $data['id'],
            $data['name'],
            $data['position'],
            $indicators
        );
    }

    public function createSampleHolding(): Holding
    {
        $reportDate = new DateTime('2024-01-15');
        
        $holding = new Holding(
            'HOLD-SAMPLE',
            'Sample Holding',
            new EconomicIndicators(1000000, 150000, 500, $reportDate)
        );

        // Add sample business line
        $itBusiness = new BusinessLine(
            'IT Solutions',
            new EconomicIndicators(600000, 90000, 300, $reportDate)
        );

        // Add sample company
        $techCompany = new Company(
            '1234567890',
            'TechSoft',
            new EconomicIndicators(400000, 60000, 200, $reportDate)
        );

        // Add sample building
        $officeType = $this->classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
        $concreteMaterial = $this->classifierService->getBuildingMaterialByCode('CONCRETE');
        
        $address = new Address('Moscow', 'Tverskaya Street', '1');
        $building = new Building(
            'Office Center',
            $address,
            1000.0,
            $officeType,
            $concreteMaterial
        );

        // Add sample department
        $department = new Department('Development', $building);

        // Add sample employee
        $employee = new Employee(
            'EMP-001',
            'John Doe',
            'Senior Developer',
            new EconomicIndicators(100000, 15000, 1, $reportDate)
        );

        $department->addEmployee($employee);
        $techCompany->addDepartment($department);
        $itBusiness->addCompany($techCompany);
        $holding->addBusinessLine($itBusiness);

        return $holding;
    }
}
