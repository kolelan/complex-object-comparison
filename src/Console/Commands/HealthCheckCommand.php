<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Console\Commands;

use ComplexObjectComparison\Services\DatabaseService;
use ComplexObjectComparison\Services\LoggerService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class HealthCheckCommand extends Command
{
    protected static $defaultName = 'health-check';
    protected static $defaultDescription = 'Check the health of all services';

    private DatabaseService $databaseService;
    private LoggerService $loggerService;

    public function __construct(DatabaseService $databaseService, LoggerService $loggerService)
    {
        $this->databaseService = $databaseService;
        $this->loggerService = $loggerService;
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Health Check');

        $checks = [
            'Export Database' => fn() => $this->checkExportDatabase(),
            'Import Database' => fn() => $this->checkImportDatabase(),
            'Logger Service' => fn() => $this->checkLoggerService(),
            'File System' => fn() => $this->checkFileSystem(),
            'Memory Usage' => fn() => $this->checkMemoryUsage()
        ];

        $results = [];
        $overallStatus = true;

        foreach ($checks as $name => $check) {
            $io->write("Checking {$name}... ");
            
            try {
                $result = $check();
                $results[$name] = $result;
                
                if ($result['status'] === 'ok') {
                    $io->writeln('<info>✓ OK</info>');
                } else {
                    $io->writeln('<error>✗ FAILED</error>');
                    $overallStatus = false;
                }
            } catch (\Exception $e) {
                $results[$name] = [
                    'status' => 'error',
                    'message' => $e->getMessage()
                ];
                $io->writeln('<error>✗ ERROR</error>');
                $overallStatus = false;
            }
        }

        $io->newLine();
        $this->displayDetailedResults($results, $io);

        if ($overallStatus) {
            $io->success('All health checks passed!');
            $this->loggerService->info('Health check completed successfully');
            return Command::SUCCESS;
        } else {
            $io->error('Some health checks failed!');
            $this->loggerService->error('Health check failed', ['results' => $results]);
            return Command::FAILURE;
        }
    }

    private function checkExportDatabase(): array
    {
        try {
            $connection = $this->databaseService->getExportConnection();
            $result = $connection->executeQuery('SELECT 1')->fetchOne();
            
            if ($result === '1') {
                return [
                    'status' => 'ok',
                    'message' => 'Connection successful',
                    'details' => [
                        'host' => $_ENV['EXPORT_DB_HOST'] ?? 'unknown',
                        'database' => $_ENV['EXPORT_DB_NAME'] ?? 'unknown'
                    ]
                ];
            } else {
                return [
                    'status' => 'error',
                    'message' => 'Query test failed'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    private function checkImportDatabase(): array
    {
        try {
            $connection = $this->databaseService->getImportConnection();
            $result = $connection->executeQuery('SELECT 1')->fetchOne();
            
            if ($result === '1') {
                return [
                    'status' => 'ok',
                    'message' => 'Connection successful',
                    'details' => [
                        'host' => $_ENV['IMPORT_DB_HOST'] ?? 'unknown',
                        'database' => $_ENV['IMPORT_DB_NAME'] ?? 'unknown'
                    ]
                ];
            } else {
                return [
                    'status' => 'error',
                    'message' => 'Query test failed'
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    private function checkLoggerService(): array
    {
        try {
            $this->loggerService->info('Health check test message');
            return [
                'status' => 'ok',
                'message' => 'Logger service working',
                'details' => [
                    'loki_url' => $_ENV['LOKI_URL'] ?? 'not configured'
                ]
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    private function checkFileSystem(): array
    {
        $checks = [
            'logs directory' => 'logs',
            'config directory' => 'config',
            'database directory' => 'database'
        ];

        $results = [];
        $overallStatus = 'ok';

        foreach ($checks as $name => $path) {
            if (is_dir($path) && is_writable($path)) {
                $results[$name] = 'writable';
            } else {
                $results[$name] = 'not writable';
                $overallStatus = 'warning';
            }
        }

        return [
            'status' => $overallStatus,
            'message' => 'File system check completed',
            'details' => $results
        ];
    }

    private function checkMemoryUsage(): array
    {
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);
        
        $usagePercent = ($memoryUsage / $memoryLimitBytes) * 100;
        
        $status = 'ok';
        if ($usagePercent > 80) {
            $status = 'warning';
        } elseif ($usagePercent > 95) {
            $status = 'error';
        }

        return [
            'status' => $status,
            'message' => 'Memory usage check',
            'details' => [
                'current_usage' => $this->formatBytes($memoryUsage),
                'memory_limit' => $memoryLimit,
                'usage_percent' => round($usagePercent, 2) . '%'
            ]
        ];
    }

    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        $last = strtolower($limit[strlen($limit) - 1]);
        $limit = (int) $limit;

        switch ($last) {
            case 'g':
                $limit *= 1024;
            case 'm':
                $limit *= 1024;
            case 'k':
                $limit *= 1024;
        }

        return $limit;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    private function displayDetailedResults(array $results, SymfonyStyle $io): void
    {
        $io->section('Detailed Results');
        
        foreach ($results as $name => $result) {
            $io->subsection($name);
            $io->writeln("Status: <{$result['status']}>{$result['status']}</>");
            $io->writeln("Message: {$result['message']}");
            
            if (isset($result['details'])) {
                $io->writeln('Details:');
                foreach ($result['details'] as $key => $value) {
                    $io->writeln("  {$key}: {$value}");
                }
            }
            $io->newLine();
        }
    }
}
