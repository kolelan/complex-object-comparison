<?php

namespace ComplexObjectComparison\Services;

use ComplexObjectComparison\Models\BuildingType;
use ComplexObjectComparison\Models\BuildingMaterial;

/**
 * Сервис для управления классификаторами
 */
class ClassifierService
{
    private array $buildingTypes = [];
    private array $buildingMaterials = [];

    public function __construct()
    {
        $this->initializeBuildingTypes();
        $this->initializeBuildingMaterials();
    }

    /**
     * Инициализация типов зданий
     */
    private function initializeBuildingTypes(): void
    {
        // Корневые категории
        $this->buildingTypes[1] = new BuildingType(
            1, 'ADMIN', 'Административные здания', 'Админ',
            'Здания для административных целей', 'Административные здания'
        );

        $this->buildingTypes[2] = new BuildingType(
            2, 'RESIDENTIAL', 'Жилые здания', 'Жилые',
            'Здания для проживания', 'Жилые здания'
        );

        $this->buildingTypes[3] = new BuildingType(
            3, 'INDUSTRIAL', 'Промышленные здания', 'Промышленные',
            'Здания для промышленного производства', 'Промышленные здания'
        );

        $this->buildingTypes[4] = new BuildingType(
            4, 'COMMERCIAL', 'Коммерческие здания', 'Коммерческие',
            'Здания для коммерческой деятельности', 'Коммерческие здания'
        );

        // Подтипы административных зданий
        $this->buildingTypes[11] = new BuildingType(
            11, 'ADMIN_OFFICE', 'Офисные здания', 'Офисы',
            'Здания для офисной работы', 'Административные здания/Офисные здания',
            1, 1
        );

        $this->buildingTypes[12] = new BuildingType(
            12, 'ADMIN_GOV', 'Государственные учреждения', 'Госучреждения',
            'Здания государственных органов', 'Административные здания/Государственные учреждения',
            1, 1
        );

        // Подтипы жилых зданий
        $this->buildingTypes[21] = new BuildingType(
            21, 'RES_APARTMENT', 'Многоквартирные дома', 'МКД',
            'Многоквартирные жилые дома', 'Жилые здания/Многоквартирные дома',
            2, 1
        );

        $this->buildingTypes[22] = new BuildingType(
            22, 'RES_HOUSE', 'Индивидуальные дома', 'ИЖС',
            'Индивидуальные жилые дома', 'Жилые здания/Индивидуальные дома',
            2, 1
        );

        // Подтипы промышленных зданий
        $this->buildingTypes[31] = new BuildingType(
            31, 'IND_FACTORY', 'Производственные цеха', 'Цеха',
            'Здания для производственных цехов', 'Промышленные здания/Производственные цеха',
            3, 1
        );

        $this->buildingTypes[32] = new BuildingType(
            32, 'IND_WAREHOUSE', 'Складские помещения', 'Склады',
            'Здания для хранения товаров', 'Промышленные здания/Складские помещения',
            3, 1
        );

        $this->buildingTypes[33] = new BuildingType(
            33, 'IND_WORKSHOP', 'Мастерские', 'Мастерские',
            'Здания для ремонтных работ', 'Промышленные здания/Мастерские',
            3, 1
        );

        // Подтипы коммерческих зданий
        $this->buildingTypes[41] = new BuildingType(
            41, 'COMM_RETAIL', 'Торговые центры', 'ТЦ',
            'Здания для розничной торговли', 'Коммерческие здания/Торговые центры',
            4, 1
        );

        $this->buildingTypes[42] = new BuildingType(
            42, 'COMM_RESTAURANT', 'Рестораны и кафе', 'Рестораны',
            'Здания общественного питания', 'Коммерческие здания/Рестораны и кафе',
            4, 1
        );
    }

    /**
     * Инициализация материалов зданий
     */
    private function initializeBuildingMaterials(): void
    {
        // Основные категории материалов
        $this->buildingMaterials[1] = new BuildingMaterial(
            1, 'CONCRETE', 'Бетон', 'Бетон',
            'Бетонные конструкции', 'Бетон'
        );

        $this->buildingMaterials[2] = new BuildingMaterial(
            2, 'BRICK', 'Кирпич', 'Кирпич',
            'Кирпичные конструкции', 'Кирпич'
        );

        $this->buildingMaterials[3] = new BuildingMaterial(
            3, 'METAL', 'Металл', 'Металл',
            'Металлические конструкции', 'Металл'
        );

        $this->buildingMaterials[4] = new BuildingMaterial(
            4, 'WOOD', 'Дерево', 'Дерево',
            'Деревянные конструкции', 'Дерево'
        );

        $this->buildingMaterials[5] = new BuildingMaterial(
            5, 'STONE', 'Камень', 'Камень',
            'Каменные конструкции', 'Камень'
        );

        $this->buildingMaterials[6] = new BuildingMaterial(
            6, 'GLASS', 'Стекло', 'Стекло',
            'Стеклянные конструкции', 'Стекло'
        );

        // Комбинированные материалы
        $this->buildingMaterials[11] = new BuildingMaterial(
            11, 'CONCRETE_BRICK', 'Бетон + Кирпич', 'Бетон+Кирпич',
            'Комбинированные бетонно-кирпичные конструкции', 'Бетон/Бетон + Кирпич',
            1, 1
        );

        $this->buildingMaterials[12] = new BuildingMaterial(
            12, 'METAL_GLASS', 'Металл + Стекло', 'Металл+Стекло',
            'Металлические конструкции со стеклянными элементами', 'Металл/Металл + Стекло',
            3, 1
        );
    }

    /**
     * Получить тип здания по ID
     */
    public function getBuildingTypeById(int $id): ?BuildingType
    {
        return $this->buildingTypes[$id] ?? null;
    }

    /**
     * Получить тип здания по коду
     */
    public function getBuildingTypeByCode(string $code): ?BuildingType
    {
        foreach ($this->buildingTypes as $type) {
            if ($type->getKlsCode() === $code) {
                return $type;
            }
        }
        return null;
    }

    /**
     * Получить материал здания по ID
     */
    public function getBuildingMaterialById(int $id): ?BuildingMaterial
    {
        return $this->buildingMaterials[$id] ?? null;
    }

    /**
     * Получить материал здания по коду
     */
    public function getBuildingMaterialByCode(string $code): ?BuildingMaterial
    {
        foreach ($this->buildingMaterials as $material) {
            if ($material->getKlsCode() === $code) {
                return $material;
            }
        }
        return null;
    }

    /**
     * Получить все типы зданий
     */
    public function getAllBuildingTypes(): array
    {
        return $this->buildingTypes;
    }

    /**
     * Получить все материалы зданий
     */
    public function getAllBuildingMaterials(): array
    {
        return $this->buildingMaterials;
    }

    /**
     * Получить типы зданий по родительскому ID
     */
    public function getBuildingTypesByParentId(?int $parentId = null): array
    {
        return array_filter($this->buildingTypes, function($type) use ($parentId) {
            return $type->getParentId() === $parentId;
        });
    }

    /**
     * Получить материалы зданий по родительскому ID
     */
    public function getBuildingMaterialsByParentId(?int $parentId = null): array
    {
        return array_filter($this->buildingMaterials, function($material) use ($parentId) {
            return $material->getParentId() === $parentId;
        });
    }
}
