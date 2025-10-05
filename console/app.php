<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use ComplexObjectComparison\Console\Application;
use ComplexObjectComparison\Console\Commands\CompareCommand;
use ComplexObjectComparison\Console\Commands\ImportCommand;
use ComplexObjectComparison\Console\Commands\ExportCommand;
use ComplexObjectComparison\Console\Commands\HealthCheckCommand;
use ComplexObjectComparison\Services\DatabaseService;
use ComplexObjectComparison\Services\LoggerService;
use Dotenv\Dotenv;

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Initialize services
$databaseService = new DatabaseService();
$loggerService = new LoggerService();

// Create console application
$application = new Application('Complex Object Comparison Console', '1.0.0');

// Register commands
$application->add(new CompareCommand($databaseService, $loggerService));
$application->add(new ImportCommand($databaseService, $loggerService));
$application->add(new ExportCommand($databaseService, $loggerService));
$application->add(new HealthCheckCommand($databaseService, $loggerService));

// Run the application
$application->run();
