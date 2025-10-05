<?php

declare(strict_types=1);

namespace ComplexObjectComparison\Console\Commands;

use ComplexObjectComparison\Services\DatabaseService;
use ComplexObjectComparison\Services\LoggerService;
use ComplexObjectComparison\Services\HoldingComparisonService;
use ComplexObjectComparison\Services\JsonComparisonService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class CompareCommand extends Command
{
    protected static $defaultName = 'compare';
    protected static $defaultDescription = 'Compare objects between export and import databases';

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
            ->setDescription('Compare objects between export and import databases')
            ->addOption('holding-id', 'h', InputOption::VALUE_REQUIRED, 'Specific holding ID to compare')
            ->addOption('method', 'm', InputOption::VALUE_OPTIONAL, 'Comparison method (traditional|json|both)', 'both')
            ->addOption('output', 'o', InputOption::VALUE_OPTIONAL, 'Output format (console|json|file)', 'console')
            ->addOption('file', 'f', InputOption::VALUE_OPTIONAL, 'Output file path (when using file output)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $holdingId = $input->getOption('holding-id');
        $method = $input->getOption('method');
        $outputFormat = $input->getOption('output');
        $outputFile = $input->getOption('file');

        try {
            $io->title('Complex Object Comparison');

            // Load holdings from databases
            $exportHoldings = $this->databaseService->getHoldingsFromExport();
            $importHoldings = $this->databaseService->getHoldingsFromImport();

            if (empty($exportHoldings) || empty($importHoldings)) {
                $io->warning('No holdings found in one or both databases');
                return Command::FAILURE;
            }

            $results = [];

            foreach ($exportHoldings as $exportHolding) {
                if ($holdingId && $exportHolding->getId() !== $holdingId) {
                    continue;
                }

                $importHolding = $this->findMatchingHolding($importHoldings, $exportHolding->getId());
                if (!$importHolding) {
                    $io->warning("No matching holding found in import database for ID: {$exportHolding->getId()}");
                    continue;
                }

                $comparisonResult = $this->performComparison($exportHolding, $importHolding, $method);
                $results[] = [
                    'holding_id' => $exportHolding->getId(),
                    'holding_name' => $exportHolding->getName(),
                    'comparison' => $comparisonResult
                ];
            }

            $this->outputResults($results, $outputFormat, $outputFile, $io);

            $this->loggerService->info('Comparison completed', [
                'holdings_compared' => count($results),
                'method' => $method
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Error during comparison: ' . $e->getMessage());
            $this->loggerService->error('Comparison failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }
    }

    private function findMatchingHolding(array $holdings, string $id): ?object
    {
        foreach ($holdings as $holding) {
            if ($holding->getId() === $id) {
                return $holding;
            }
        }
        return null;
    }

    private function performComparison(object $exportHolding, object $importHolding, string $method): array
    {
        $result = [];

        if ($method === 'traditional' || $method === 'both') {
            $traditionalService = new HoldingComparisonService();
            $traditionalResult = $traditionalService->compareAndUpdate($exportHolding, $importHolding);
            $result['traditional'] = [
                'changes' => $traditionalResult->getChanges(),
                'has_changes' => $traditionalResult->hasChanges(),
                'changes_count' => count($traditionalResult->getChanges())
            ];
        }

        if ($method === 'json' || $method === 'both') {
            $jsonService = new JsonComparisonService();
            $jsonResult = $jsonService->compareHoldings($exportHolding, $importHolding);
            $result['json'] = [
                'changes' => $jsonResult->getChanges(),
                'has_changes' => $jsonResult->hasChanges(),
                'changes_count' => count($jsonResult->getChanges()),
                'statistics' => $jsonService->getComparisonStats($jsonResult)
            ];
        }

        return $result;
    }

    private function outputResults(array $results, string $format, ?string $file, SymfonyStyle $io): void
    {
        switch ($format) {
            case 'json':
                $output = json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                if ($file) {
                    file_put_contents($file, $output);
                    $io->success("Results saved to: {$file}");
                } else {
                    $io->writeln($output);
                }
                break;

            case 'file':
                if (!$file) {
                    $file = 'comparison_results_' . date('Y-m-d_H-i-s') . '.json';
                }
                file_put_contents($file, json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                $io->success("Results saved to: {$file}");
                break;

            default: // console
                foreach ($results as $result) {
                    $io->section("Holding: {$result['holding_name']} (ID: {$result['holding_id']})");
                    
                    if (isset($result['comparison']['traditional'])) {
                        $io->subsection('Traditional Comparison');
                        $traditional = $result['comparison']['traditional'];
                        $io->writeln("Changes: {$traditional['changes_count']}");
                        foreach ($traditional['changes'] as $change) {
                            $io->writeln("  - {$change}");
                        }
                    }

                    if (isset($result['comparison']['json'])) {
                        $io->subsection('JSON Comparison');
                        $json = $result['comparison']['json'];
                        $io->writeln("Changes: {$json['changes_count']}");
                        $io->writeln("Statistics: " . json_encode($json['statistics'], JSON_UNESCAPED_UNICODE));
                    }
                }
                break;
        }
    }
}
