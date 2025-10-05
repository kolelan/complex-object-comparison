<?php

namespace ComplexObjectComparison\Services;

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\ValueObjects\ComparisonResult;

/**
 * Сервис для сравнения объектов на основе JSON-представления
 */
class JsonComparisonService
{
    private array $comparisonRules = [];
    private array $ignoreFields = ['created_at', 'updated_at'];

    public function __construct()
    {
        $this->initializeDefaultRules();
    }

    /**
     * Инициализация правил сравнения по умолчанию
     */
    private function initializeDefaultRules(): void
    {
        $this->comparisonRules = [
            'exact_match' => [
                'id', 'tax_id', 'kls_id', 'qual_id'
            ],
            'normalized_match' => [
                'name', 'kls_namef', 'kls_names', 'city', 'street'
            ],
            'numeric_tolerance' => [
                'revenue' => 0.01,
                'profit' => 0.01,
                'area' => 0.1,
                'employees_count' => 0
            ],
            'date_tolerance' => [
                'report_date' => 1 // дни
            ]
        ];
    }

    /**
     * Сравнение двух объектов на основе их JSON-представления
     */
    public function compareObjects($object1, $object2): ComparisonResult
    {
        $result = new ComparisonResult();
        
        $json1 = json_decode($object1->__toString(), true);
        $json2 = json_decode($object2->__toString(), true);

        $this->compareJsonStructures($json1, $json2, '', $result);

        return $result;
    }

    /**
     * Сравнение JSON структур
     */
    private function compareJsonStructures(array $json1, array $json2, string $path, ComparisonResult $result): void
    {
        // Проверка на добавленные поля
        foreach ($json2 as $key => $value) {
            if (!array_key_exists($key, $json1)) {
                $result->addChange("Добавлено поле: {$path}{$key}");
            }
        }

        // Проверка на удаленные поля
        foreach ($json1 as $key => $value) {
            if (!array_key_exists($key, $json2)) {
                $result->addChange("Удалено поле: {$path}{$key}");
            }
        }

        // Проверка изменений в существующих полях
        foreach ($json1 as $key => $value1) {
            if (!array_key_exists($key, $json2)) {
                continue;
            }

            $value2 = $json2[$key];
            $currentPath = $path ? "{$path}{$key}." : "{$key}.";

            if (is_array($value1) && is_array($value2)) {
                $this->compareJsonStructures($value1, $value2, $currentPath, $result);
            } else {
                $this->compareValues($value1, $value2, $currentPath, $result);
            }
        }
    }

    /**
     * Сравнение значений с учетом правил
     */
    private function compareValues($value1, $value2, string $path, ComparisonResult $result): void
    {
        $fieldName = rtrim($path, '.');
        
        // Пропускаем игнорируемые поля
        if (in_array($fieldName, $this->ignoreFields)) {
            return;
        }

        // Точное совпадение
        if (in_array($fieldName, $this->comparisonRules['exact_match'])) {
            if ($value1 !== $value2) {
                $result->addChange("Изменено поле {$fieldName}: '{$value1}' → '{$value2}'");
            }
            return;
        }

        // Нормализованное сравнение
        if (in_array($fieldName, $this->comparisonRules['normalized_match'])) {
            $normalized1 = mb_strtolower(trim($value1));
            $normalized2 = mb_strtolower(trim($value2));
            if ($normalized1 !== $normalized2) {
                $result->addChange("Изменено поле {$fieldName}: '{$value1}' → '{$value2}'");
            }
            return;
        }

        // Числовое сравнение с допуском
        if (isset($this->comparisonRules['numeric_tolerance'][$fieldName])) {
            $tolerance = $this->comparisonRules['numeric_tolerance'][$fieldName];
            if (abs($value1 - $value2) > $tolerance) {
                $result->addChange("Изменено поле {$fieldName}: {$value1} → {$value2}");
            }
            return;
        }

        // Сравнение дат
        if (isset($this->comparisonRules['date_tolerance'][$fieldName])) {
            $date1 = new \DateTime($value1);
            $date2 = new \DateTime($value2);
            $diff = abs($date1->getTimestamp() - $date2->getTimestamp()) / (24 * 3600);
            $tolerance = $this->comparisonRules['date_tolerance'][$fieldName];
            
            if ($diff > $tolerance) {
                $result->addChange("Изменено поле {$fieldName}: {$value1} → {$value2}");
            }
            return;
        }

        // Обычное сравнение
        if ($value1 !== $value2) {
            $result->addChange("Изменено поле {$fieldName}: '{$value1}' → '{$value2}'");
        }
    }

    /**
     * Сравнение холдингов
     */
    public function compareHoldings(Holding $holding1, Holding $holding2): ComparisonResult
    {
        return $this->compareObjects($holding1, $holding2);
    }

    /**
     * Добавление правила сравнения
     */
    public function addComparisonRule(string $type, string $field, $value = null): void
    {
        if (!isset($this->comparisonRules[$type])) {
            $this->comparisonRules[$type] = [];
        }

        if ($value !== null) {
            $this->comparisonRules[$type][$field] = $value;
        } else {
            $this->comparisonRules[$type][] = $field;
        }
    }

    /**
     * Добавление игнорируемого поля
     */
    public function addIgnoreField(string $field): void
    {
        if (!in_array($field, $this->ignoreFields)) {
            $this->ignoreFields[] = $field;
        }
    }

    /**
     * Получение статистики сравнения
     */
    public function getComparisonStats(ComparisonResult $result): array
    {
        $changes = $result->getChanges();
        $stats = [
            'total_changes' => count($changes),
            'changes_by_type' => [],
            'changes_by_field' => [],
            'changes_by_level' => []
        ];

        foreach ($changes as $change) {
            // Анализ типа изменения
            if (str_contains($change, 'Добавлено')) {
                $stats['changes_by_type']['added'] = ($stats['changes_by_type']['added'] ?? 0) + 1;
            } elseif (str_contains($change, 'Удалено')) {
                $stats['changes_by_type']['deleted'] = ($stats['changes_by_type']['deleted'] ?? 0) + 1;
            } else {
                $stats['changes_by_type']['modified'] = ($stats['changes_by_type']['modified'] ?? 0) + 1;
            }

            // Анализ поля
            if (preg_match('/поле ([^:]+):/', $change, $matches)) {
                $field = trim($matches[1]);
                $stats['changes_by_field'][$field] = ($stats['changes_by_field'][$field] ?? 0) + 1;
            }

            // Анализ уровня (количество точек в пути)
            $level = substr_count($change, '.');
            $stats['changes_by_level'][$level] = ($stats['changes_by_level'][$level] ?? 0) + 1;
        }

        return $stats;
    }
}
