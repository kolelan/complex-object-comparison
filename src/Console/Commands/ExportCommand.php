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

class ExportCommand extends Command
{
    protected static $defaultName = 'export';
    protected static $defaultDescription = 'Export data from export database';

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
            ->setDescription('Export data from export database')
            ->addOption('format', 'f', InputOption::VALUE_OPTIONAL, 'Export format (json|csv|xml)', 'json')
            ->addOption('output', 'o', InputOption::VALUE_OPTIONAL, 'Output file path')
            ->addOption('holding-id', 'h', InputOption::VALUE_OPTIONAL, 'Specific holding ID to export')
            ->addOption('date-from', null, InputOption::VALUE_OPTIONAL, 'Export data from date (Y-m-d)')
            ->addOption('date-to', null, InputOption::VALUE_OPTIONAL, 'Export data to date (Y-m-d)')
            ->addOption('include-inactive', null, InputOption::VALUE_NONE, 'Include inactive records');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = $input->getOption('format');
        $outputFile = $input->getOption('output');
        $holdingId = $input->getOption('holding-id');
        $dateFrom = $input->getOption('date-from');
        $dateTo = $input->getOption('date-to');
        $includeInactive = $input->getOption('include-inactive');

        try {
            $io->title('Data Export Process');

            // Build export criteria
            $criteria = [
                'holding_id' => $holdingId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'include_inactive' => $includeInactive
            ];

            $io->writeln('Fetching data from export database...');
            $data = $this->databaseService->exportData($criteria);

            if (empty($data)) {
                $io->warning('No data found matching the specified criteria');
                return Command::SUCCESS;
            }

            $io->writeln(sprintf('Found %d records to export', count($data)));

            // Generate output file name if not provided
            if (!$outputFile) {
                $timestamp = date('Y-m-d_H-i-s');
                $outputFile = "export_{$format}_{$timestamp}." . $this->getFileExtension($format);
            }

            // Export data in specified format
            $this->exportData($data, $format, $outputFile, $io);

            $io->success("Export completed successfully!");
            $io->writeln("Output file: {$outputFile}");
            $io->writeln("Records exported: " . count($data));

            $this->loggerService->info('Export completed', [
                'format' => $format,
                'output_file' => $outputFile,
                'records_count' => count($data),
                'criteria' => $criteria
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Error during export: ' . $e->getMessage());
            $this->loggerService->error('Export failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return Command::FAILURE;
        }
    }

    private function exportData(array $data, string $format, string $outputFile, SymfonyStyle $io): void
    {
        switch ($format) {
            case 'json':
                $this->exportToJson($data, $outputFile, $io);
                break;

            case 'csv':
                $this->exportToCsv($data, $outputFile, $io);
                break;

            case 'xml':
                $this->exportToXml($data, $outputFile, $io);
                break;

            default:
                throw new \Exception("Unsupported export format: {$format}");
        }
    }

    private function exportToJson(array $data, string $outputFile, SymfonyStyle $io): void
    {
        $io->writeln('Exporting to JSON format...');
        
        $jsonData = [
            'export_info' => [
                'timestamp' => date('Y-m-d H:i:s'),
                'records_count' => count($data),
                'format' => 'json'
            ],
            'data' => $data
        ];

        $json = json_encode($jsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($outputFile, $json);
    }

    private function exportToCsv(array $data, string $outputFile, SymfonyStyle $io): void
    {
        $io->writeln('Exporting to CSV format...');
        
        if (empty($data)) {
            file_put_contents($outputFile, '');
            return;
        }

        $file = fopen($outputFile, 'w');
        
        // Write header
        $headers = array_keys($data[0]);
        fputcsv($file, $headers);
        
        // Write data
        foreach ($data as $row) {
            fputcsv($file, $row);
        }
        
        fclose($file);
    }

    private function exportToXml(array $data, string $outputFile, SymfonyStyle $io): void
    {
        $io->writeln('Exporting to XML format...');
        
        $xml = new \SimpleXMLElement('<export></export>');
        $xml->addAttribute('timestamp', date('Y-m-d H:i:s'));
        $xml->addAttribute('records_count', count($data));
        $xml->addAttribute('format', 'xml');
        
        $dataNode = $xml->addChild('data');
        
        foreach ($data as $record) {
            $recordNode = $dataNode->addChild('record');
            $this->arrayToXml($record, $recordNode);
        }
        
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());
        $dom->save($outputFile);
    }

    private function arrayToXml(array $data, \SimpleXMLElement $xml): void
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $child = $xml->addChild($key);
                $this->arrayToXml($value, $child);
            } else {
                $xml->addChild($key, htmlspecialchars((string) $value));
            }
        }
    }

    private function getFileExtension(string $format): string
    {
        return match ($format) {
            'json' => 'json',
            'csv' => 'csv',
            'xml' => 'xml',
            default => 'txt'
        };
    }
}
