<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use ComplexObjectComparison\Models\Address;

class AddressRepository extends BaseRepository
{
    public function __construct(Connection $connection)
    {
        parent::__construct($connection);
        $this->tableName = 'addresses';
        $this->entityClass = Address::class;
    }

    public function findByCity(string $city): array
    {
        return $this->findBy(['city' => $city]);
    }

    public function findByStreet(string $street): array
    {
        return $this->findBy(['street' => $street]);
    }

    public function findByFullAddress(string $city, string $street, string $building): ?Address
    {
        return $this->findOneBy([
            'city' => $city,
            'street' => $street,
            'building' => $building
        ]);
    }

    protected function mapRowToEntity(array $row): Address
    {
        return new Address(
            $row['city'],
            $row['street'],
            $row['building']
        );
    }

    protected function mapEntityToArray(object $entity): array
    {
        if (!$entity instanceof Address) {
            throw new \InvalidArgumentException('Entity must be an instance of Address');
        }

        return [
            'id' => null, // Will be set by database
            'city' => $entity->getCity(),
            'street' => $entity->getStreet(),
            'building' => $entity->getBuilding(),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => null
        ];
    }

    protected function getEntityId(object $entity): int
    {
        if (!$entity instanceof Address) {
            throw new \InvalidArgumentException('Entity must be an instance of Address');
        }

        // Address doesn't have a direct ID in the model, so we need to find it
        $existing = $this->findByFullAddress(
            $entity->getCity(),
            $entity->getStreet(),
            $entity->getBuilding()
        );
        return $existing ? $this->getEntityId($existing) : 0;
    }
}
