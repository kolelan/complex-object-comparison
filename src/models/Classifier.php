<?php

namespace ComplexObjectComparison\Models;

/**
 * Базовый класс для иерархических классификаторов
 */
abstract class Classifier
{
    private int $klsId;
    private string $klsCode;
    private string $klsNamef; // Полное название
    private string $klsNames; // Краткое название
    private ?string $klsNote;
    private ?string $klsRubrica; // Иерархия (путь в дереве)
    private int $qualId; // Идентификатор квалификатора
    private ?int $parentId; // ID родительского элемента
    private int $level; // Уровень в иерархии
    private bool $isActive;
    private \DateTime $createdAt;
    private ?\DateTime $updatedAt;

    public function __construct(
        int $klsId,
        string $klsCode,
        string $klsNamef,
        string $klsNames,
        int $qualId,
        ?string $klsNote = null,
        ?string $klsRubrica = null,
        ?int $parentId = null,
        int $level = 0,
        bool $isActive = true
    ) {
        $this->klsId = $klsId;
        $this->klsCode = $klsCode;
        $this->klsNamef = $klsNamef;
        $this->klsNames = $klsNames;
        $this->klsNote = $klsNote;
        $this->klsRubrica = $klsRubrica;
        $this->qualId = $qualId;
        $this->parentId = $parentId;
        $this->level = $level;
        $this->isActive = $isActive;
        $this->createdAt = new \DateTime();
        $this->updatedAt = null;
    }

    // Getters
    public function getKlsId(): int { return $this->klsId; }
    public function getKlsCode(): string { return $this->klsCode; }
    public function getKlsNamef(): string { return $this->klsNamef; }
    public function getKlsNames(): string { return $this->klsNames; }
    public function getKlsNote(): ?string { return $this->klsNote; }
    public function getKlsRubrica(): ?string { return $this->klsRubrica; }
    public function getQualId(): int { return $this->qualId; }
    public function getParentId(): ?int { return $this->parentId; }
    public function getLevel(): int { return $this->level; }
    public function isActive(): bool { return $this->isActive; }
    public function getCreatedAt(): \DateTime { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTime { return $this->updatedAt; }

    // Setters
    public function setKlsNamef(string $klsNamef): void { $this->klsNamef = $klsNamef; }
    public function setKlsNames(string $klsNames): void { $this->klsNames = $klsNames; }
    public function setKlsNote(?string $klsNote): void { $this->klsNote = $klsNote; }
    public function setKlsRubrica(?string $klsRubrica): void { $this->klsRubrica = $klsRubrica; }
    public function setParentId(?int $parentId): void { $this->parentId = $parentId; }
    public function setLevel(int $level): void { $this->level = $level; }
    public function setIsActive(bool $isActive): void { $this->isActive = $isActive; }
    public function setUpdatedAt(?\DateTime $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function equals(Classifier $other): bool
    {
        return $this->klsId === $other->klsId && $this->qualId === $other->qualId;
    }

    public function __toString(): string
    {
        return json_encode([
            'kls_id' => $this->klsId,
            'kls_code' => $this->klsCode,
            'kls_namef' => $this->klsNamef,
            'kls_names' => $this->klsNames,
            'kls_note' => $this->klsNote,
            'kls_rubrica' => $this->klsRubrica,
            'qual_id' => $this->qualId,
            'parent_id' => $this->parentId,
            'level' => $this->level,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
            'name_normalized' => mb_strtolower(trim($this->klsNamef)),
            'code_normalized' => mb_strtolower(trim($this->klsCode))
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
