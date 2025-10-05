# Complex Object Comparison - Project Structure

This project has been refactored to use proper PHP namespaces and PSR-4 autoloading.

## Project Structure

```
src/
├── Models/                    # Domain entities
│   ├── EconomicIndicators.php # Economic performance indicators
│   ├── Address.php           # Address value object
│   ├── Building.php          # Building entity
│   ├── Employee.php          # Employee entity
│   ├── Department.php        # Department entity
│   ├── Company.php           # Company entity
│   ├── BusinessLine.php      # Business line entity
│   └── Holding.php           # Root holding entity
├── Services/                 # Business logic services
│   └── HoldingComparisonService.php
└── ValueObjects/             # Value objects
    └── ComparisonResult.php
```

## Installation

1. Install dependencies:
```bash
composer install
```

2. Run the example:
```bash
php examples/usage_example.php
```

## Namespace Structure

All classes are organized under the `ComplexObjectComparison` namespace:

- `ComplexObjectComparison\Models\*` - Domain entities
- `ComplexObjectComparison\Services\*` - Business services
- `ComplexObjectComparison\ValueObjects\*` - Value objects

## Usage Example

```php
<?php

use ComplexObjectComparison\Models\Holding;
use ComplexObjectComparison\Models\EconomicIndicators;
use ComplexObjectComparison\Services\HoldingComparisonService;
use DateTime;

$holding = new Holding(
    'HOLD-001',
    'My Company',
    new EconomicIndicators(1000000, 150000, 500, new DateTime())
);

$service = new HoldingComparisonService();
// ... use the service
```

## Development

- PHP 8.0+ required
- PSR-4 autoloading configured
- PHPUnit for testing (configured but not yet implemented)
