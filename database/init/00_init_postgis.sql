-- Initialize PostGIS extensions for both databases
-- This script runs automatically when the database is first created

-- Enable PostGIS extension
CREATE EXTENSION IF NOT EXISTS postgis;

-- Enable PostGIS Topology extension
CREATE EXTENSION IF NOT EXISTS postgis_topology;

-- Enable PostGIS Advanced 3D extension
CREATE EXTENSION IF NOT EXISTS postgis_sfcgal;

-- Enable PostGIS Tiger Geocoder extension
CREATE EXTENSION IF NOT EXISTS fuzzystrmatch;

-- Enable PostGIS Tiger Geocoder extension
CREATE EXTENSION IF NOT EXISTS postgis_tiger_geocoder;

-- Create a function to check PostGIS installation
CREATE OR REPLACE FUNCTION check_postgis_installation()
RETURNS TABLE(
    extension_name TEXT,
    version TEXT,
    installed BOOLEAN
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        'postgis'::TEXT as extension_name,
        (SELECT extversion FROM pg_extension WHERE extname = 'postgis')::TEXT as version,
        (SELECT EXISTS(SELECT 1 FROM pg_extension WHERE extname = 'postgis'))::BOOLEAN as installed
    UNION ALL
    SELECT 
        'postgis_topology'::TEXT as extension_name,
        (SELECT extversion FROM pg_extension WHERE extname = 'postgis_topology')::TEXT as version,
        (SELECT EXISTS(SELECT 1 FROM pg_extension WHERE extname = 'postgis_topology'))::BOOLEAN as installed
    UNION ALL
    SELECT 
        'postgis_sfcgal'::TEXT as extension_name,
        (SELECT extversion FROM pg_extension WHERE extname = 'postgis_sfcgal')::TEXT as version,
        (SELECT EXISTS(SELECT 1 FROM pg_extension WHERE extname = 'postgis_sfcgal'))::BOOLEAN as installed
    UNION ALL
    SELECT 
        'fuzzystrmatch'::TEXT as extension_name,
        (SELECT extversion FROM pg_extension WHERE extname = 'fuzzystrmatch')::TEXT as version,
        (SELECT EXISTS(SELECT 1 FROM pg_extension WHERE extname = 'fuzzystrmatch'))::BOOLEAN as installed
    UNION ALL
    SELECT 
        'postgis_tiger_geocoder'::TEXT as extension_name,
        (SELECT extversion FROM pg_extension WHERE extname = 'postgis_tiger_geocoder')::TEXT as version,
        (SELECT EXISTS(SELECT 1 FROM pg_extension WHERE extname = 'postgis_tiger_geocoder'))::BOOLEAN as installed;
END;
$$ LANGUAGE plpgsql;

-- Log PostGIS installation status
DO $$
DECLARE
    rec RECORD;
BEGIN
    RAISE NOTICE 'PostGIS Extensions Status:';
    FOR rec IN SELECT * FROM check_postgis_installation() LOOP
        RAISE NOTICE 'Extension: %, Version: %, Installed: %', rec.extension_name, rec.version, rec.installed;
    END LOOP;
END $$;
