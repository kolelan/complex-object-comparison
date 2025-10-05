-- Create application tables for complex object comparison
-- This migration creates all necessary tables for the domain models

-- Create addresses table
CREATE TABLE IF NOT EXISTS addresses (
    id SERIAL PRIMARY KEY,
    city VARCHAR(100) NOT NULL,
    street VARCHAR(255) NOT NULL,
    building VARCHAR(50) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_city_not_empty CHECK (length(trim(city)) > 0),
    CONSTRAINT chk_street_not_empty CHECK (length(trim(street)) > 0),
    CONSTRAINT chk_building_not_empty CHECK (length(trim(building)) > 0)
);

-- Create buildings table
CREATE TABLE IF NOT EXISTS buildings (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address_id INTEGER NOT NULL REFERENCES addresses(id) ON DELETE CASCADE,
    type_id INTEGER NOT NULL REFERENCES classifiers(kls_id),
    material_id INTEGER NOT NULL REFERENCES classifiers(kls_id),
    area DECIMAL(10,2) NOT NULL CHECK (area > 0),
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0)
);

-- Create holdings table
CREATE TABLE IF NOT EXISTS holdings (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    revenue DECIMAL(15,2) NOT NULL CHECK (revenue >= 0),
    profit DECIMAL(15,2) NOT NULL CHECK (profit >= 0),
    employees_count INTEGER NOT NULL CHECK (employees_count >= 0),
    report_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0),
    CONSTRAINT chk_id_not_empty CHECK (length(trim(id)) > 0)
);

-- Create business_lines table
CREATE TABLE IF NOT EXISTS business_lines (
    id SERIAL PRIMARY KEY,
    holding_id VARCHAR(50) NOT NULL REFERENCES holdings(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    revenue DECIMAL(15,2) NOT NULL CHECK (revenue >= 0),
    profit DECIMAL(15,2) NOT NULL CHECK (profit >= 0),
    employees_count INTEGER NOT NULL CHECK (employees_count >= 0),
    report_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0),
    UNIQUE(holding_id, name)
);

-- Create companies table
CREATE TABLE IF NOT EXISTS companies (
    tax_id VARCHAR(20) PRIMARY KEY,
    business_line_id INTEGER NOT NULL REFERENCES business_lines(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    revenue DECIMAL(15,2) NOT NULL CHECK (revenue >= 0),
    profit DECIMAL(15,2) NOT NULL CHECK (profit >= 0),
    employees_count INTEGER NOT NULL CHECK (employees_count >= 0),
    report_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0),
    CONSTRAINT chk_tax_id_not_empty CHECK (length(trim(tax_id)) > 0)
);

-- Create departments table
CREATE TABLE IF NOT EXISTS departments (
    id SERIAL PRIMARY KEY,
    company_id VARCHAR(20) NOT NULL REFERENCES companies(tax_id) ON DELETE CASCADE,
    building_id INTEGER NOT NULL REFERENCES buildings(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0),
    UNIQUE(company_id, name)
);

-- Create employees table
CREATE TABLE IF NOT EXISTS employees (
    id VARCHAR(50) PRIMARY KEY,
    department_id INTEGER NOT NULL REFERENCES departments(id) ON DELETE CASCADE,
    name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    revenue DECIMAL(15,2) NOT NULL CHECK (revenue >= 0),
    profit DECIMAL(15,2) NOT NULL CHECK (profit >= 0),
    employees_count INTEGER NOT NULL CHECK (employees_count >= 0),
    report_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE,
    
    -- Indexes for performance
    CONSTRAINT chk_name_not_empty CHECK (length(trim(name)) > 0),
    CONSTRAINT chk_position_not_empty CHECK (length(trim(position)) > 0),
    CONSTRAINT chk_id_not_empty CHECK (length(trim(id)) > 0)
);

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_addresses_city ON addresses(city);
CREATE INDEX IF NOT EXISTS idx_addresses_street ON addresses(street);
CREATE INDEX IF NOT EXISTS idx_buildings_name ON buildings(name);
CREATE INDEX IF NOT EXISTS idx_buildings_type_id ON buildings(type_id);
CREATE INDEX IF NOT EXISTS idx_buildings_material_id ON buildings(material_id);
CREATE INDEX IF NOT EXISTS idx_buildings_address_id ON buildings(address_id);

