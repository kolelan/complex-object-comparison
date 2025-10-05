-- Создание таблицы классификаторов
CREATE TABLE IF NOT EXISTS classifiers (
    kls_id SERIAL PRIMARY KEY,
    kls_code VARCHAR(50) NOT NULL UNIQUE,
    kls_namef VARCHAR(255) NOT NULL, -- Полное название
    kls_names VARCHAR(100) NOT NULL, -- Краткое название
    kls_note TEXT, -- Примечание
    kls_rubrica TEXT, -- Иерархия (путь в дереве)
    qual_id INTEGER NOT NULL, -- Идентификатор квалификатора
    parent_id INTEGER REFERENCES classifiers(kls_id), -- Родительский элемент
    level INTEGER NOT NULL DEFAULT 0, -- Уровень в иерархии
    is_active BOOLEAN NOT NULL DEFAULT TRUE, -- Активность
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Индексы для оптимизации
    CONSTRAINT chk_level_positive CHECK (level >= 0),
    CONSTRAINT chk_parent_not_self CHECK (kls_id != parent_id)
);

-- Создание индексов
CREATE INDEX IF NOT EXISTS idx_classifiers_qual_id ON classifiers(qual_id);
CREATE INDEX IF NOT EXISTS idx_classifiers_parent_id ON classifiers(parent_id);
CREATE INDEX IF NOT EXISTS idx_classifiers_code ON classifiers(kls_code);
CREATE INDEX IF NOT EXISTS idx_classifiers_rubrica ON classifiers(kls_rubrica);
CREATE INDEX IF NOT EXISTS idx_classifiers_active ON classifiers(is_active);

-- Создание таблицы квалификаторов
CREATE TABLE IF NOT EXISTS qualifiers (
    qual_id SERIAL PRIMARY KEY,
    qual_code VARCHAR(50) NOT NULL UNIQUE,
    qual_name VARCHAR(255) NOT NULL,
    qual_description TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE
);

-- Вставка базовых квалификаторов
INSERT INTO qualifiers (qual_id, qual_code, qual_name, qual_description) VALUES
(1, 'BUILDING_TYPES', 'Типы зданий и сооружений', 'Классификатор типов зданий и сооружений'),
(2, 'BUILDING_MATERIALS', 'Материалы зданий', 'Классификатор материалов зданий')
ON CONFLICT (qual_id) DO NOTHING;

-- Вставка типов зданий
INSERT INTO classifiers (kls_id, kls_code, kls_namef, kls_names, kls_note, kls_rubrica, qual_id, parent_id, level) VALUES
-- Корневые категории
(1, 'ADMIN', 'Административные здания', 'Админ', 'Здания для административных целей', 'Административные здания', 1, NULL, 0),
(2, 'RESIDENTIAL', 'Жилые здания', 'Жилые', 'Здания для проживания', 'Жилые здания', 1, NULL, 0),
(3, 'INDUSTRIAL', 'Промышленные здания', 'Промышленные', 'Здания для промышленного производства', 'Промышленные здания', 1, NULL, 0),
(4, 'COMMERCIAL', 'Коммерческие здания', 'Коммерческие', 'Здания для коммерческой деятельности', 'Коммерческие здания', 1, NULL, 0),

-- Подтипы административных зданий
(11, 'ADMIN_OFFICE', 'Офисные здания', 'Офисы', 'Здания для офисной работы', 'Административные здания/Офисные здания', 1, 1, 1),
(12, 'ADMIN_GOV', 'Государственные учреждения', 'Госучреждения', 'Здания государственных органов', 'Административные здания/Государственные учреждения', 1, 1, 1),

-- Подтипы жилых зданий
(21, 'RES_APARTMENT', 'Многоквартирные дома', 'МКД', 'Многоквартирные жилые дома', 'Жилые здания/Многоквартирные дома', 1, 2, 1),
(22, 'RES_HOUSE', 'Индивидуальные дома', 'ИЖС', 'Индивидуальные жилые дома', 'Жилые здания/Индивидуальные дома', 1, 2, 1),

