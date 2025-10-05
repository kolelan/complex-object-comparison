# Система сравнения объектов на основе JSON

## Обзор

Система JSON-сравнения позволяет анализировать изменения в сложных объектах путем сравнения их JSON-представлений. Это дополняет традиционные методы сравнения, предоставляя детальный анализ изменений на уровне полей и значений.

## Компоненты системы

### 1. __toString() методы в моделях

Все модели теперь имеют метод `__toString()`, который возвращает JSON с важными характеристиками объекта:

#### EconomicIndicators
```json
{
    "revenue": 1000000,
    "profit": 150000,
    "employees_count": 500,
    "report_date": "2024-01-15",
    "profit_margin": 15.0,
    "revenue_per_employee": 2000.0
}
```

#### Address
```json
{
    "city": "Москва",
    "street": "Тверская улица",
    "building": "д. 1",
    "full_address": "Москва, Тверская улица, д. 1",
    "city_normalized": "москва",
    "street_normalized": "тверская улица"
}
```

#### Building
```json
{
    "name": "Офисный центр",
    "area": 2500.0,
    "address": { /* Address JSON */ },
    "type": {
        "id": 11,
        "code": "ADMIN_OFFICE",
        "name": "Офисные здания",
        "short_name": "Офисы",
        "hierarchy": "Административные здания/Офисные здания"
    },
    "material": { /* Material JSON */ },
    "full_description": "Офисный центр (Офисные здания, Бетон, 2500.00 м²)"
}
```

#### Employee
```json
{
    "id": "EMP-001",
    "name": "Иван Петров",
    "position": "Senior Developer",
    "performance": { /* EconomicIndicators JSON */ },
    "name_normalized": "иван петров",
    "position_normalized": "senior developer"
}
```

#### Department
```json
{
    "name": "Разработка",
    "building": { /* Building JSON */ },
    "employees": [ /* Array of Employee JSONs */ ],
    "employees_count": 1,
    "name_normalized": "разработка"
}
```

#### Company
```json
{
    "tax_id": "1234567890",
    "name": "ТехноСофт",
    "indicators": { /* EconomicIndicators JSON */ },
    "departments": [ /* Array of Department JSONs */ ],
    "departments_count": 1,
    "name_normalized": "технософт",
    "tax_id_normalized": "1234567890"
}
```

#### BusinessLine
```json
{
    "name": "IT решения",
    "indicators": { /* EconomicIndicators JSON */ },
    "companies": [ /* Array of Company JSONs */ ],
    "companies_count": 1,
    "name_normalized": "it решения"
}
```

#### Holding
```json
{
    "id": "HOLD-001",
    "name": "ТехноХолдинг",
    "indicators": { /* EconomicIndicators JSON */ },
    "business_lines": [ /* Array of BusinessLine JSONs */ ],
    "business_lines_count": 1,
    "name_normalized": "технохолдинг",
    "id_normalized": "hold-001"
}
```

### 2. JsonComparisonService

Сервис для сравнения объектов на основе их JSON-представления.

#### Основные возможности:

- **Глубокое сравнение** - рекурсивное сравнение вложенных структур
- **Настраиваемые правила** - различные типы сравнения для разных полей
- **Толерантность** - поддержка числовых и временных допусков
- **Статистика** - детальная аналитика изменений

#### Типы правил сравнения:

1. **exact_match** - точное совпадение (ID, коды)
2. **normalized_match** - нормализованное сравнение (названия)
3. **numeric_tolerance** - числовое сравнение с допуском
4. **date_tolerance** - сравнение дат с допуском

#### Пример использования:

```php
$jsonComparisonService = new JsonComparisonService();

// Сравнение холдингов
$result = $jsonComparisonService->compareHoldings($holding1, $holding2);

// Сравнение любых объектов
$result = $jsonComparisonService->compareObjects($object1, $object2);

// Настройка правил
$jsonComparisonService->addComparisonRule('numeric_tolerance', 'area', 100.0);
$jsonComparisonService->addIgnoreField('full_description');

// Получение статистики
$stats = $jsonComparisonService->getComparisonStats($result);
```

### 3. ComparisonResult

Расширенный результат сравнения с JSON-представлением:

```json
{
    "changes": [
        "Изменено поле name: 'ТехноХолдинг' → 'ТехноХолдинг Обновленный'",
        "Изменено поле revenue: 1000000 → 1200000"
    ],
    "changes_count": 2,
    "has_changes": true,
    "summary": {
        "total_changes": 2,
        "changes_by_type": {
            "modified": 2
        }
    }
}
```

## Преимущества JSON-сравнения

### 1. Детальность
- Анализ изменений на уровне отдельных полей
- Выявление скрытых изменений в вложенных объектах
- Подсчет статистики по типам изменений

### 2. Гибкость
- Настраиваемые правила сравнения
- Поддержка различных типов данных
- Возможность игнорирования определенных полей

### 3. Аналитика
- Группировка изменений по типам
- Анализ изменений по полям
- Статистика по уровням вложенности

### 4. Совместимость
- Работает с любыми объектами, имеющими `__toString()`
- Дополняет традиционные методы сравнения
- Легко интегрируется в существующий код

## Сравнение с традиционными методами

| Аспект | JSON-сравнение | Традиционное сравнение |
|--------|----------------|------------------------|
| **Фокус** | Детали полей | Бизнес-логика |
| **Глубина** | Все уровни | Выборочно |
| **Настройка** | Гибкая | Фиксированная |
| **Производительность** | Средняя | Высокая |
| **Читаемость** | Детальная | Краткая |

## Примеры использования

### 1. Аудит изменений
```php
// Сравнение версий объекта
$changes = $jsonComparisonService->compareObjects($oldVersion, $newVersion);
$stats = $jsonComparisonService->getComparisonStats($changes);

if ($stats['changes_by_type']['modified'] > 10) {
    // Много изменений - требует дополнительного внимания
}
```

### 2. Валидация данных
```php
// Проверка соответствия эталону
$differences = $jsonComparisonService->compareObjects($actual, $expected);
if ($differences->hasChanges()) {
    // Данные не соответствуют эталону
}
```

### 3. Мониторинг
```php
// Отслеживание изменений во времени
$changes = $jsonComparisonService->compareObjects($previousState, $currentState);
logChanges($changes->getChanges());
```

## Настройка и расширение

### Добавление новых правил:
```php
$service->addComparisonRule('custom_rule', 'field_name', $tolerance);
```

### Игнорирование полей:
```php
$service->addIgnoreField('temporary_field');
```

### Создание специализированных сервисов:
```php
class CustomJsonComparisonService extends JsonComparisonService
{
    protected function initializeDefaultRules(): void
    {
        parent::initializeDefaultRules();
        // Добавить специфичные правила
    }
}
```

## Производительность

- **Время выполнения**: O(n) где n - количество полей
- **Память**: O(n) для хранения JSON-представлений
- **Оптимизация**: Кэширование JSON-представлений для часто сравниваемых объектов

## Рекомендации

1. **Используйте для детального анализа** - когда нужна информация о всех изменениях
2. **Комбинируйте с традиционными методами** - для полной картины
3. **Настройте правила** - под конкретные требования проекта
4. **Мониторьте производительность** - для больших объектов
5. **Логируйте результаты** - для аудита и отладки
