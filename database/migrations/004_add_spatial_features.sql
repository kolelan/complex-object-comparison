-- Add spatial features to the complex object comparison system
-- This migration adds PostGIS spatial capabilities to existing tables

-- Add spatial columns to addresses table
ALTER TABLE addresses ADD COLUMN IF NOT EXISTS location GEOMETRY(POINT, 4326);
ALTER TABLE addresses ADD COLUMN IF NOT EXISTS location_accuracy DECIMAL(10,2);

-- Add spatial columns to buildings table
ALTER TABLE buildings ADD COLUMN IF NOT EXISTS footprint GEOMETRY(POLYGON, 4326);
ALTER TABLE buildings ADD COLUMN IF NOT EXISTS center_point GEOMETRY(POINT, 4326);
ALTER TABLE buildings ADD COLUMN IF NOT EXISTS elevation DECIMAL(10,2);

-- Create spatial indexes
CREATE INDEX IF NOT EXISTS idx_addresses_location ON addresses USING GIST (location);
CREATE INDEX IF NOT EXISTS idx_buildings_footprint ON buildings USING GIST (footprint);
CREATE INDEX IF NOT EXISTS idx_buildings_center_point ON buildings USING GIST (center_point);

-- Create function to calculate distance between addresses
CREATE OR REPLACE FUNCTION calculate_distance_between_addresses(
    address1_id INTEGER,
    address2_id INTEGER
) RETURNS DECIMAL AS $$
DECLARE
    point1 GEOMETRY;
    point2 GEOMETRY;
    distance DECIMAL;
BEGIN
    SELECT location INTO point1 FROM addresses WHERE id = address1_id;
    SELECT location INTO point2 FROM addresses WHERE id = address2_id;
    
    IF point1 IS NULL OR point2 IS NULL THEN
        RETURN NULL;
    END IF;
    
    -- Calculate distance in meters using PostGIS
    distance := ST_Distance(
        ST_Transform(point1, 3857), -- Transform to Web Mercator for distance calculation
        ST_Transform(point2, 3857)
    );
    
    RETURN distance;
END;
$$ LANGUAGE plpgsql;

-- Create function to find buildings within radius
CREATE OR REPLACE FUNCTION find_buildings_within_radius(
    center_lat DECIMAL,
    center_lon DECIMAL,
    radius_meters DECIMAL
) RETURNS TABLE(
    building_id INTEGER,
    building_name VARCHAR,
    distance_meters DECIMAL
) AS $$
DECLARE
    center_point GEOMETRY;
BEGIN
    -- Create center point from lat/lon
    center_point := ST_SetSRID(ST_MakePoint(center_lon, center_lat), 4326);
    
    RETURN QUERY
    SELECT 
        b.id,
        b.name,
        ST_Distance(
            ST_Transform(center_point, 3857),
            ST_Transform(b.center_point, 3857)
        ) as distance_meters
    FROM buildings b
    WHERE b.center_point IS NOT NULL
    AND ST_DWithin(
        ST_Transform(center_point, 3857),
        ST_Transform(b.center_point, 3857),
        radius_meters
    )
    ORDER BY distance_meters;
END;
$$ LANGUAGE plpgsql;

-- Create function to calculate building area from footprint
CREATE OR REPLACE FUNCTION calculate_building_area_from_footprint(
    building_id INTEGER
) RETURNS DECIMAL AS $$
DECLARE
    footprint GEOMETRY;
    area_sqm DECIMAL;
BEGIN
    SELECT b.footprint INTO footprint 
    FROM buildings b 
    WHERE b.id = building_id;
    
    IF footprint IS NULL THEN
        RETURN NULL;
    END IF;
    
    -- Calculate area in square meters
    area_sqm := ST_Area(ST_Transform(footprint, 3857));
    
    RETURN area_sqm;
END;
$$ LANGUAGE plpgsql;

-- Create view for spatial building information
CREATE OR REPLACE VIEW building_spatial_info AS
SELECT 
    b.id,
    b.name,
    b.area as declared_area,
    calculate_building_area_from_footprint(b.id) as calculated_area,
    b.elevation,
    ST_X(b.center_point) as longitude,
    ST_Y(b.center_point) as latitude,
    a.city,
    a.street,
    a.building as building_number,
    bt.kls_namef as building_type,
    bm.kls_namef as building_material,
    b.created_at,
    b.updated_at
FROM buildings b
JOIN addresses a ON b.address_id = a.id
JOIN classifiers bt ON b.type_id = bt.kls_id
JOIN classifiers bm ON b.material_id = bm.kls_id;

