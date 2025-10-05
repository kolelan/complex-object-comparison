<?php

namespace ComplexObjectComparison\ValueObjects;

/**
 * Результат сравнения
 */
class ComparisonResult
{
    private array $changes = [];

    public function addChange(string $change): void
    {
        $this->changes[] = $change;
    }

    public function getChanges(): array
    {
        return $this->changes;
    }

    public function hasChanges(): bool
    {
        return !empty($this->changes);
    }

    public function __toString(): string
    {
        return json_encode([
            'changes' => $this->changes,
            'changes_count' => count($this->changes),
            'has_changes' => $this->hasChanges(),
            'summary' => [
                'total_changes' => count($this->changes),
                'changes_by_type' => $this->getChangesByType()
            ]
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    private function getChangesByType(): array
    {
        $types = [];
        foreach ($this->changes as $change) {
            $type = 'other';
            if (str_contains($change, 'добавлен')) {
                $type = 'added';
            } elseif (str_contains($change, 'обновлен')) {
                $type = 'updated';
            } elseif (str_contains($change, 'удален')) {
                $type = 'deleted';
            }
            $types[$type] = ($types[$type] ?? 0) + 1;
        }
        return $types;
    }
}
