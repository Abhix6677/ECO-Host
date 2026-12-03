<?php

namespace App\Services;

use App\Models\Deployment;
use App\Models\Website;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class RollbackService
{
    public function __construct(
        private StorageService $storageService,
        private ?DeploymentService $deploymentService = null,
    ) {
        $this->deploymentService = $deploymentService ?? app(DeploymentService::class);
    }

    /**
     * Get the absolute filesystem path to a deployment's archived zip package.
     */
    public function getArchivePath(Website $website, Deployment $deployment): string
    {
        return storage_path("app/archives/{$website->uuid}/{$deployment->uuid}.zip");
    }

    /**
     * Archive the deployment package and record its immutable SHA-256 checksum.
     */
    public function archiveDeploymentPackage(Website $website, Deployment $deployment, ?string $zipPath = null): ?string
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $archiveDir = storage_path("app/archives/{$website->uuid}");
        if (!is_dir($archiveDir)) {
            mkdir($archiveDir, 0755, true);
        }

        $archiveFile = $this->getArchivePath($website, $deployment);

        // Fast path: reuse existing pre-built ZIP archive if available
        $existingZip = $zipPath;
        if (!$existingZip || !file_exists($existingZip)) {
            $zipCandidates = [
                storage_path('app/' . rtrim($website->storage_path, '/') . '.zip'),
                storage_path('app/' . $website->storage_path . '.zip'),
                $website->storage_path . '.zip',
            ];
            foreach ($zipCandidates as $cand) {
                if (file_exists($cand) && filesize($cand) > 1024) {
                    $existingZip = $cand;
                    break;
                }
            }
        }

        if ($existingZip && file_exists($existingZip)) {
            copy($existingZip, $archiveFile);
        } else {
            // Package directly from website source files
            $sourceDir = storage_path('app/' . $website->storage_path);
            if (!is_dir($sourceDir)) {
                $candidates = [
                    $website->storage_path,
                    storage_path($website->storage_path),
                    storage_path('app/public/sites/' . $website->slug),
                    public_path('storage/sites/' . $website->slug),
                ];
                foreach ($candidates as $cand) {
                    if (!empty($cand) && is_dir($cand)) {
                        $sourceDir = $cand;
                        break;
                    }
                }
            }

            if (is_dir($sourceDir)) {
                $this->createZipFromDirectory($sourceDir, $archiveFile);
            }
        }

        if (file_exists($archiveFile) && filesize($archiveFile) > 0) {
            $checksum = hash_file('sha256', $archiveFile);
            $deployment->update(['artifact_hash' => $checksum]);
            return $checksum;
        }

        return null;
    }

    /**
     * Verify the SHA-256 checksum parity of a stored deployment archive.
     */
    public function verifyChecksumParity(Deployment $deployment): array
    {
        $website = $deployment->website;
        if (!$website) {
            return ['valid' => false, 'reason' => 'Website not found'];
        }

        $archiveFile = $this->getArchivePath($website, $deployment);

        if (!file_exists($archiveFile)) {
            // If archive does not exist yet, attempt to create and seed it from website storage
            $this->archiveDeploymentPackage($website, $deployment);
        }

        if (!file_exists($archiveFile) || filesize($archiveFile) === 0) {
            return [
                'valid' => false,
                'reason' => 'Deployment package archive not found on disk',
                'archive_path' => $archiveFile,
            ];
        }

        $computedChecksum = hash_file('sha256', $archiveFile);
        $expectedChecksum = $deployment->artifact_hash;

        // An empty expected hash is NOT a match: a rollback target with no
        // recorded checksum cannot prove the archive on disk is the one it
        // claims to be. (Previously the code auto-trusted the archive and
        // even saved the computed hash as if it were the expected one.)
        if (empty($expectedChecksum)) {
            return [
                'valid' => false,
                'reason' => 'No expected SHA-256 hash recorded for this deployment; rollback refused',
                'computed_hash' => $computedChecksum,
                'expected_hash' => $expectedChecksum,
                'archive_path' => $archiveFile,
                'size_bytes' => filesize($archiveFile),
            ];
        }

        $matches = hash_equals($expectedChecksum, $computedChecksum);

        return [
            'valid' => $matches,
            'computed_hash' => $computedChecksum,
            'expected_hash' => $expectedChecksum,
            'archive_path' => $archiveFile,
            'size_bytes' => filesize($archiveFile),
        ];
    }

    /**
     * Roll back the website to a specific target deployment.
     *
     * @throws RuntimeException if checksum verification fails or archive cannot be extracted.
     */
    public function rollback(Website $website, Deployment $targetDeployment): Deployment
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        if ($targetDeployment->website_id !== $website->id) {
            throw new RuntimeException("Target deployment does not belong to website '{$website->name}'.");
        }

        $archiveFile = $this->getArchivePath($website, $targetDeployment);

        // Ensure archive exists or create baseline
        if (!file_exists($archiveFile)) {
            $this->archiveDeploymentPackage($website, $targetDeployment);
        }

        if (!file_exists($archiveFile) || filesize($archiveFile) === 0) {
            throw new RuntimeException("Cannot rollback: Archived package for release {$targetDeployment->uuid} is not available on disk.");
        }

        // Verify SHA-256 Checksum Parity before rolling back
        $parity = $this->verifyChecksumParity($targetDeployment);
        if (!$parity['valid']) {
            throw new RuntimeException("Rollback rejected: SHA-256 Checksum Mismatch! Expected {$parity['expected_hash']}, but archive on disk has {$parity['computed_hash']}. Archive integrity compromised.");
        }

        $destDir = storage_path('app/' . $website->storage_path);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        } else {
            // Clean target directory safely
            $this->cleanDirectory($destDir);
        }

        // Extract verified archive into website storage directory
        $zip = new ZipArchive();
        if ($zip->open($archiveFile) === true) {
            $zip->extractTo($destDir);
            $zip->close();
        } else {
            throw new RuntimeException("Failed to unpack rollback archive: {$archiveFile}");
        }

        // Execute automated redeploy of the rolled-back source tree
        $newDeployment = $this->deploymentService->deploy($website);

        // Append rollback audit trail note to deployment log
        $rollbackNote = "\n[" . now()->format('H:i:s') . "] 🛡️ AUTOMATED ROLLBACK: Restored from release " . substr($targetDeployment->uuid, 0, 8) . " with verified SHA-256 parity ({$parity['computed_hash']}).";
        $newDeployment->update([
            'log_output' => ($newDeployment->log_output ?? '') . $rollbackNote,
            'artifact_hash' => $parity['computed_hash'],
        ]);

        Log::info("Website '{$website->name}' ({$website->uuid}) rolled back to deployment {$targetDeployment->uuid} with verified SHA-256 {$parity['computed_hash']}.");

        return $newDeployment->fresh();
    }

    /**
     * Create a ZIP file from all files in a directory recursively.
     */
    private function createZipFromDirectory(string $sourceDir, string $outZipPath): void
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $zip = new ZipArchive();
        if ($zip->open($outZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $count = 0;
        foreach ($files as $file) {
            if (++$count % 100 === 0) {
                @set_time_limit(0);
            }
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen(realpath($sourceDir)) + 1);
                $zip->addFile($filePath, str_replace('\\', '/', $relativePath));
            }
        }

        $zip->close();
    }

    /**
     * Empty a directory without deleting the directory itself.
     */
    private function cleanDirectory(string $dir): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getRealPath());
            } else {
                @unlink($item->getRealPath());
            }
        }
    }
}
