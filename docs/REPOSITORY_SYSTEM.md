# Repository System Documentation

## Overview

The repository system provides a clean abstraction layer for database operations, enabling full CRUD operations on all domain models with proper object mapping and relationship handling.

## Architecture

### Repository Pattern Implementation

- **RepositoryInterface** - Base interface for all repositories
- **BaseRepository** - Abstract base class with common CRUD operations
- **Specific Repositories** - Implementations for each domain model
- **RepositoryFactory** - Factory for creating repository instances
- **HoldingFactory** - Factory for creating complex objects from arrays

### Domain Models with Repositories

1. **Holding** - Root aggregate with business lines
2. **BusinessLine** - Contains companies
3. **Company** - Contains departments
4. **Department** - Contains employees and references building
5. **Employee** - Individual employee with performance metrics
6. **Building** - Physical building with type and material
7. **Address** - Building location information

## Database Schema

### Core Tables

```sql
-- Hierarchical structure
holdings (id, name, revenue, profit, employees_count, report_date)
├── business_lines (id, holding_id, name, revenue, profit, employees_count, report_date)
    ├── companies (tax_id, business_line_id, name, revenue, profit, employees_count, report_date)
        ├── departments (id, company_id, building_id, name)
            └── employees (id, department_id, name, position, revenue, profit, employees_count, report_date)

-- Supporting tables
addresses (id, city, street, building)
buildings (id, name, address_id, type_id, material_id, area)
classifiers (kls_id, kls_code, kls_namef, kls_names, qual_id, parent_id, level)
```

### Key Features

- **Foreign Key Constraints** - Maintains referential integrity
- **Cascade Deletes** - Proper cleanup when parent records are deleted
- **Indexes** - Optimized for common query patterns
- **Triggers** - Automatic timestamp updates
- **Views** - Pre-built queries for common operations
- **Check Constraints** - Data validation at database level

## Repository Interfaces

### RepositoryInterface

```php
interface RepositoryInterface
{
    public function findById(string|int $id): ?object;
    public function findAll(): array;
    public function findBy(array $criteria): array;
    public function findOneBy(array $criteria): ?object;
    public function save(object $entity): bool;
    public function update(object $entity): bool;
    public function delete(string|int $id): bool;
    public function count(array $criteria = []): int;
    public function exists(string|int $id): bool;
}
```

### HoldingRepositoryInterface

```php
interface HoldingRepositoryInterface extends RepositoryInterface
{
    public function findByIdWithRelations(string $id): ?Holding;
    public function findAllWithBusinessLines(): array;
    public function findByDateRange(DateTime $from, DateTime $to): array;
    public function findByRevenueRange(float $minRevenue, float $maxRevenue): array;
    public function findActive(): array;
    public function getStatistics(): array;
    public function updateIndicators(string $id, float $revenue, float $profit, int $employeesCount, DateTime $reportDate): bool;
}
```

## Repository Implementations

### BaseRepository

Provides common CRUD operations:

- **Query Building** - Dynamic WHERE clause construction
- **Entity Mapping** - Row to object conversion
- **Array Mapping** - Object to database array conversion
- **Error Handling** - Consistent exception handling
- **Connection Management** - Database connection abstraction

### Specific Repositories

Each repository extends BaseRepository and implements:

- **Entity-specific queries** - Custom finder methods
- **Relationship loading** - Eager/lazy loading of related entities
- **Business logic** - Domain-specific operations
- **Data validation** - Input validation and sanitization

## Usage Examples

### Basic CRUD Operations

```php
// Get repository factory
$repositoryFactory = $databaseService->getRepositoryFactory();

// Find holding by ID
$holding = $repositoryFactory->getExportHoldingRepository()->findById('HOLD-001');

// Find all active holdings
$activeHoldings = $repositoryFactory->getExportHoldingRepository()->findActive();

// Find holdings by criteria
$holdings = $repositoryFactory->getExportHoldingRepository()->findBy([
    'is_active' => true,
    'revenue' => ['>', 1000000]
]);

// Save new holding
$newHolding = new Holding('HOLD-002', 'New Holding', $indicators);
$repositoryFactory->getExportHoldingRepository()->save($newHolding);

// Update holding
$holding->updateIndicators($newIndicators);
$repositoryFactory->getExportHoldingRepository()->update($holding);

// Delete holding
$repositoryFactory->getExportHoldingRepository()->delete('HOLD-002');
```

### Complex Queries

```php
// Find holdings with all relationships
$holdings = $repositoryFactory->getExportHoldingRepository()->findAllWithBusinessLines();

// Find by date range
$recentHoldings = $repositoryFactory->getExportHoldingRepository()->findByDateRange(
    new DateTime('2024-01-01'),
    new DateTime('2024-12-31')
);

// Find by revenue range
$highRevenueHoldings = $repositoryFactory->getExportHoldingRepository()->findByRevenueRange(
    5000000,
    50000000
);

// Get statistics
$stats = $repositoryFactory->getExportHoldingRepository()->getStatistics();
```

### Relationship Navigation

```php
// Load holding with all relationships
$holding = $repositoryFactory->getExportHoldingRepository()->findByIdWithRelations('HOLD-001');

// Navigate relationships
foreach ($holding->getBusinessLines() as $businessLine) {
    foreach ($businessLine->getCompanies() as $company) {
        foreach ($company->getDepartments() as $department) {
            foreach ($department->getEmployees() as $employee) {
                echo $employee->getName() . "\n";
            }
        }
    }
}
```

