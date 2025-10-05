<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Services;

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\LokiHandler;
use Monolog\Formatter\JsonFormatter;
use Monolog\Processor\UidProcessor;
use Monolog\Processor\WebProcessor;
use Monolog\Processor\MemoryUsageProcessor;

class LoggerService
{
    private Logger $logger;
    private string $lokiUrl;

    public function __construct()
    {
        $this->lokiUrl = $_ENV['LOKI_URL'] ?? 'http://loki:3100';
        $this->initializeLogger();
    }

    private function initializeLogger(): void
    {
        $this->logger = new Logger('complex-object-comparison');
        
        // Add processors
        $this->logger->pushProcessor(new UidProcessor());
        $this->logger->pushProcessor(new WebProcessor());
        $this->logger->pushProcessor(new MemoryUsageProcessor());
        
        // Console handler for development
        if ($_ENV['APP_ENV'] !== 'production') {
            $consoleHandler = new StreamHandler('php://stdout', Logger::DEBUG);
            $consoleHandler->setFormatter(new JsonFormatter());
            $this->logger->pushHandler($consoleHandler);
        }
        
        // File handler
        $fileHandler = new StreamHandler('logs/app.log', Logger::INFO);
        $fileHandler->setFormatter(new JsonFormatter());
        $this->logger->pushHandler($fileHandler);
        
        // Console handler for development
        $consoleHandler = new StreamHandler('php://stdout', Logger::INFO);
        $consoleHandler->setFormatter(new JsonFormatter());
        $this->logger->pushHandler($consoleHandler);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->logger->debug($message, $this->enrichContext($context));
    }

    public function info(string $message, array $context = []): void
    {
        $this->logger->info($message, $this->enrichContext($context));
    }

    public function warning(string $message, array $context = []): void
    {
        $this->logger->warning($message, $this->enrichContext($context));
    }

    public function error(string $message, array $context = []): void
    {
        $this->logger->error($message, $this->enrichContext($context));
    }

    public function critical(string $message, array $context = []): void
    {
        $this->logger->critical($message, $this->enrichContext($context));
    }

    public function logComparison(string $holdingId, array $comparisonResult, string $method = 'both'): void
    {
        $this->info('Object comparison completed', [
            'holding_id' => $holdingId,
            'method' => $method,
            'has_changes' => $comparisonResult['has_changes'] ?? false,
            'changes_count' => $comparisonResult['changes_count'] ?? 0,
            'comparison_result' => $comparisonResult
        ]);
    }

    public function logImport(string $source, int $importedCount, int $errorCount, array $details = []): void
    {
        $this->info('Data import completed', [
            'source' => $source,
            'imported_count' => $importedCount,
            'error_count' => $errorCount,
            'success_rate' => $importedCount > 0 ? round((($importedCount - $errorCount) / $importedCount) * 100, 2) : 0,
            'details' => $details
        ]);
    }

    public function logExport(string $format, int $recordCount, string $outputFile, array $criteria = []): void
    {
        $this->info('Data export completed', [
            'format' => $format,
            'record_count' => $recordCount,
            'output_file' => $outputFile,
            'criteria' => $criteria
        ]);
    }

    public function logDatabaseOperation(string $operation, string $database, array $details = []): void
    {
        $this->info('Database operation', [
            'operation' => $operation,
            'database' => $database,
            'details' => $details
        ]);
    }

    public function logPerformance(string $operation, float $duration, array $metrics = []): void
    {
        $this->info('Performance metric', [
            'operation' => $operation,
            'duration_seconds' => $duration,
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true),
            'metrics' => $metrics
        ]);
    }

    public function logError(string $operation, \Exception $exception, array $context = []): void
    {
        $this->error('Operation failed', [
            'operation' => $operation,
            'error_message' => $exception->getMessage(),
            'error_code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'context' => $context
        ]);
    }

    private function enrichContext(array $context): array
    {
        return array_merge($context, [
            'service' => 'complex-object-comparison',
            'version' => '1.0.0',
            'environment' => $_ENV['APP_ENV'] ?? 'development',
            'timestamp' => date('c'),
            'pid' => getmypid()
        ]);
    }

    public function getLogger(): Logger
    {
        return $this->logger;
    }
}