-- Подтипы промышленных зданий
(31, 'IND_FACTORY', 'Производственные цеха', 'Цеха', 'Здания для производственных цехов', 'Промышленные здания/Производственные цеха', 1, 3, 1),
(32, 'IND_WAREHOUSE', 'Складские помещения', 'Склады', 'Здания для хранения товаров', 'Промышленные здания/Складские помещения', 1, 3, 1),
(33, 'IND_WORKSHOP', 'Мастерские', 'Мастерские', 'Здания для ремонтных работ', 'Промышленные здания/Мастерские', 1, 3, 1),

-- Подтипы коммерческих зданий
(41, 'COMM_RETAIL', 'Торговые центры', 'ТЦ', 'Здания для розничной торговли', 'Коммерческие здания/Торговые центры', 1, 4, 1),
(42, 'COMM_RESTAURANT', 'Рестораны и кафе', 'Рестораны', 'Здания общественного питания', 'Коммерческие здания/Рестораны и кафе', 1, 4, 1)

ON CONFLICT (kls_id) DO NOTHING;

-- Вставка материалов зданий
INSERT INTO classifiers (kls_id, kls_code, kls_namef, kls_names, kls_note, kls_rubrica, qual_id, parent_id, level) VALUES
-- Основные материалы
(101, 'CONCRETE', 'Бетон', 'Бетон', 'Бетонные конструкции', 'Бетон', 2, NULL, 0),
(102, 'BRICK', 'Кирпич', 'Кирпич', 'Кирпичные конструкции', 'Кирпич', 2, NULL, 0),
(103, 'METAL', 'Металл', 'Металл', 'Металлические конструкции', 'Металл', 2, NULL, 0),
(104, 'WOOD', 'Дерево', 'Дерево', 'Деревянные конструкции', 'Дерево', 2, NULL, 0),
(105, 'STONE', 'Камень', 'Камень', 'Каменные конструкции', 'Камень', 2, NULL, 0),
(106, 'GLASS', 'Стекло', 'Стекло', 'Стеклянные конструкции', 'Стекло', 2, NULL, 0),

-- Комбинированные материалы
(111, 'CONCRETE_BRICK', 'Бетон + Кирпич', 'Бетон+Кирпич', 'Комбинированные бетонно-кирпичные конструкции', 'Бетон/Бетон + Кирпич', 2, 101, 1),
(112, 'METAL_GLASS', 'Металл + Стекло', 'Металл+Стекло', 'Металлические конструкции со стеклянными элементами', 'Металл/Металл + Стекло', 2, 103, 1)

ON CONFLICT (kls_id) DO NOTHING;

-- Создание функции для обновления updated_at
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Создание триггеров для автоматического обновления updated_at
CREATE TRIGGER update_classifiers_updated_at 
    BEFORE UPDATE ON classifiers 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_qualifiers_updated_at 
    BEFORE UPDATE ON qualifiers 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Создание представления для удобного просмотра иерархии
CREATE OR REPLACE VIEW classifier_hierarchy AS
SELECT 
    c.kls_id,
    c.kls_code,
    c.kls_namef,
    c.kls_names,
    c.kls_note,
    c.kls_rubrica,
    c.level,
    c.is_active,
    q.qual_name,
    p.kls_namef as parent_name,
    CASE 
        WHEN c.level = 0 THEN c.kls_namef
        WHEN c.level = 1 THEN p.kls_namef || ' → ' || c.kls_namef
        ELSE c.kls_rubrica
    END as full_path
FROM classifiers c
JOIN qualifiers q ON c.qual_id = q.qual_id
LEFT JOIN classifiers p ON c.parent_id = p.kls_id
WHERE c.is_active = TRUE
ORDER BY c.qual_id, c.level, c.kls_namef;
