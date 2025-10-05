<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use Doctrine\DBAL\Connection;
use ComplexObjectComparison\Services\ClassifierService;

class RepositoryFactory
{
    private Connection $exportConnection;
    private Connection $importConnection;
    private ClassifierService $classifierService;
    
    private ?HoldingRepository $exportHoldingRepository = null;
    private ?HoldingRepository $importHoldingRepository = null;
    private ?BusinessLineRepository $exportBusinessLineRepository = null;
    private ?BusinessLineRepository $importBusinessLineRepository = null;
    private ?CompanyRepository $exportCompanyRepository = null;
    private ?CompanyRepository $importCompanyRepository = null;
    private ?DepartmentRepository $exportDepartmentRepository = null;
    private ?DepartmentRepository $importDepartmentRepository = null;
    private ?EmployeeRepository $exportEmployeeRepository = null;
    private ?EmployeeRepository $importEmployeeRepository = null;
    private ?BuildingRepository $exportBuildingRepository = null;
    private ?BuildingRepository $importBuildingRepository = null;
    private ?AddressRepository $exportAddressRepository = null;
    private ?AddressRepository $importAddressRepository = null;

    public function __construct(
        Connection $exportConnection,
        Connection $importConnection,
        ClassifierService $classifierService
    ) {
        $this->exportConnection = $exportConnection;
        $this->importConnection = $importConnection;
        $this->classifierService = $classifierService;
    }

    public function getExportHoldingRepository(): HoldingRepository
    {
        if ($this->exportHoldingRepository === null) {
            $this->exportHoldingRepository = new HoldingRepository(
                $this->exportConnection,
                $this->classifierService,
                $this->getExportBusinessLineRepository(),
                $this->getExportCompanyRepository(),
                $this->getExportDepartmentRepository(),
                $this->getExportEmployeeRepository(),
                $this->getExportBuildingRepository()
            );
        }
        return $this->exportHoldingRepository;
    }

    public function getImportHoldingRepository(): HoldingRepository
    {
        if ($this->importHoldingRepository === null) {
            $this->importHoldingRepository = new HoldingRepository(
                $this->importConnection,
                $this->classifierService,
                $this->getImportBusinessLineRepository(),
                $this->getImportCompanyRepository(),
                $this->getImportDepartmentRepository(),
                $this->getImportEmployeeRepository(),
                $this->getImportBuildingRepository()
            );
        }
        return $this->importHoldingRepository;
    }

    public function getExportBusinessLineRepository(): BusinessLineRepository
    {
        if ($this->exportBusinessLineRepository === null) {
            $this->exportBusinessLineRepository = new BusinessLineRepository(
                $this->exportConnection,
                $this->getExportCompanyRepository()
            );
        }
        return $this->exportBusinessLineRepository;
    }

    public function getImportBusinessLineRepository(): BusinessLineRepository
    {
        if ($this->importBusinessLineRepository === null) {
            $this->importBusinessLineRepository = new BusinessLineRepository(
                $this->importConnection,
                $this->getImportCompanyRepository()
            );
        }
        return $this->importBusinessLineRepository;
    }

    public function getExportCompanyRepository(): CompanyRepository
    {
        if ($this->exportCompanyRepository === null) {
            $this->exportCompanyRepository = new CompanyRepository(
                $this->exportConnection,
                $this->getExportDepartmentRepository()
            );
        }
        return $this->exportCompanyRepository;
    }

    public function getImportCompanyRepository(): CompanyRepository
    {
        if ($this->importCompanyRepository === null) {
            $this->importCompanyRepository = new CompanyRepository(
                $this->importConnection,
                $this->getImportDepartmentRepository()
            );
        }
        return $this->importCompanyRepository;
    }

    public function getExportDepartmentRepository(): DepartmentRepository
    {
        if ($this->exportDepartmentRepository === null) {
            $this->exportDepartmentRepository = new DepartmentRepository(
                $this->exportConnection,
                $this->getExportBuildingRepository(),
                $this->getExportEmployeeRepository()
            );
        }
        return $this->exportDepartmentRepository;
    }

    public function getImportDepartmentRepository(): DepartmentRepository
    {
        if ($this->importDepartmentRepository === null) {
            $this->importDepartmentRepository = new DepartmentRepository(
                $this->importConnection,
                $this->getImportBuildingRepository(),
                $this->getImportEmployeeRepository()
            );
        }
        return $this->importDepartmentRepository;
    }

    public function getExportEmployeeRepository(): EmployeeRepository
    {
        if ($this->exportEmployeeRepository === null) {
            $this->exportEmployeeRepository = new EmployeeRepository($this->exportConnection);
        }
        return $this->exportEmployeeRepository;
    }

    public function getImportEmployeeRepository(): EmployeeRepository
    {
        if ($this->importEmployeeRepository === null) {
            $this->importEmployeeRepository = new EmployeeRepository($this->importConnection);
        }
        return $this->importEmployeeRepository;
    }

    public function getExportBuildingRepository(): BuildingRepository
    {
        if ($this->exportBuildingRepository === null) {
            $this->exportBuildingRepository = new BuildingRepository(
                $this->exportConnection,
                $this->getExportAddressRepository(),
                $this->classifierService
            );
        }
        return $this->exportBuildingRepository;
    }

    public function getImportBuildingRepository(): BuildingRepository
    {
        if ($this->importBuildingRepository === null) {
            $this->importBuildingRepository = new BuildingRepository(
                $this->importConnection,
                $this->getImportAddressRepository(),
                $this->classifierService
            );
        }
        return $this->importBuildingRepository;
    }

    public function getExportAddressRepository(): AddressRepository
    {
        if ($this->exportAddressRepository === null) {
            $this->exportAddressRepository = new AddressRepository($this->exportConnection);
        }
        return $this->exportAddressRepository;
    }

    public function getImportAddressRepository(): AddressRepository
    {
        if ($this->importAddressRepository === null) {
            $this->importAddressRepository = new AddressRepository($this->importConnection);
        }
        return $this->importAddressRepository;
    }
}
