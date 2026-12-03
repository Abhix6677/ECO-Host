<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class EcoHostBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ecohost:backup
                            {--include-storage : Include website files and uploaded packages from storage/sites}
                            {--output= : Custom destination directory for backup archive}
                            {--retention-days=7 : Number of days to retain old backups before pruning}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an atomic, verified backup of the database and website assets';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);
        $this->info("Starting EcoHost cluster backup...");

        $timestamp = now()->format('Y-m-d_His');
        $outputDir = $this->option('output') ?: storage_path('backups');

        if (!File::isDirectory($outputDir)) {
            File::makeDirectory($outputDir, 0755, true);
        }

        $tempDir = storage_path('temp/backup_' . $timestamp);
        File::makeDirectory($tempDir, 0755, true);

        try {
            // 1. Database Backup
            $this->line("Dumping database...");
            $connection = config('database.default');
            $dbDumpFile = $tempDir . '/database_' . $connection . '_' . $timestamp . '.sql';

            if ($connection === 'sqlite') {
                $sqlitePath = config('database.connections.sqlite.database');
                if (file_exists($sqlitePath)) {
                    $targetSqlite = $tempDir . '/database.sqlite';
                    // Attempt atomic VACUUM INTO if supported by SQLite 3.27+
                    try {
                        DB::statement("VACUUM INTO '{$targetSqlite}'");
                        $this->line("  ✓ Atomic SQLite VACUUM INTO successful.");
                    } catch (\Throwable $e) {
                        copy($sqlitePath, $targetSqlite);
                        $this->line("  ✓ SQLite database file copied.");
                    }
                } else {
                    $this->warn("  ! SQLite database file not found at {$sqlitePath}");
                }
            } else {
                // Generic SQL dump fallback for MySQL / Postgres
                // Schema builder needs no doctrine/dbal (not installed).
                // getTables() returns arrays in Laravel 11+ and objects in
                // older versions; normalise to plain table names either way.
                $tables = array_map(
                    fn ($table) => is_array($table) ? $table['name'] : $table->name,
                    DB::connection()->getSchemaBuilder()->getTables()
                );
                $sqlContent = "-- EcoHost Database Backup\n-- Generated: " . now()->toIso8601String() . "\n\n";
                foreach ($tables as $table) {
                    $rows = DB::table($table)->get()->toArray();
                    $sqlContent .= "-- Table: {$table} (" . count($rows) . " rows)\n";
                    foreach ($rows as $row) {
                        $rowArray = (array) $row;
                        $keys = array_keys($rowArray);
                        $values = array_map(function ($v) {
                            if ($v === null) return 'NULL';
                            return DB::getPdo()->quote((string) $v);
                        }, array_values($rowArray));
                        $sqlContent .= "INSERT INTO `{$table}` (`" . implode('`, `', $keys) . "`) VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $sqlContent .= "\n";
                }
                file_put_contents($dbDumpFile, $sqlContent);
                $this->line("  ✓ Database tables dumped.");
            }

            // 2. Storage Sites Backup (Optional)
            if ($this->option('include-storage')) {
                $this->line("Archiving website storage files...");
                $sitesDir = public_path('storage/sites');
                if (File::isDirectory($sitesDir)) {
                    $targetSites = $tempDir . '/sites';
                    File::copyDirectory($sitesDir, $targetSites);
                    $this->line("  ✓ Website storage files archived.");
                }
            }

            // 3. Manifest creation
            $manifest = [
                'created_at' => now()->toIso8601String(),
                'version' => '1.0',
                'app_env' => app()->environment(),
                'db_connection' => $connection,
                'include_storage' => (bool) $this->option('include-storage'),
            ];
            file_put_contents($tempDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));

            // 4. Create final ZIP archive
            $finalZipPath = $outputDir . "/ecohost_backup_{$timestamp}.zip";
            $zip = new ZipArchive();
            if ($zip->open($finalZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $files = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($files as $file) {
                    if (!$file->isDir()) {
                        $filePath = $file->getRealPath();
                        $relativePath = substr($filePath, strlen($tempDir) + 1);
                        $zip->addFile($filePath, $relativePath);
                    }
                }
                $zip->close();
            }

            // 5. Compute SHA-256 Checksum
            $checksum = hash_file('sha256', $finalZipPath);
            file_put_contents($finalZipPath . '.sha256', "{$checksum}  " . basename($finalZipPath));

            $sizeMb = round(filesize($finalZipPath) / (1024 * 1024), 2);
            $duration = round(microtime(true) - $startTime, 2);

            $this->info("Backup completed successfully in {$duration}s!");
            $this->table(
                ['Property', 'Value'],
                [
                    ['Archive File', $finalZipPath],
                    ['Archive Size', "{$sizeMb} MB"],
                    ['SHA-256', $checksum],
                    ['Storage Included', $this->option('include-storage') ? 'Yes' : 'No'],
                ]
            );

            // 6. Prune Old Backups
            $retentionDays = (int) $this->option('retention-days');
            if ($retentionDays > 0) {
                $cutoff = now()->subDays($retentionDays)->getTimestamp();
                $prunedCount = 0;
                foreach (File::files($outputDir) as $file) {
                    if ($file->getExtension() === 'zip' && str_starts_with($file->getFilename(), 'ecohost_backup_')) {
                        if ($file->getMTime() < $cutoff) {
                            File::delete($file->getPathname());
                            if (File::exists($file->getPathname() . '.sha256')) {
                                File::delete($file->getPathname() . '.sha256');
                            }
                            $prunedCount++;
                        }
                    }
                }
                if ($prunedCount > 0) {
                    $this->line("Pruned {$prunedCount} backup(s) older than {$retentionDays} days.");
                }
            }

            return Command::SUCCESS;
        } finally {
            // Cleanup temp directory
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }
}
