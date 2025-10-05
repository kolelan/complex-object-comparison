# pgAdmin and PostGIS Setup Documentation

## Overview

This document describes the pgAdmin and PostGIS integration in the Complex Object Comparison system. pgAdmin provides a web-based administration interface for PostgreSQL databases, while PostGIS adds spatial and geographic capabilities.

## pgAdmin Configuration

### Service Details

- **Image**: `dpage/pgadmin4:7.4`
- **Port**: 5050
- **URL**: http://localhost:5050
- **Email**: admin@complex-object.com
- **Password**: admin123

### Features

- Web-based PostgreSQL administration
- Pre-configured server connections
- Query editor with syntax highlighting
- Database schema visualization
- User and role management
- Backup and restore capabilities
- Performance monitoring

### Pre-configured Servers

The system automatically configures two database servers in pgAdmin:

#### Export Database
- **Name**: Export Database
- **Host**: export-db
- **Port**: 5432
- **Database**: export_db
- **Username**: export_user
- **Password**: export_password

#### Import Database
- **Name**: Import Database
- **Host**: import-db
- **Port**: 5432
- **Database**: import_db
- **Username**: import_user
- **Password**: import_password

### Accessing pgAdmin

1. Start the system: `./scripts/start.sh`
2. Open browser: http://localhost:5050
3. Login with: admin@complex-object.com / admin123
4. Servers are pre-configured and ready to use

## PostGIS Integration

### PostGIS Extensions

The system includes the following PostGIS extensions:

- **postgis** - Core spatial functionality
- **postgis_topology** - Topological data structures
- **postgis_sfcgal** - 3D and advanced geometric operations
- **fuzzystrmatch** - Fuzzy string matching
- **postgis_tiger_geocoder** - Address geocoding

### Spatial Features

#### Address Spatial Data

```sql
-- Addresses now include spatial information
ALTER TABLE addresses ADD COLUMN location GEOMETRY(POINT, 4326);
ALTER TABLE addresses ADD COLUMN location_accuracy DECIMAL(10,2);
```

#### Building Spatial Data

```sql
-- Buildings include spatial footprints and center points
ALTER TABLE buildings ADD COLUMN footprint GEOMETRY(POLYGON, 4326);
ALTER TABLE buildings ADD COLUMN center_point GEOMETRY(POINT, 4326);
ALTER TABLE buildings ADD COLUMN elevation DECIMAL(10,2);
```

### Spatial Functions

#### Distance Calculation

```sql
-- Calculate distance between two addresses
SELECT calculate_distance_between_addresses(1, 2);
```

#### Radius Search

```sql
-- Find buildings within 1000 meters of a point
SELECT * FROM find_buildings_within_radius(55.7558, 37.6173, 1000);
```

#### Area Calculation

```sql
-- Calculate building area from footprint
SELECT calculate_building_area_from_footprint(1);
```

### Spatial Views

#### Building Spatial Information

```sql
-- View with spatial and non-spatial building data
SELECT * FROM building_spatial_info;
```

#### Spatial Statistics

```sql
-- Spatial statistics overview
SELECT * FROM spatial_statistics;
```

#### Spatial Extent

```sql
-- Get bounding box of all buildings
SELECT * FROM get_buildings_spatial_extent();
```

## Database Schema Updates

### New Spatial Columns

#### Addresses Table
- `location` - Point geometry (WGS84)
- `location_accuracy` - Location accuracy in meters

#### Buildings Table
- `footprint` - Building footprint polygon (WGS84)
- `center_point` - Building center point (WGS84)
- `elevation` - Building elevation in meters

### Spatial Indexes

```sql
-- Spatial indexes for performance
CREATE INDEX idx_addresses_location ON addresses USING GIST (location);
CREATE INDEX idx_buildings_footprint ON buildings USING GIST (footprint);
CREATE INDEX idx_buildings_center_point ON buildings USING GIST (center_point);
```

### Triggers

```sql
-- Automatic center point updates
CREATE TRIGGER update_building_center_trigger
    AFTER UPDATE OF location ON addresses
    FOR EACH ROW
    EXECUTE FUNCTION update_building_center_from_address();
```

## Usage Examples

### Basic Spatial Queries

```sql
-- Find all buildings in Moscow
SELECT b.name, ST_AsText(b.center_point) as location
FROM buildings b
JOIN addresses a ON b.address_id = a.id
WHERE a.city = 'Москва';

-- Calculate total building area
SELECT SUM(calculate_building_area_from_footprint(id)) as total_area
FROM buildings
WHERE footprint IS NOT NULL;

-- Find buildings within 500m of Red Square
SELECT b.name, 
       ST_Distance(
           ST_Transform(b.center_point, 3857),
           ST_Transform(ST_SetSRID(ST_MakePoint(37.6201, 55.7539), 4326), 3857)
       ) as distance_meters
FROM buildings b
WHERE ST_DWithin(
    ST_Transform(b.center_point, 3857),
    ST_Transform(ST_SetSRID(ST_MakePoint(37.6201, 55.7539), 4326), 3857),
    500
);
```

### Advanced Spatial Analysis

