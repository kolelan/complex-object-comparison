# Docker Setup for Complex Object Comparison

This document describes the Docker Compose setup for the Complex Object Comparison project.

## Architecture

The system consists of the following services:

- **Export Database** (PostgreSQL with PostGIS) - Source database for comparison
- **Import Database** (PostgreSQL with PostGIS) - Target database for comparison  
- **PHP Console Application** - Main application using Slim framework
- **pgAdmin** - PostgreSQL administration interface
- **Loki** - Log aggregation system
- **Promtail** - Log shipper
- **Grafana** - Monitoring and visualization dashboard

## Quick Start

### 1. Prerequisites

- Docker and Docker Compose installed
- Git (to clone the repository)

### 2. Setup

```bash
# Clone the repository
git clone <repository-url>
cd complex-object-comparison

# Make startup script executable
chmod +x scripts/start.sh

# Start the system
./scripts/start.sh
```

### 3. Access Points

- **Grafana Dashboard**: http://localhost:3000 (admin/admin123)
- **pgAdmin**: http://localhost:5050 (admin@complex-object.com/admin123)
- **Export Database**: localhost:5432
- **Import Database**: localhost:5433
- **Loki**: http://localhost:3100

## Services Details

### PHP Console Application

**Image**: Custom build from Dockerfile
**Port**: Internal (9000)
**Dependencies**: Export DB, Import DB, Loki

**Features**:
- Slim framework integration
- Console commands for comparison, import, export
- Structured logging to Loki
- Database connectivity to both PostgreSQL instances

### Export Database

**Image**: postgis/postgis:15-3.3-alpine
**Port**: 5432
**Purpose**: Source database containing reference data with spatial capabilities

**Configuration**:
- Database: export_db
- User: export_user
- Password: export_password
- Extensions: PostGIS, PostGIS Topology, PostGIS SFCGAL

### Import Database

**Image**: postgis/postgis:15-3.3-alpine
**Port**: 5433
**Purpose**: Target database for comparison operations with spatial capabilities

**Configuration**:
- Database: import_db
- User: import_user
- Password: import_password
- Extensions: PostGIS, PostGIS Topology, PostGIS SFCGAL

### Loki (Log Aggregation)

**Image**: grafana/loki:2.9.0
**Port**: 3100
**Purpose**: Centralized log storage and querying

**Features**:
- Log ingestion from Promtail
- Query interface for Grafana
- Persistent storage

### Promtail (Log Shipper)

**Image**: grafana/promtail:2.9.0
**Purpose**: Collects and ships logs to Loki

**Configuration**:
- Monitors application logs
- Parses JSON log format
- Ships to Loki endpoint

### pgAdmin (PostgreSQL Administration)

**Image**: dpage/pgadmin4:7.4
**Port**: 5050
**Purpose**: Web-based PostgreSQL administration interface

**Features**:
- Pre-configured database connections
- Query editor with syntax highlighting
- Database schema visualization
- User and role management
- Backup and restore capabilities
- Performance monitoring

### Grafana (Monitoring)

**Image**: grafana/grafana:10.1.0
**Port**: 3000
**Purpose**: Monitoring dashboard and visualization

**Features**:
- Pre-configured Loki datasource
- Complex Object Comparison dashboard
- Real-time monitoring
- Log analysis

## Console Commands

The PHP console application provides several commands:

### Compare Objects
```bash
docker-compose exec php-console php console/app.php complex-object:compare
```

**Options**:
- `--holding-id, -h`: Specific holding ID to compare
- `--method, -m`: Comparison method (traditional|json|both)
- `--output, -o`: Output format (console|json|file)
- `--file, -f`: Output file path

### Import Data
```bash
docker-compose exec php-console php console/app.php complex-object:import
```

**Options**:
- `--source, -s`: Data source (file|api|database)
- `--file, -f`: File path (when source is file)
- `--url, -u`: API URL (when source is api)
- `--batch-size, -b`: Batch size for processing
- `--dry-run`: Perform a dry run

### Export Data
```bash
docker-compose exec php-console php console/app.php complex-object:export
```

**Options**:
- `--format, -f`: Export format (json|csv|xml)
- `--output, -o`: Output file path
- `--holding-id, -h`: Specific holding ID to export
- `--date-from`: Export data from date
- `--date-to`: Export data to date

### Health Check
```bash
docker-compose exec php-console php console/app.php complex-object:health-check
```

Checks the health of all services and databases.

## Configuration

### Environment Variables

Copy `env.example` to `.env` and configure:

```bash
cp env.example .env
```

Key variables:
- Database connection settings
- Loki URL
- Application environment
- Performance settings

### Database Schema

The system automatically creates the required database schema including:
- Classifiers table with hierarchical structure
- Holdings, companies, departments, employees tables
- Buildings with type and material classification
- Sample data for testing

### Logging Configuration

- **Loki**: Centralized log storage
- **Promtail**: Log collection and shipping
- **Grafana**: Log visualization and analysis

Logs are structured in JSON format with fields:
- timestamp, level, message
- service, operation, holding_id
- performance metrics, error details

## Monitoring

### Grafana Dashboard

The pre-configured dashboard includes:
- Comparison operations rate
- Log levels distribution
- Application logs viewer
- Import/export operations rate
- Performance metrics

### Health Monitoring

The health check command verifies:
- Database connectivity
- Logger service functionality
- File system permissions
- Memory usage
- Service availability

## Development

### Local Development

For local development without Docker:

```bash
# Install dependencies
composer install

# Set up environment
cp env.example .env

# Run console commands directly
php console/app.php complex-object:health-check
```

### Adding New Commands

1. Create command class in `src/Console/Commands/`
2. Extend `Command` class
3. Register in `console/app.php`
4. Add to Dockerfile if needed

### Database Migrations

Database schema is managed through:
- `database/migrations/001_create_classifiers_table.sql`
- Additional tables created in `DatabaseService`

## Troubleshooting

### Common Issues

1. **Services not starting**:
   ```bash
   docker-compose logs <service-name>
   ```

2. **Database connection issues**:
   ```bash
   docker-compose exec php-console php console/app.php complex-object:health-check
   ```

3. **Logging issues**:
   - Check Loki connectivity
   - Verify log file permissions
   - Check Promtail configuration

### Useful Commands

```bash
# View all logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f php-console

# Restart a service
docker-compose restart php-console

# Stop all services
docker-compose down

# Remove all data (careful!)
docker-compose down -v
```

## Production Deployment

For production deployment:

1. Update environment variables
2. Use production Docker images
3. Configure proper secrets management
4. Set up monitoring and alerting
5. Configure backup strategies
6. Use external databases if needed

## Security Considerations

- Change default passwords
- Use secrets management
- Configure network security
- Regular security updates
- Access control for Grafana
- Database access restrictions
