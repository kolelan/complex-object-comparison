<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;
use ComplexObjectComparison\Models\BuildingType;
use ComplexObjectComparison\Models\BuildingMaterial;
use ComplexObjectComparison\Services\ClassifierService;

class BuildingRepository extends BaseRepository
{
    private AddressRepository $addressRepository;
    private ClassifierService $classifierService;

    public function __construct(Connection $connection, AddressRepository $addressRepository, ClassifierService $classifierService)
    {
        parent::__construct($connection);
        $this->tableName = 'buildings';
        $this->entityClass = Building::class;
        $this->addressRepository = $addressRepository;
        $this->classifierService = $classifierService;
    }

    public function findByType(int $typeId): array
    {
        return $this->findBy(['type_id' => $typeId]);
    }

    public function findByMaterial(int $materialId): array
    {
        return $this->findBy(['material_id' => $materialId]);
    }

    public function findByAreaRange(float $minArea, float $maxArea): array
    {
        $sql = "SELECT * FROM {$this->tableName} WHERE area BETWEEN ? AND ? ORDER BY area DESC";
        $result = $this->executeQuery($sql, [$minArea, $maxArea]);
        
        $buildings = [];
        while ($row = $result->fetchAssociative()) {
            $buildings[] = $this->mapRowToEntity($row);
        }
        
        return $buildings;
    }

    public function findByIdWithAddress(int $id): ?Building
    {
        $building = $this->findById($id);
        if (!$building) {
            return null;
        }

        // Address is already loaded in mapRowToEntity
        return $building;
    }

    protected function mapRowToEntity(array $row): Building
    {
        // Load address
        $address = $this->addressRepository->findById($row['address_id']);
        if (!$address) {
            throw new \RuntimeException("Address not found for building ID: {$row['id']}");
        }

        // Load type and material
        $type = $this->classifierService->getBuildingTypeById($row['type_id']);
        $material = $this->classifierService->getBuildingMaterialById($row['material_id']);

        if (!$type || !$material) {
            throw new \RuntimeException("Type or material not found for building ID: {$row['id']}");
        }

        return new Building(
            $row['name'],
            $address,
            (float) $row['area'],
            $type,
            $material
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Building) {
            throw new \InvalidArgumentException('Entity must be an instance of Building');
        }

        return [
            'id' => null, // Will be set by database
            'name' => $entity->getName(),
            'address_id' => $entity->getAddress()->getId(),
            'type_id' => $entity->getType()->getKlsId(),
            'material_id' => $entity->getMaterial()->getKlsId(),
            'area' => $entity->getArea(),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): int
    {
        if (!$entity instanceof Building) {
            throw new \InvalidArgumentException('Entity must be an instance of Building');
        }

        // Building doesn't have a direct ID in the model, so we need to find it
        $existing = $this->findOneBy(['name' => $entity->getName()]);
        return $existing ? $this->getEntityId($existing) : 0;
    }
}