## Factory Pattern

### HoldingFactory

Creates complex objects from arrays or provides sample data:

```php
$factory = new HoldingFactory($classifierService);

// Create from array
$holding = $factory->createFromArray($data);

// Create sample holding
$sampleHolding = $factory->createSampleHolding();
```

### Object Creation Flow

1. **Parse input data** - Validate and sanitize
2. **Create base objects** - EconomicIndicators, Address, etc.
3. **Create classifiers** - BuildingType, BuildingMaterial
4. **Build relationships** - Connect parent-child entities
5. **Validate integrity** - Ensure all required relationships exist

## Database Operations

### Transaction Management

```php
$connection->beginTransaction();
try {
    $repositoryFactory->getExportHoldingRepository()->save($holding);
    $repositoryFactory->getExportBusinessLineRepository()->save($businessLine);
    $connection->commit();
} catch (Exception $e) {
    $connection->rollBack();
    throw $e;
}
```

### Batch Operations

```php
// Batch insert
$holdings = [$holding1, $holding2, $holding3];
foreach ($holdings as $holding) {
    $repositoryFactory->getExportHoldingRepository()->save($holding);
}
```

### Performance Optimization

- **Lazy Loading** - Load relationships only when needed
- **Eager Loading** - Load all relationships in single query
- **Query Optimization** - Use indexes and proper WHERE clauses
- **Connection Pooling** - Reuse database connections

## Error Handling

### Exception Types

- **InvalidArgumentException** - Invalid input data
- **RuntimeException** - Database operation failures
- **NotFoundException** - Entity not found
- **ConstraintViolationException** - Database constraint violations

### Error Recovery

```php
try {
    $holding = $repository->findById($id);
} catch (NotFoundException $e) {
    // Handle not found
    $holding = $factory->createSampleHolding();
} catch (RuntimeException $e) {
    // Handle database error
    $logger->error('Database operation failed', ['error' => $e->getMessage()]);
    throw $e;
}
```

## Testing

### Unit Tests

```php
// Mock repository for testing
$mockRepository = $this->createMock(HoldingRepositoryInterface::class);
$mockRepository->method('findById')->willReturn($sampleHolding);

// Test business logic
$comparisonService = new HoldingComparisonService();
$result = $comparisonService->compareAndUpdate($holding1, $holding2);
```

### Integration Tests

```php
// Test with real database
$databaseService = new DatabaseService();
$repositoryFactory = $databaseService->getRepositoryFactory();

// Test full workflow
$holding = $repositoryFactory->getExportHoldingRepository()->findById('HOLD-001');
$result = $comparisonService->compareAndUpdate($holding, $newHolding);
```

## Migration Strategy

### Database Migrations

1. **001_create_classifiers_table.sql** - Classifier system
2. **002_create_application_tables.sql** - Core domain tables
3. **003_insert_test_data.sql** - Sample data for testing

### Migration Execution

```bash
# Run migrations
docker-compose exec php-console psql -h export-db -U export_user -d export_db -f /migrations/001_create_classifiers_table.sql
docker-compose exec php-console psql -h export-db -U export_user -d export_db -f /migrations/002_create_application_tables.sql
docker-compose exec php-console psql -h export-db -U export_user -d export_db -f /migrations/003_insert_test_data.sql
```

## Best Practices

### Repository Design

1. **Single Responsibility** - One repository per aggregate root
2. **Interface Segregation** - Specific interfaces for different operations
3. **Dependency Injection** - Inject dependencies through constructor
4. **Error Handling** - Consistent exception handling
5. **Performance** - Optimize queries and use appropriate loading strategies

### Data Access Patterns

1. **Repository Pattern** - Abstract data access
2. **Unit of Work** - Manage transactions
3. **Lazy Loading** - Load relationships on demand
4. **Caching** - Cache frequently accessed data
5. **Connection Management** - Proper connection lifecycle

### Security Considerations

1. **SQL Injection Prevention** - Use parameterized queries
2. **Input Validation** - Validate all input data
3. **Access Control** - Implement proper authorization
4. **Audit Logging** - Log all data modifications
5. **Data Encryption** - Encrypt sensitive data

## Performance Monitoring

### Metrics to Track

- **Query Execution Time** - Monitor slow queries
- **Connection Pool Usage** - Track connection utilization
- **Cache Hit Rates** - Monitor cache effectiveness
- **Memory Usage** - Track memory consumption
- **Error Rates** - Monitor failure rates

### Optimization Strategies

1. **Index Optimization** - Add indexes for common queries
2. **Query Optimization** - Rewrite inefficient queries
3. **Connection Pooling** - Optimize connection management
4. **Caching** - Implement appropriate caching strategies
5. **Batch Operations** - Use batch operations for bulk data

## Troubleshooting

### Common Issues

1. **Connection Timeouts** - Check database connectivity
2. **Memory Issues** - Monitor memory usage and optimize queries
3. **Performance Problems** - Analyze slow queries and add indexes
4. **Data Integrity** - Verify foreign key constraints
5. **Transaction Deadlocks** - Optimize transaction scope

### Debugging Tools

- **Query Logging** - Enable database query logging
- **Performance Profiling** - Use profiling tools
- **Error Logging** - Comprehensive error logging
- **Health Checks** - Regular health monitoring
- **Metrics Collection** - Collect performance metrics
