<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Repositories;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Result;

abstract class BaseRepository implements RepositoryInterface
{
    protected Connection $connection;
    protected string $tableName;
    protected string $entityClass;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    public function findById(string|int $id): ?object
    {
        $sql = "SELECT * FROM {$this->tableName} WHERE id = ?";
        $result = $this->connection->executeQuery($sql, [$id]);
        $row = $result->fetchAssociative();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function findAll(): array
    {
        $sql = "SELECT * FROM {$this->tableName} ORDER BY created_at DESC";
        $result = $this->connection->executeQuery($sql);
        
        $entities = [];
        while ($row = $result->fetchAssociative()) {
            $entities[] = $this->mapRowToEntity($row);
        }
        
        return $entities;
    }

    public function findBy(array $criteria): array
    {
        $whereClause = $this->buildWhereClause($criteria);
        $sql = "SELECT * FROM {$this->tableName} WHERE {$whereClause} ORDER BY created_at DESC";
        
        $result = $this->connection->executeQuery($sql, array_values($criteria));
        
        $entities = [];
        while ($row = $result->fetchAssociative()) {
            $entities[] = $this->mapRowToEntity($row);
        }
        
        return $entities;
    }

    public function findOneBy(array $criteria): ?object
    {
        $whereClause = $this->buildWhereClause($criteria);
        $sql = "SELECT * FROM {$this->tableName} WHERE {$whereClause} LIMIT 1";
        
        $result = $this->connection->executeQuery($sql, array_values($criteria));
        $row = $result->fetchAssociative();

        return $row ? $this->mapRowToEntity($row) : null;
    }

    public function save(object $entity): bool
    {
        try {
            $data = $this->mapEntityToArray($entity);
            $columns = array_keys($data);
            $placeholders = array_fill(0, count($columns), '?');
            
            $sql = "INSERT INTO {$this->tableName} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
            
            $this->connection->executeStatement($sql, array_values($data));
            return true;
        } catch (Exception $e) {
            throw new \RuntimeException("Failed to save entity: " . $e->getMessage(), 0, $e);
        }
    }

    public function update(object $entity): bool
    {
        try {
            $data = $this->mapEntityToArray($entity);
            $id = $this->getEntityId($entity);
            
            $setClause = [];
            foreach (array_keys($data) as $column) {
                if ($column !== 'id') {
                    $setClause[] = "{$column} = ?";
                }
            }
            
            $sql = "UPDATE {$this->tableName} SET " . implode(', ', $setClause) . " WHERE id = ?";
            $values = array_values($data);
            $values[] = $id;
            
            $this->connection->executeStatement($sql, $values);
            return true;
        } catch (Exception $e) {
            throw new \RuntimeException("Failed to update entity: " . $e->getMessage(), 0, $e);
        }
    }

    public function delete(string|int $id): bool
    {
        try {
            $sql = "DELETE FROM {$this->tableName} WHERE id = ?";
            $this->connection->executeStatement($sql, [$id]);
            return true;
        } catch (Exception $e) {
            throw new \RuntimeException("Failed to delete entity: " . $e->getMessage(), 0, $e);
        }
    }

    public function count(array $criteria = []): int
    {
        if (empty($criteria)) {
            $sql = "SELECT COUNT(*) FROM {$this->tableName}";
            $result = $this->connection->executeQuery($sql);
        } else {
            $whereClause = $this->buildWhereClause($criteria);
            $sql = "SELECT COUNT(*) FROM {$this->tableName} WHERE {$whereClause}";
            $result = $this->connection->executeQuery($sql, array_values($criteria));
        }
        
        return (int) $result->fetchOne();
    }

    public function exists(string|int $id): bool
    {
        $sql = "SELECT 1 FROM {$this->tableName} WHERE id = ? LIMIT 1";
        $result = $this->connection->executeQuery($sql, [$id]);
        return $result->fetchOne() !== false;
    }

    protected function buildWhereClause(array $criteria): string
    {
        if (empty($criteria)) {
            return '1=1';
        }
        
        $conditions = [];
        foreach (array_keys($criteria) as $column) {
            $conditions[] = "{$column} = ?";
        }
        
        return implode(' AND ', $conditions);
    }

    protected function executeQuery(string $sql, array $params = []): Result
    {
        return $this->connection->executeQuery($sql, $params);
    }

    protected function executeStatement(string $sql, array $params = []): int
    {
        return $this->connection->executeStatement($sql, $params);
    }

    /**
     * Map database row to entity object
     */
    abstract protected function mapRowToEntity(array $row): object;

    /**
     * Map entity object to database array
     */
    abstract protected function mapEntityToArray(object $entity): array;

    /**
     * Get entity ID for update/delete operations
     */
    abstract protected function getEntityId(object $entity): string|int;
}