CREATE INDEX IF NOT EXISTS idx_holdings_name ON holdings(name);
CREATE INDEX IF NOT EXISTS idx_holdings_report_date ON holdings(report_date);
CREATE INDEX IF NOT EXISTS idx_holdings_is_active ON holdings(is_active);
CREATE INDEX IF NOT EXISTS idx_holdings_created_at ON holdings(created_at);

CREATE INDEX IF NOT EXISTS idx_business_lines_holding_id ON business_lines(holding_id);
CREATE INDEX IF NOT EXISTS idx_business_lines_name ON business_lines(name);
CREATE INDEX IF NOT EXISTS idx_business_lines_is_active ON business_lines(is_active);

CREATE INDEX IF NOT EXISTS idx_companies_business_line_id ON companies(business_line_id);
CREATE INDEX IF NOT EXISTS idx_companies_name ON companies(name);
CREATE INDEX IF NOT EXISTS idx_companies_is_active ON companies(is_active);

CREATE INDEX IF NOT EXISTS idx_departments_company_id ON departments(company_id);
CREATE INDEX IF NOT EXISTS idx_departments_building_id ON departments(building_id);
CREATE INDEX IF NOT EXISTS idx_departments_name ON departments(name);
CREATE INDEX IF NOT EXISTS idx_departments_is_active ON departments(is_active);

CREATE INDEX IF NOT EXISTS idx_employees_department_id ON employees(department_id);
CREATE INDEX IF NOT EXISTS idx_employees_name ON employees(name);
CREATE INDEX IF NOT EXISTS idx_employees_position ON employees(position);
CREATE INDEX IF NOT EXISTS idx_employees_is_active ON employees(is_active);

-- Create triggers for updated_at timestamps
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

-- Apply triggers to all tables
CREATE TRIGGER update_addresses_updated_at 
    BEFORE UPDATE ON addresses 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_buildings_updated_at 
    BEFORE UPDATE ON buildings 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_holdings_updated_at 
    BEFORE UPDATE ON holdings 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_business_lines_updated_at 
    BEFORE UPDATE ON business_lines 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_companies_updated_at 
    BEFORE UPDATE ON companies 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_departments_updated_at 
    BEFORE UPDATE ON departments 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_employees_updated_at 
    BEFORE UPDATE ON employees 
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Create views for easier querying
CREATE OR REPLACE VIEW holding_summary AS
SELECT 
    h.id,
    h.name,
    h.revenue,
    h.profit,
    h.employees_count,
    h.report_date,
    h.is_active,
    COUNT(DISTINCT bl.id) as business_lines_count,
    COUNT(DISTINCT c.tax_id) as companies_count,
    COUNT(DISTINCT d.id) as departments_count,
    COUNT(DISTINCT e.id) as employees_count_total,
    h.created_at,
    h.updated_at
FROM holdings h
LEFT JOIN business_lines bl ON h.id = bl.holding_id AND bl.is_active = true
LEFT JOIN companies c ON bl.id = c.business_line_id AND c.is_active = true
LEFT JOIN departments d ON c.tax_id = d.company_id AND d.is_active = true
LEFT JOIN employees e ON d.id = e.department_id AND e.is_active = true
GROUP BY h.id, h.name, h.revenue, h.profit, h.employees_count, h.report_date, h.is_active, h.created_at, h.updated_at;

CREATE OR REPLACE VIEW building_details AS
SELECT 
    b.id,
    b.name,
    b.area,
    a.city,
    a.street,
    a.building as building_number,
    CONCAT(a.city, ', ', a.street, ', ', a.building) as full_address,
    bt.kls_namef as building_type,
    bm.kls_namef as building_material,
    COUNT(DISTINCT d.id) as departments_count,
    COUNT(DISTINCT e.id) as employees_count,
    b.created_at,
    b.updated_at
FROM buildings b
JOIN addresses a ON b.address_id = a.id
JOIN classifiers bt ON b.type_id = bt.kls_id
JOIN classifiers bm ON b.material_id = bm.kls_id
LEFT JOIN departments d ON b.id = d.building_id AND d.is_active = true
LEFT JOIN employees e ON d.id = e.department_id AND e.is_active = true
GROUP BY b.id, b.name, b.area, a.city, a.street, a.building, bt.kls_namef, bm.kls_namef, b.created_at, b.updated_at;
