<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Console\Commands;

use ComplexObjectComparison\Services\DatabaseService;
use ComplexObjectComparison\Services\LoggerService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class ImportCommand extends Command
{
    protected static $defaultName = 'import';
    protected static $defaultDescription = 'Import data from external source to import database';

    private DatabaseService $databaseService;
    private LoggerService $loggerService;

    public function __construct(DatabaseService $databaseService, LoggerService $loggerService)
    {
        $this->databaseService = $databaseService;
        $this->loggerService = $loggerService;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Import data from external source to import database')
            ->addOption('source', 's', InputOption::VALUE_REQUIRED, 'Data source (file|api|database)')
            ->addOption('file', 'f', InputOption::VALUE_OPTIONAL, 'File path (when source is file)')
            ->addOption('url', 'u', InputOption::VALUE_OPTIONAL, 'API URL (when source is api)')
            ->addOption('batch-size', 'b', InputOption::VALUE_OPTIONAL, 'Batch size for processing', '100')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Perform a dry run without actual import');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $source = $input->getOption('source');
        $file = $input->getOption('file');
        $url = $input->getOption('url');
        $batchSize = (int) $input->getOption('batch-size');
        $dryRun = $input->getOption('dry-run');

        try {
            $io->title('Data Import Process');

            if ($dryRun) {
                $io->note('Running in DRY RUN mode - no data will be imported');
            }

            $importedCount = 0;
            $errorCount = 0;

            switch ($source) {
                case 'file':
                    if (!$file) {
                        $io->error('File path is required when source is "file"');
                        return Command::FAILURE;
                    }
                    $result = $this->importFromFile($file, $batchSize, $dryRun, $io);
                    break;

                case 'api':
                    if (!$url) {
                        $io->error('URL is required when source is "api"');
                        return Command::FAILURE;
                    }
                    $result = $this->importFromApi($url, $batchSize, $dryRun, $io);
                    break;

                case 'database':
                    $result = $this->importFromDatabase($batchSize, $dryRun, $io);
                    break;

                default:
                    $io->error('Invalid source. Use: file, api, or database');
                    return Command::FAILURE;
            }

            $importedCount = $result['imported'];
            $errorCount = $result['errors'];

            $io->success("Import completed successfully!");
            $io->table(
                ['Metric', 'Count'],
                [
                    ['Imported Records', $importedCount],
                    ['Errors', $errorCount],
                    ['Success Rate', $importedCount > 0 ? round((($importedCount - $errorCount) / $importedCount) * 100, 2) . '%' : '0%']
                ]
            );

            $this->loggerService->info('Import completed', [
                'source' => $source,
                'imported_count' => $importedCount,
                'error_count' => $errorCount,
                'dry_run' => $dryRun
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Error during import: ' . $e->getMessage());
            $this->loggerService->error('Import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }
    }

    private function importFromFile(string $file, int $batchSize, bool $dryRun, SymfonyStyle $io): array
    {
        if (!file_exists($file)) {
            throw new \Exception("File not found: {$file}");
        }

        $io->writeln("Importing from file: {$file}");
        
        $data = json_decode(file_get_contents($file), true);
        if (!$data) {
            throw new \Exception('Invalid JSON file');
        }

        return $this->processData($data, $batchSize, $dryRun, $io);
    }

    private function importFromApi(string $url, int $batchSize, bool $dryRun, SymfonyStyle $io): array
    {
        $io->writeln("Importing from API: {$url}");
        
        $response = file_get_contents($url);
        if (!$response) {
            throw new \Exception('Failed to fetch data from API');
        }

        $data = json_decode($response, true);
        if (!$data) {
            throw new \Exception('Invalid JSON response from API');
        }

        return $this->processData($data, $batchSize, $dryRun, $io);
    }

    private function importFromDatabase(int $batchSize, bool $dryRun, SymfonyStyle $io): array
    {
        $io->writeln('Importing from external database');
        
        // This would connect to an external database and fetch data
        // For now, we'll simulate with sample data
        $data = $this->getSampleData();
        
        return $this->processData($data, $batchSize, $dryRun, $io);
    }

    private function processData(array $data, int $batchSize, bool $dryRun, SymfonyStyle $io): array
    {
        $imported = 0;
        $errors = 0;
        $total = count($data);

        $progressBar = $io->createProgressBar($total);
        $progressBar->start();

        $batches = array_chunk($data, $batchSize);
        
        foreach ($batches as $batch) {
            try {
                if (!$dryRun) {
                    $this->databaseService->importBatch($batch);
                }
                $imported += count($batch);
            } catch (\Exception $e) {
                $errors += count($batch);
                $this->loggerService->error('Batch import failed', [
                    'error' => $e->getMessage(),
                    'batch_size' => count($batch)
                ]);
            }
            
            $progressBar->advance(count($batch));
        }

        $progressBar->finish();
        $io->newLine(2);

        return ['imported' => $imported, 'errors' => $errors];
    }

    private function getSampleData(): array
    {
        // Sample data for demonstration
        return [
            [
                'id' => 'HOLD-001',
                'name' => 'Sample Holding',
                'revenue' => 1000000,
                'profit' => 150000,
                'employees_count' => 500
            ]
        ];
    }
}
