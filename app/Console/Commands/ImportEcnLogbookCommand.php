<?php

namespace App\Console\Commands;

use App\Services\EcnImportService;
use Illuminate\Console\Command;

class ImportEcnLogbookCommand extends Command
{
    protected $signature = 'app:import-ecn-logbook {path=ECN logbook.xlsx}';
    protected $description = 'Import ECN Logbook entries from an Excel file (.xlsx)';

    public function handle(EcnImportService $importer)
    {
        $filePath = base_path($this->argument('path'));

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return 1;
        }

        $this->info("Importing ECN Logbook from {$filePath}...");

        try {
            $res = $importer->importFromFile($filePath);
            $this->info("Successfully imported {$res['imported']} new ECN records and updated {$res['updated']} records (Total: {$res['total']}).");
            return 0;
        } catch (\Throwable $e) {
            $this->error("Import failed: " . $e->getMessage());
            return 1;
        }
    }
}
