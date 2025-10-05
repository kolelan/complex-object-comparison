<?php

namespace ComplexObjectComparison\Models;

/**
 * Адрес (композиция - не может существовать без объекта)
 */
class Address
{
    private string $city;
    private string $street;
    private string $building;

    public function __construct(string $city, string $street, string $building)
    {
        $this->city = $city;
        $this->street = $street;
        $this->building = $building;
    }

    public function equals(Address $other): bool
    {
        return $this->city === $other->city &&
            $this->street === $other->street &&
            $this->building === $other->building;
    }

    public function __toString(): string
    {
        return json_encode([
            'city' => $this->city,
            'street' => $this->street,
            'building' => $this->building,
            'full_address' => "{$this->city}, {$this->street}, {$this->building}",
            'city_normalized' => mb_strtolower(trim($this->city)),
            'street_normalized' => mb_strtolower(trim($this->street))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