```sql
-- Find buildings with largest footprints
SELECT name, 
       calculate_building_area_from_footprint(id) as area_sqm,
       ST_AsText(center_point) as location
FROM buildings
WHERE footprint IS NOT NULL
ORDER BY area_sqm DESC
LIMIT 10;

-- Calculate building density by city
SELECT a.city,
       COUNT(*) as building_count,
       SUM(calculate_building_area_from_footprint(b.id)) as total_area,
       AVG(calculate_building_area_from_footprint(b.id)) as avg_area
FROM buildings b
JOIN addresses a ON b.address_id = a.id
WHERE b.footprint IS NOT NULL
GROUP BY a.city
ORDER BY building_count DESC;
```

## pgAdmin Features

### Query Editor

- Syntax highlighting for SQL and PostGIS functions
- Query execution with result visualization
- Query history and favorites
- Export results to various formats

### Schema Browser

- Visual representation of database structure
- Table relationships and foreign keys
- Index and constraint information
- Spatial column visualization

### Data Management

- Insert, update, and delete data
- Bulk data operations
- Import/export functionality
- Backup and restore operations

### Performance Monitoring

- Query execution plans
- Database statistics
- Index usage analysis
- Connection monitoring

## Spatial Data Management

### Adding Spatial Data

```sql
-- Add location to address
UPDATE addresses 
SET location = ST_SetSRID(ST_MakePoint(37.6173, 55.7558), 4326),
    location_accuracy = 10.0
WHERE id = 1;

-- Add building footprint
UPDATE buildings 
SET footprint = ST_Buffer(
    (SELECT location FROM addresses WHERE id = buildings.address_id), 
    50
),
center_point = (SELECT location FROM addresses WHERE id = buildings.address_id)
WHERE id = 1;
```

### Spatial Data Validation

```sql
-- Validate geometry data
SELECT id, name, ST_IsValid(footprint) as is_valid
FROM buildings
WHERE footprint IS NOT NULL;

-- Fix invalid geometries
UPDATE buildings 
SET footprint = ST_MakeValid(footprint)
WHERE NOT ST_IsValid(footprint);
```

## Performance Optimization

### Spatial Index Usage

- GIST indexes for spatial columns
- Automatic index usage for spatial queries
- Query plan optimization for spatial operations

### Query Optimization

```sql
-- Use spatial indexes effectively
EXPLAIN (ANALYZE, BUFFERS) 
SELECT * FROM buildings 
WHERE ST_DWithin(center_point, ST_SetSRID(ST_MakePoint(37.6173, 55.7558), 4326), 1000);
```

## Troubleshooting

### Common Issues

1. **PostGIS Extension Not Found**
   ```sql
   -- Check if PostGIS is installed
   SELECT * FROM check_postgis_installation();
   ```

2. **Spatial Index Not Used**
   ```sql
   -- Rebuild spatial indexes
   REINDEX INDEX idx_addresses_location;
   REINDEX INDEX idx_buildings_footprint;
   ```

3. **Invalid Geometry Data**
   ```sql
   -- Check for invalid geometries
   SELECT id, ST_IsValidReason(footprint) 
   FROM buildings 
   WHERE NOT ST_IsValid(footprint);
   ```

### Performance Issues

1. **Slow Spatial Queries**
   - Ensure spatial indexes exist
   - Use appropriate coordinate systems
   - Limit result sets with WHERE clauses

2. **Memory Usage**
   - Monitor PostGIS memory consumption
   - Optimize geometry complexity
   - Use appropriate precision levels

## Security Considerations

### Database Access

- pgAdmin access is restricted to local network
- Database connections use internal Docker network
- SSL connections preferred for production

### Data Protection

- Regular backups of spatial data
- Version control for spatial schemas
- Access logging and monitoring

## Monitoring and Maintenance

### Health Checks

```sql
-- Check PostGIS installation
SELECT * FROM check_postgis_installation();

-- Monitor spatial data quality
SELECT 
    COUNT(*) as total_buildings,
    COUNT(center_point) as buildings_with_location,
    COUNT(footprint) as buildings_with_footprint
FROM buildings;
```

### Maintenance Tasks

- Regular VACUUM and ANALYZE operations
- Spatial index maintenance
- Geometry validation
- Performance monitoring

## Integration with Application

### Repository Updates

The repository system automatically handles spatial data:

```php
// Spatial data is included in building objects
$building = $buildingRepository->findById(1);
$location = $building->getAddress()->getLocation(); // PostGIS point
$footprint = $building->getFootprint(); // PostGIS polygon
```

### API Extensions

Spatial queries can be integrated into the console application:

```php
// Find buildings within radius
$buildings = $buildingRepository->findWithinRadius($lat, $lon, $radius);
```

## Best Practices

### Spatial Data Design

1. **Coordinate Systems** - Use appropriate SRID for your region
2. **Precision** - Balance accuracy with storage requirements
3. **Indexing** - Create spatial indexes for all geometry columns
4. **Validation** - Regularly validate geometry data

### Performance

1. **Query Optimization** - Use spatial indexes effectively
2. **Data Partitioning** - Consider spatial partitioning for large datasets
3. **Caching** - Cache frequently accessed spatial data
4. **Monitoring** - Monitor spatial query performance

### Data Quality

1. **Validation** - Implement geometry validation
2. **Consistency** - Maintain consistent coordinate systems
3. **Documentation** - Document spatial data schemas
4. **Testing** - Test spatial operations thoroughly
