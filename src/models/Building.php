<?php

namespace ComplexObjectComparison\Models;

/**
 * Здание (агрегация Address, BuildingType, BuildingMaterial)
 */
class Building
{
    private string $name;
    private Address $address;
    private float $area;
    private BuildingType $type;
    private BuildingMaterial $material;

    public function __construct(
        string $name, 
        Address $address, 
        float $area, 
        BuildingType $type, 
        BuildingMaterial $material
    ) {
        $this->name = $name;
        $this->address = $address;
        $this->area = $area;
        $this->type = $type;
        $this->material = $material;
    }

    public function getName(): string 
    { 
        return $this->name; 
    }

    public function getAddress(): Address 
    { 
        return $this->address; 
    }

    public function getArea(): float
    {
        return $this->area;
    }

    public function getType(): BuildingType
    {
        return $this->type;
    }

    public function getMaterial(): BuildingMaterial
    {
        return $this->material;
    }

    public function setType(BuildingType $type): void
    {
        $this->type = $type;
    }

    public function setMaterial(BuildingMaterial $material): void
    {
        $this->material = $material;
    }

    public function equals(Building $other): bool
    {
        return $this->name === $other->name &&
            $this->address->equals($other->address);
    }

    public function getFullDescription(): string
    {
        return sprintf(
            "%s (%s, %s, %.2f м²)",
            $this->name,
            $this->type->getKlsNamef(),
            $this->material->getKlsNamef(),
            $this->area
        );
    }

    public function __toString(): string
    {
        return json_encode([
            'name' => $this->name,
            'area' => $this->area,
            'address' => json_decode($this->address->__toString(), true),
            'type' => [
                'id' => $this->type->getKlsId(),
                'code' => $this->type->getKlsCode(),
                'name' => $this->type->getKlsNamef(),
                'short_name' => $this->type->getKlsNames(),
                'hierarchy' => $this->type->getKlsRubrica()
            ],
            'material' => [
                'id' => $this->material->getKlsId(),
                'code' => $this->material->getKlsCode(),
                'name' => $this->material->getKlsNamef(),
                'short_name' => $this->material->getKlsNames(),
                'hierarchy' => $this->material->getKlsRubrica()
            ],
            'full_description' => $this->getFullDescription()
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
