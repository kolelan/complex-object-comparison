<?php

namespace ComplexObjectComparison\Models;

/**
 * Классификатор типов зданий и сооружений
 */
class BuildingType extends Classifier
{
    public const QUALIFIER_ID = 1; // Идентификатор квалификатора "Типы зданий и сооружений"

    public function __construct(
        int $klsId,
        string $klsCode,
        string $klsNamef,
        string $klsNames,
        ?string $klsNote = null,
        ?string $klsRubrica = null,
        ?int $parentId = null,
        int $level = 0,
        bool $isActive = true
    ) {
        parent::__construct(
            $klsId,
            $klsCode,
            $klsNamef,
            $klsNames,
            self::QUALIFIER_ID,
            $klsNote,
            $klsRubrica,
            $parentId,
            $level,
            $isActive
        );
    }

    /**
     * Получить полный путь в иерархии
     */
    public function getFullPath(): string
    {
        return $this->getKlsRubrica() ?? $this->getKlsNamef();
    }

    /**
     * Проверить, является ли тип подтипом другого
     */
    public function isSubtypeOf(BuildingType $parentType): bool
    {
        $rubrica = $this->getKlsRubrica();
        if ($rubrica === null) {
            return false;
        }
        
        return str_starts_with($rubrica, $parentType->getKlsRubrica() . '/');
    }
}
