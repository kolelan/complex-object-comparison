#!/bin/bash

# Complex Object Comparison - Startup Script

set -e

echo "🚀 Starting Complex Object Comparison System..."

# Check if Docker and Docker Compose are installed
if ! command -v docker &> /dev/null; then
    echo "❌ Docker is not installed. Please install Docker first."
    exit 1
fi

if ! command -v docker-compose &> /dev/null; then
    echo "❌ Docker Compose is not installed. Please install Docker Compose first."
    exit 1
fi

# Create necessary directories
echo "📁 Creating necessary directories..."
mkdir -p logs
mkdir -p config/loki
mkdir -p config/promtail
mkdir -p config/grafana/provisioning/datasources
mkdir -p config/grafana/provisioning/dashboards
mkdir -p config/grafana/dashboards

# Copy environment file if it doesn't exist
if [ ! -f .env ]; then
    echo "📋 Creating .env file from template..."
    cp env.example .env
    echo "⚠️  Please review and update the .env file with your configuration."
fi

# Build and start services
echo "🔨 Building and starting services..."
docker-compose up --build -d

# Wait for services to be ready
echo "⏳ Waiting for services to be ready..."
sleep 10

# Check service health
echo "🏥 Checking service health..."
docker-compose ps

# Run database migrations
echo "🗄️  Running database migrations..."
docker-compose exec php-console php console/app.php complex-object:health-check

echo "✅ System started successfully!"
echo ""
echo "📊 Access points:"
echo "  - Grafana Dashboard: http://localhost:3000 (admin/admin123)"
echo "  - pgAdmin: http://localhost:5050 (admin@complex-object.com/admin123)"
echo "  - Export Database: localhost:5432"
echo "  - Import Database: localhost:5433"
echo "  - Loki: http://localhost:3100"
echo ""
echo "🔧 Available commands:"
echo "  - Compare objects: docker-compose exec php-console php console/app.php complex-object:compare"
echo "  - Import data: docker-compose exec php-console php console/app.php complex-object:import"
echo "  - Export data: docker-compose exec php-console php console/app.php complex-object:export"
echo "  - Health check: docker-compose exec php-console php console/app.php complex-object:health-check"
echo ""
echo "📝 View logs: docker-compose logs -f"
echo "🛑 Stop system: docker-compose down"