-- Create function to update building center point from address location
CREATE OR REPLACE FUNCTION update_building_center_from_address()
RETURNS TRIGGER AS $$
BEGIN
    -- Update building center point when address location changes
    UPDATE buildings 
    SET center_point = NEW.location
    WHERE address_id = NEW.id;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Create trigger to automatically update building center point
CREATE TRIGGER update_building_center_trigger
    AFTER UPDATE OF location ON addresses
    FOR EACH ROW
    EXECUTE FUNCTION update_building_center_from_address();

-- Insert sample spatial data for testing
INSERT INTO addresses (id, city, street, building, location, location_accuracy) VALUES
(1, 'Москва', 'Тверская улица', 'д. 1', ST_SetSRID(ST_MakePoint(37.6173, 55.7558), 4326), 10.0),
(2, 'Москва', 'Красная площадь', 'д. 1', ST_SetSRID(ST_MakePoint(37.6201, 55.7539), 4326), 5.0),
(3, 'Санкт-Петербург', 'Невский проспект', 'д. 28', ST_SetSRID(ST_MakePoint(30.3351, 59.9311), 4326), 15.0),
(4, 'Санкт-Петербург', 'Промышленная улица', 'д. 15', ST_SetSRID(ST_MakePoint(30.4000, 59.9000), 4326), 20.0),
(5, 'Екатеринбург', 'Проспект Ленина', 'д. 5', ST_SetSRID(ST_MakePoint(60.6122, 56.8431), 4326), 12.0),
(6, 'Новосибирск', 'Красный проспект', 'д. 25', ST_SetSRID(ST_MakePoint(82.9346, 55.0084), 4326), 8.0),
(7, 'Казань', 'Баумана улица', 'д. 10', ST_SetSRID(ST_MakePoint(49.1221, 55.8304), 4326), 10.0),
(8, 'Нижний Новгород', 'Большая Покровская', 'д. 8', ST_SetSRID(ST_MakePoint(44.0020, 56.3269), 4326), 7.0)
ON CONFLICT (id) DO UPDATE SET
    location = EXCLUDED.location,
    location_accuracy = EXCLUDED.location_accuracy;

-- Update buildings with spatial data
UPDATE buildings SET 
    center_point = a.location,
    footprint = ST_Buffer(a.location, 50), -- 50 meter buffer around point
    elevation = CASE 
        WHEN a.city = 'Москва' THEN 150.0
        WHEN a.city = 'Санкт-Петербург' THEN 3.0
        WHEN a.city = 'Екатеринбург' THEN 280.0
        WHEN a.city = 'Новосибирск' THEN 150.0
        WHEN a.city = 'Казань' THEN 60.0
        WHEN a.city = 'Нижний Новгород' THEN 200.0
        ELSE 100.0
    END
FROM addresses a 
WHERE buildings.address_id = a.id;

-- Create spatial statistics view
CREATE OR REPLACE VIEW spatial_statistics AS
SELECT 
    'Total Buildings' as metric,
    COUNT(*) as value
FROM buildings
WHERE center_point IS NOT NULL
UNION ALL
SELECT 
    'Buildings with Footprints' as metric,
    COUNT(*) as value
FROM buildings
WHERE footprint IS NOT NULL
UNION ALL
SELECT 
    'Average Building Area (sqm)' as metric,
    ROUND(AVG(calculate_building_area_from_footprint(id)), 2) as value
FROM buildings
WHERE footprint IS NOT NULL
UNION ALL
SELECT 
    'Total Coverage Area (sqm)' as metric,
    ROUND(SUM(calculate_building_area_from_footprint(id)), 2) as value
FROM buildings
WHERE footprint IS NOT NULL;

-- Create function to get spatial extent of all buildings
CREATE OR REPLACE FUNCTION get_buildings_spatial_extent()
RETURNS TABLE(
    min_lat DECIMAL,
    max_lat DECIMAL,
    min_lon DECIMAL,
    max_lon DECIMAL,
    center_lat DECIMAL,
    center_lon DECIMAL
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        ST_YMin(ST_Extent(center_point)) as min_lat,
        ST_YMax(ST_Extent(center_point)) as max_lat,
        ST_XMin(ST_Extent(center_point)) as min_lon,
        ST_XMax(ST_Extent(center_point)) as max_lon,
        ST_Y(ST_Centroid(ST_Extent(center_point))) as center_lat,
        ST_X(ST_Centroid(ST_Extent(center_point))) as center_lon
    FROM buildings
    WHERE center_point IS NOT NULL;
END;
$$ LANGUAGE plpgsql;
