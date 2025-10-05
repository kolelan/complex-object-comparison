# Система классификаторов

## Обзор

Система классификаторов предназначена для организации иерархических справочников в проекте. Основные компоненты:

- **Classifier** - базовый класс для всех классификаторов
- **BuildingType** - классификатор типов зданий и сооружений
- **BuildingMaterial** - классификатор материалов зданий
- **ClassifierService** - сервис для управления классификаторами

## Структура базы данных

### Таблица `classifiers`

| Поле | Тип | Описание |
|------|-----|----------|
| `kls_id` | SERIAL PRIMARY KEY | Уникальный идентификатор |
| `kls_code` | VARCHAR(50) | Код классификатора |
| `kls_namef` | VARCHAR(255) | Полное название |
| `kls_names` | VARCHAR(100) | Краткое название |
| `kls_note` | TEXT | Примечание |
| `kls_rubrica` | TEXT | Иерархия (путь в дереве) |
| `qual_id` | INTEGER | Идентификатор квалификатора |
| `parent_id` | INTEGER | ID родительского элемента |
| `level` | INTEGER | Уровень в иерархии |
| `is_active` | BOOLEAN | Активность |
| `created_at` | TIMESTAMP | Дата создания |
| `updated_at` | TIMESTAMP | Дата обновления |

### Таблица `qualifiers`

| Поле | Тип | Описание |
|------|-----|----------|
| `qual_id` | SERIAL PRIMARY KEY | Уникальный идентификатор |
| `qual_code` | VARCHAR(50) | Код квалификатора |
| `qual_name` | VARCHAR(255) | Название квалификатора |
| `qual_description` | TEXT | Описание |
| `is_active` | BOOLEAN | Активность |
| `created_at` | TIMESTAMP | Дата создания |
| `updated_at` | TIMESTAMP | Дата обновления |

## Иерархия типов зданий

### Корневые категории (уровень 0)

1. **Административные здания** (`ADMIN`)
   - Офисные здания (`ADMIN_OFFICE`)
   - Государственные учреждения (`ADMIN_GOV`)

2. **Жилые здания** (`RESIDENTIAL`)
   - Многоквартирные дома (`RES_APARTMENT`)
   - Индивидуальные дома (`RES_HOUSE`)

3. **Промышленные здания** (`INDUSTRIAL`)
   - Производственные цеха (`IND_FACTORY`)
   - Складские помещения (`IND_WAREHOUSE`)
   - Мастерские (`IND_WORKSHOP`)

4. **Коммерческие здания** (`COMMERCIAL`)
   - Торговые центры (`COMM_RETAIL`)
   - Рестораны и кафе (`COMM_RESTAURANT`)

## Иерархия материалов зданий

### Основные материалы (уровень 0)

1. **Бетон** (`CONCRETE`)
   - Бетон + Кирпич (`CONCRETE_BRICK`)

2. **Кирпич** (`BRICK`)

3. **Металл** (`METAL`)
   - Металл + Стекло (`METAL_GLASS`)

4. **Дерево** (`WOOD`)

5. **Камень** (`STONE`)

6. **Стекло** (`GLASS`)

## Использование

### Создание здания с типом и материалом

```php
use ComplexObjectComparison\Services\ClassifierService;
use ComplexObjectComparison\Models\Building;
use ComplexObjectComparison\Models\Address;

$classifierService = new ClassifierService();

// Получение типа и материала
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
$concreteMaterial = $classifierService->getBuildingMaterialByCode('CONCRETE');

// Создание здания
$address = new Address('Москва', 'Тверская улица', 'д. 1');
$building = new Building(
    'Офисный центр',
    $address,
    1000.0,
    $officeType,
    $concreteMaterial
);
```

### Поиск по классификаторам

```php
// Поиск по коду
$type = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');

// Поиск по ID
$material = $classifierService->getBuildingMaterialById(101);

// Получение всех типов определенной категории
$rootTypes = $classifierService->getBuildingTypesByParentId(null);
$subTypes = $classifierService->getBuildingTypesByParentId(1); // Административные
```

### Проверка иерархии

```php
$officeType = $classifierService->getBuildingTypeByCode('ADMIN_OFFICE');
$adminType = $classifierService->getBuildingTypeByCode('ADMIN');

// Проверка, является ли офисное здание подтипом административного
if ($officeType->isSubtypeOf($adminType)) {
    echo "Офисное здание является подтипом административного";
}
```

## Миграция базы данных

Для создания таблиц и заполнения данными выполните:

```bash
psql -d your_database -f database/migrations/001_create_classifiers_table.sql
```

## Представления

### `classifier_hierarchy`

Представление для удобного просмотра иерархии классификаторов:

```sql
SELECT * FROM classifier_hierarchy 
WHERE qual_name = 'Типы зданий и сооружений'
ORDER BY level, kls_namef;
```

## Расширение системы

Для добавления новых классификаторов:

1. Создайте новый класс, наследующий от `Classifier`
2. Определите константу `QUALIFIER_ID`
3. Добавьте данные в таблицу `qualifiers`
4. Заполните таблицу `classifiers` соответствующими записями
5. Обновите `ClassifierService` для работы с новым классификатором

## Примеры

См. файлы:
- `examples/building_with_classifiers_example.php` - подробный пример использования
- `examples/usage_example.php` - обновленный базовый пример
