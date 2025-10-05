<?php

namespace ComplexObjectComparison\Models;

/**
 * Классификатор материалов зданий
 */
class BuildingMaterial extends Classifier
{
    public const QUALIFIER_ID = 2; // Идентификатор квалификатора "Материалы зданий"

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
}
