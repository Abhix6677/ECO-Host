<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use ZipArchive;
use RuntimeException;

class ZipValidationService
{
    /**
     * Maximum allowed extracted size in bytes (500 MB)
     */
    private const MAX_EXTRACTED_SIZE_BYTES = 524288000;

    /**
     * Maximum number of file entries allowed inside a zip (10,000 files)
     */
    private const MAX_FILE_ENTRIES = 10000;

    /**
     * Maximum allowed compression ratio (uncompressed / compressed).
     * Entries above this are treated as zip bombs.
     */
    private const MAX_COMPRESSION_RATIO = 100;

    /**
     * Universal dangerous binary, OS script, and compiled library extensions
     * that are strictly rejected across all runtimes.
     */
    private const MALICIOUS_BINARY_EXTENSIONS = [
        'exe', 'bat', 'cmd', 'com', 'msi', 'scr', 'vbs', 'ps1', 'psm1', 'psd1',
        'dll', 'so', 'dylib',
        'jar', 'war', 'class',
        'asp', 'aspx', 'cfm', 'cgi',
    ];

    /**
     * Script extensions forbidden strictly inside static websites.
     */
    private const STATIC_FORBIDDEN_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'py', 'pyc', 'rb', 'pl', 'lua', 'sh', 'bash', 'zsh', 'fish',
    ];

    /**
     * Validate the uploaded ZIP file and extract it to the target directory.
     *
     * @param UploadedFile $file         The uploaded zip file
     * @param string       $dest         Absolute path where content should be extracted
     * @param string       $expectedType Expected runtime type ('auto', 'static', 'php', 'laravel', 'nodejs', 'python')
     *
     * @return array{fileCount: int, totalSizeKb: int, detectedType: string, suggestedDocroot: string|null, entryPoint: string|null, fileList: array<string>}
     *
     * @throws RuntimeException on any validation or extraction failure
     */
    public function validateAndExtract(UploadedFile $file, string $dest, string $expectedType = 'auto'): array
    {
        @ini_set('max_execution_time', '0');
        @set_time_limit(0);

        $zip = new ZipArchive();

        if ($zip->open($file->getRealPath()) !== true) {
            throw new RuntimeException('The uploaded file is not a valid ZIP archive or is corrupted.');
        }

        $allEntries = [];
        $totalBytes = 0;

        try {
            $numFiles = $zip->count();

            // -------------------------------------------------------
            // PRE-EXTRACTION SCAN & INTEGRITY VERIFICATION
            // -------------------------------------------------------
            if ($numFiles === 0) {
                throw new RuntimeException('The uploaded ZIP archive is empty.');
            }

            if ($numFiles > self::MAX_FILE_ENTRIES) {
                throw new RuntimeException(
                    "ZIP contains too many files ({$numFiles}). Maximum allowed is " . self::MAX_FILE_ENTRIES . "."
                );
            }

            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);

                // Zip bomb protection: check uncompressed size
                $totalBytes += $stat['size'];
                if ($totalBytes > self::MAX_EXTRACTED_SIZE_BYTES) {
                    throw new RuntimeException(
                        'ZIP archive exceeds the maximum allowed extracted size of 500 MB. ' .
                        'This may be a zip bomb or an oversized archive.'
                    );
                }

                // Zip bomb protection: reject extreme compression ratios
                if (!empty($stat['size']) && !empty($stat['comp_size']) && ($stat['size'] / $stat['comp_size']) > self::MAX_COMPRESSION_RATIO) {
                    throw new RuntimeException(
                        "Suspicious compression ratio detected in ZIP entry: \"{$stat['name']}\". Upload rejected."
                    );
                }

                $entryName = $stat['name'];

                // Path traversal / NUL-byte protection: reject any entry with
                // ../, absolute paths, or a NUL byte in its name
                if (
                    str_contains($entryName, chr(0)) ||
                    str_contains($entryName, '../') ||
                    str_contains($entryName, '..\\') ||
                    str_starts_with($entryName, '/') ||
                    str_starts_with($entryName, '\\') ||
                    (strlen($entryName) >= 2 && ctype_alpha($entryName[0]) && $entryName[1] === ':')
                ) {
                    throw new RuntimeException(
                        "Path traversal attempt detected in ZIP entry: \"{$entryName}\". Upload rejected."
                    );
                }

                // Skip directories
                if (str_ends_with($entryName, '/') || str_ends_with($entryName, '\\')) {
                    continue;
                }

                // Filter out universally malicious binaries
                $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                if (in_array($ext, self::MALICIOUS_BINARY_EXTENSIONS, true)) {
                    // Dangerous OS executables / binaries (.exe, .bat, etc.) are excluded from deployment
                    // without failing legitimate framework projects (e.g. vendor/bin scripts on Windows).
                    continue;
                }

                $allEntries[] = $entryName;
            }

            if (empty($allEntries)) {
                throw new RuntimeException('The uploaded ZIP archive contains no valid deployable files.');
            }

            // -------------------------------------------------------
            // DETECT OR VALIDATE RUNTIME TYPE
            // -------------------------------------------------------
            $detected = $this->analyzeArchiveStructure($allEntries, $expectedType);
            $runtimeType      = $detected['type'];
            $suggestedDocroot = $detected['docroot'];
            $entryPoint       = $detected['entryPoint'];

            // If static or explicitly requested static: enforce no server-side script files
            if ($runtimeType === 'static' || $expectedType === 'static') {
                foreach ($allEntries as $entry) {
                    $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                    if (in_array($ext, self::STATIC_FORBIDDEN_EXTENSIONS, true)) {
                        throw new RuntimeException(
                            "Forbidden file type detected: \".{$ext}\" files are not allowed for security reasons in static hosting."
                        );
                    }
                }
            }

            // Validate mandatory entry points based on final runtime type
            $this->validateRuntimeEntryPoint($runtimeType, $allEntries, $expectedType);

            // -------------------------------------------------------
            // SAFE EXTRACTION
            // -------------------------------------------------------
            if (!is_dir($dest)) {
                mkdir($dest, 0755, true);
            }

            @ini_set('memory_limit', '1024M');
            $realDest = realpath($dest);

            // Fast path: use system tar/unzip if available (10x-50x faster for large archives with thousands of files)
            $extractedViaFastPath = false;
            $zipRealPath = $file->getRealPath();

            if (!empty($zipRealPath) && file_exists($zipRealPath)) {
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    $tarCmd = sprintf('tar.exe -xf %s -C %s 2>nul', escapeshellarg($zipRealPath), escapeshellarg($dest));
                    @exec($tarCmd, $tarOut, $tarRet);
                    if ($tarRet === 0) {
                        $extractedViaFastPath = true;
                    }
                } else {
                    $tarCmd = sprintf('tar -xf %s -C %s 2>/dev/null || unzip -q -o %s -d %s 2>/dev/null',
                        escapeshellarg($zipRealPath), escapeshellarg($dest),
                        escapeshellarg($zipRealPath), escapeshellarg($dest)
                    );
                    @exec($tarCmd, $tarOut, $tarRet);
                    if ($tarRet === 0) {
                        $extractedViaFastPath = true;
                    }
                }
            }

            if ($extractedViaFastPath) {
                // Purge dangerous binaries / OS scripts from the extracted directory
                $this->purgeForbiddenFiles($dest, self::MALICIOUS_BINARY_EXTENSIONS);
                if ($runtimeType === 'static' || $expectedType === 'static') {
                    $this->purgeForbiddenFiles($dest, self::STATIC_FORBIDDEN_EXTENSIONS);
                }
            } else {
                // Secondary fast path: native ZipArchive::extractTo
                $extractToSuccess = @$zip->extractTo($dest);
                if ($extractToSuccess) {
                    $this->purgeForbiddenFiles($dest, self::MALICIOUS_BINARY_EXTENSIONS);
                    if ($runtimeType === 'static' || $expectedType === 'static') {
                        $this->purgeForbiddenFiles($dest, self::STATIC_FORBIDDEN_EXTENSIONS);
                    }
                } else {
                    // Fallback: Stream-by-stream extraction with directory caching & execution time extensions
                    $createdDirs = [$realDest => true];
                    for ($i = 0; $i < $numFiles; $i++) {
                        if ($i % 200 === 0) {
                            @set_time_limit(0);
                        }

                        $stat      = $zip->statIndex($i);
                        $entryName = $stat['name'];

                        // Skip dangerous binaries
                        $ext = strtolower(pathinfo($entryName, PATHINFO_EXTENSION));
                        if (in_array($ext, self::MALICIOUS_BINARY_EXTENSIONS, true)) {
                            continue;
                        }

                        $normalised = $this->normalisePath($dest . DIRECTORY_SEPARATOR . $entryName);

                        $checkNormalised = PHP_OS_FAMILY === 'Windows' ? strtolower($normalised) : $normalised;
                        $checkDest       = PHP_OS_FAMILY === 'Windows' ? strtolower($realDest . DIRECTORY_SEPARATOR) : ($realDest . DIRECTORY_SEPARATOR);

                        if (!str_starts_with($checkNormalised, $checkDest)) {
                            throw new RuntimeException("Unsafe path detected during extraction: \"{$entryName}\".");
                        }

                        if (str_ends_with($entryName, '/') || str_ends_with($entryName, '\\')) {
                            if (!isset($createdDirs[$normalised])) {
                                if (!is_dir($normalised)) {
                                    mkdir($normalised, 0755, true);
                                }
                                $createdDirs[$normalised] = true;
                            }
                            continue;
                        }

                        $parentDir = dirname($normalised);
                        if (!isset($createdDirs[$parentDir])) {
                            if (!is_dir($parentDir)) {
                                mkdir($parentDir, 0755, true);
                            }
                            $createdDirs[$parentDir] = true;
                        }

                        $stream = $zip->getStream($entryName);
                        if ($stream === false) {
                            continue;
                        }

                        $out = fopen($normalised, 'wb');
                        if ($out !== false) {
                            stream_copy_to_stream($stream, $out);
                            fclose($out);
                        }
                        fclose($stream);
                    }
                }
            }

        } finally {
            $zip->close();
        }

        // Auto-unwrap single top-level directory (e.g. GitHub repo-main/)
        $this->autoUnwrapTopLevelFolder($dest, $runtimeType);

        // Calculate actual extracted size
        $actualBytes = $this->calculateDirSize($dest);
        $sizeKb      = (int) ceil($actualBytes / 1024);
        $fileCount   = iterator_count(
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dest, \FilesystemIterator::SKIP_DOTS))
        );

        return [
            'fileCount'        => $fileCount,
            'totalSizeKb'      => $sizeKb,
            'detectedType'     => $runtimeType,
            'suggestedDocroot' => $suggestedDocroot,
            'entryPoint'       => $entryPoint,
            'fileList'         => $allEntries,
        ];
    }

    /**
     * Inspect file list and identify tech stack / framework runtime.
     *
     * @param array<string> $entries
     * @param string        $expectedType
     * @return array{type: string, docroot: string|null, entryPoint: string|null}
     */
    private function analyzeArchiveStructure(array $entries, string $expectedType): array
    {
        $normalized = array_map(fn($p) => strtolower(str_replace('\\', '/', $p)), $entries);

        $hasArtisan         = false;
        $hasComposer        = false;
        $hasPublicIndexPhp  = false;
        $hasRootIndexPhp    = false;
        $hasAnyPhp          = false;
        $hasPackageJson     = false;
        $hasNodeServer      = false;
        $hasPythonApp       = false;
        $hasRequirements    = false;
        $hasIndexHtml       = false;

        foreach ($normalized as $path) {
            $base = basename($path);
            $ext  = pathinfo($path, PATHINFO_EXTENSION);

            if ($base === 'artisan') {
                $hasArtisan = true;
            }
            if ($base === 'composer.json') {
                $hasComposer = true;
            }
            if ($path === 'public/index.php' || str_ends_with($path, '/public/index.php')) {
                $hasPublicIndexPhp = true;
            }
            if ($base === 'index.php') {
                $hasRootIndexPhp = true;
            }
            if ($ext === 'php') {
                $hasAnyPhp = true;
            }
            if ($base === 'package.json') {
                $hasPackageJson = true;
            }
            if (in_array($base, ['server.js', 'app.js', 'index.js', 'main.js'], true)) {
                $hasNodeServer = true;
            }
            if (in_array($base, ['app.py', 'main.py', 'server.py', 'wsgi.py', 'manage.py'], true)) {
                $hasPythonApp = true;
            }
            if ($base === 'requirements.txt') {
                $hasRequirements = true;
            }
            if ($base === 'index.html' || $base === 'index.htm') {
                $hasIndexHtml = true;
            }
        }

        // If user explicitly specified runtime (other than 'auto')
        if ($expectedType !== 'auto' && !empty($expectedType)) {
            $docroot = ($expectedType === 'laravel' || $hasPublicIndexPhp) ? 'public' : null;
            $entry = match ($expectedType) {
                'laravel' => $hasPublicIndexPhp ? 'public/index.php' : 'artisan',
                'php'     => $hasRootIndexPhp ? 'index.php' : ($hasPublicIndexPhp ? 'public/index.php' : null),
                'nodejs'  => $hasPackageJson ? 'package.json' : ($hasNodeServer ? 'server.js' : null),
                'python'  => $hasPythonApp ? 'app.py' : ($hasRequirements ? 'requirements.txt' : null),
                default   => 'index.html',
            };

            return [
                'type'       => $expectedType,
                'docroot'    => $docroot,
                'entryPoint' => $entry,
            ];
        }

        // Auto-detection hierarchy:
        // 1. Laravel framework
        if ($hasArtisan || ($hasComposer && $hasPublicIndexPhp)) {
            return [
                'type'       => 'laravel',
                'docroot'    => 'public',
                'entryPoint' => 'public/index.php',
            ];
        }

        // 2. Node.js application
        if ($hasPackageJson && !$hasAnyPhp) {
            return [
                'type'       => 'nodejs',
                'docroot'    => null,
                'entryPoint' => $hasNodeServer ? 'server.js' : 'package.json',
            ];
        }

        // 3. Python application
        if (($hasPythonApp || $hasRequirements) && !$hasAnyPhp) {
            return [
                'type'       => 'python',
                'docroot'    => null,
                'entryPoint' => $hasPythonApp ? 'app.py' : 'requirements.txt',
            ];
        }

        // 4. Vanilla PHP application
        if ($hasRootIndexPhp || ($hasAnyPhp && !$hasIndexHtml)) {
            return [
                'type'       => 'php',
                'docroot'    => $hasPublicIndexPhp ? 'public' : null,
                'entryPoint' => $hasRootIndexPhp ? 'index.php' : ($hasPublicIndexPhp ? 'public/index.php' : null),
            ];
        }

        // 5. Static website (pure HTML/CSS/JS without PHP entrypoints)
        if ($hasIndexHtml) {
            return [
                'type'       => 'static',
                'docroot'    => null,
                'entryPoint' => 'index.html',
            ];
        }

        // Fallback to static if no dynamic landmarks identified
        return [
            'type'       => 'static',
            'docroot'    => null,
            'entryPoint' => null,
        ];
    }

    /**
     * Verify the existence of the required entry point for the target runtime.
     *
     * @param string        $runtimeType
     * @param array<string> $entries
     * @param string        $expectedType
     * @throws RuntimeException
     */
    private function validateRuntimeEntryPoint(string $runtimeType, array $entries, string $expectedType): void
    {
        $normalized = array_map(fn($p) => strtolower(str_replace('\\', '/', $p)), $entries);

        $hasIndexHtml = false;
        $hasIndexPhp  = false;
        $hasPublicIndexPhp = false;
        $hasArtisan = false;
        $hasComposer = false;
        $hasNodeEntry = false;
        $hasPythonEntry = false;

        foreach ($normalized as $p) {
            $base = basename($p);
            if ($base === 'index.html' || $base === 'index.htm') {
                $hasIndexHtml = true;
            }
            if ($base === 'index.php') {
                $hasIndexPhp = true;
            }
            if ($p === 'public/index.php' || str_ends_with($p, '/public/index.php')) {
                $hasPublicIndexPhp = true;
            }
            if ($base === 'artisan') {
                $hasArtisan = true;
            }
            if ($base === 'composer.json') {
                $hasComposer = true;
            }
            if ($base === 'package.json' || in_array($base, ['server.js', 'app.js', 'index.js', 'main.js'], true)) {
                $hasNodeEntry = true;
            }
            if ($base === 'requirements.txt' || in_array($base, ['app.py', 'main.py', 'server.py', 'wsgi.py', 'manage.py'], true)) {
                $hasPythonEntry = true;
            }
        }

        if ($runtimeType === 'static') {
            if (!$hasIndexHtml) {
                throw new RuntimeException(
                    'Your ZIP archive must contain an "index.html" file. ' .
                    'This is required as the entry point for your static website.'
                );
            }
        } elseif ($runtimeType === 'php') {
            if (!$hasIndexPhp && !$hasPublicIndexPhp) {
                throw new RuntimeException(
                    'Your PHP application must contain an "index.php" file (at the root or in "public/"). ' .
                    'This is required as the entry point for your PHP application.'
                );
            }
        } elseif ($runtimeType === 'laravel') {
            if (!$hasArtisan && !$hasComposer && !$hasPublicIndexPhp) {
                throw new RuntimeException(
                    'Your Laravel application must contain an "artisan" file or "composer.json" and "public/index.php".'
                );
            }
        } elseif ($runtimeType === 'nodejs') {
            if (!$hasNodeEntry) {
                throw new RuntimeException(
                    'Your Node.js application must contain a "package.json", "server.js", or "app.js" entry point.'
                );
            }
        } elseif ($runtimeType === 'python') {
            if (!$hasPythonEntry) {
                throw new RuntimeException(
                    'Your Python application must contain an "app.py", "main.py", or "requirements.txt" entry point.'
                );
            }
        }
    }

    /**
     * Auto-unwrap single top-level wrapper directory (e.g. GitHub archive `reponame-main/`),
     * clean macOS junk, normalize entrypoint casing, and ensure site files sit at root.
     */
    private function autoUnwrapTopLevelFolder(string $dest, string $runtimeType): void
    {
        // 1. Clean macOS junk (__MACOSX, .DS_Store)
        $macOsx = $dest . DIRECTORY_SEPARATOR . '__MACOSX';
        if (is_dir($macOsx)) {
            $this->deleteDirRecursively($macOsx);
        }
        $dsStore = $dest . DIRECTORY_SEPARATOR . '.DS_Store';
        if (file_exists($dsStore)) {
            @unlink($dsStore);
        }

        // 2. Normalize entry point casing if needed
        foreach (scandir($dest) as $item) {
            if (strtolower($item) === 'index.html' && $item !== 'index.html') {
                rename($dest . DIRECTORY_SEPARATOR . $item, $dest . DIRECTORY_SEPARATOR . 'index.html');
            }
            if (strtolower($item) === 'index.php' && $item !== 'index.php') {
                rename($dest . DIRECTORY_SEPARATOR . $item, $dest . DIRECTORY_SEPARATOR . 'index.php');
            }
        }

        if ($this->hasRootEntrypoint($dest, $runtimeType)) {
            return;
        }

        // 3. Unwrap single-folder wrapper hierarchy (e.g. reponame-main/ or site-folder/)
        while (!$this->hasRootEntrypoint($dest, $runtimeType)) {
            $items = array_values(array_diff(scandir($dest), ['.', '..', '__MACOSX', '.DS_Store']));
            if (count($items) === 1) {
                $subDirPath = $dest . DIRECTORY_SEPARATOR . $items[0];
                if (is_dir($subDirPath)) {
                    $subItems = array_diff(scandir($subDirPath), ['.', '..']);
                    foreach ($subItems as $subItem) {
                        rename(
                            $subDirPath . DIRECTORY_SEPARATOR . $subItem,
                            $dest . DIRECTORY_SEPARATOR . $subItem
                        );
                    }
                    @rmdir($subDirPath);
                    continue;
                }
            }
            break;
        }

        // 4. If still no entrypoint at root, promote first subfolder containing the entrypoint
        if (!$this->hasRootEntrypoint($dest, $runtimeType)) {
            $targetBasename = match ($runtimeType) {
                'php'     => 'index.php',
                'laravel' => 'artisan',
                'nodejs'  => 'package.json',
                'python'  => 'app.py',
                default   => 'index.html',
            };

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dest, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                if (!$item->isDir() && strtolower($item->getFilename()) === $targetBasename) {
                    $dirWithEntry = $item->getPath();
                    if ($dirWithEntry !== $dest) {
                        $subFiles = array_diff(scandir($dirWithEntry), ['.', '..']);
                        foreach ($subFiles as $subFile) {
                            $targetPath = $dest . DIRECTORY_SEPARATOR . $subFile;
                            if (!file_exists($targetPath)) {
                                rename($dirWithEntry . DIRECTORY_SEPARATOR . $subFile, $targetPath);
                            }
                        }
                    }
                    break;
                }
            }
        }
    }

    /**
     * Check if the root directory contains an entrypoint for the target runtime.
     */
    private function hasRootEntrypoint(string $dir, string $runtimeType): bool
    {
        return match ($runtimeType) {
            'static'  => file_exists($dir . DIRECTORY_SEPARATOR . 'index.html'),
            'php'     => file_exists($dir . DIRECTORY_SEPARATOR . 'index.php') || file_exists($dir . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'index.php'),
            'laravel' => file_exists($dir . DIRECTORY_SEPARATOR . 'artisan') || file_exists($dir . DIRECTORY_SEPARATOR . 'composer.json'),
            'nodejs'  => file_exists($dir . DIRECTORY_SEPARATOR . 'package.json') || file_exists($dir . DIRECTORY_SEPARATOR . 'server.js') || file_exists($dir . DIRECTORY_SEPARATOR . 'app.js'),
            'python'  => file_exists($dir . DIRECTORY_SEPARATOR . 'app.py') || file_exists($dir . DIRECTORY_SEPARATOR . 'main.py') || file_exists($dir . DIRECTORY_SEPARATOR . 'requirements.txt'),
            default   => file_exists($dir . DIRECTORY_SEPARATOR . 'index.html') || file_exists($dir . DIRECTORY_SEPARATOR . 'index.php'),
        };
    }

    /**
     * Recursively delete directory.
     */
    private function deleteDirRecursively(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileinfo) {
            $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
            @$todo($fileinfo->getRealPath());
        }
        @rmdir($dir);
    }

    /**
     * Normalise a file system path without requiring the path to exist yet.
     */
    private function normalisePath(string $path): string
    {
        $parts    = [];
        $segments = preg_split('/[\\/\\\\]+/', $path);

        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($parts);
            } else {
                $parts[] = $seg;
            }
        }

        $sep    = DIRECTORY_SEPARATOR;
        $result = implode($sep, $parts);

        if (str_starts_with($path, DIRECTORY_SEPARATOR) || str_starts_with($path, '/')) {
            $result = $sep . $result;
        }

        return $result;
    }

    /**
     * Recursively calculate total bytes of files in a directory.
     */
    private function calculateDirSize(string $dir): int
    {
        $total = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile()) {
                $total += $file->getSize();
            }
        }
        return $total;
    }

    /**
     * Recursively scan directory and purge any forbidden files (e.g. .bat, .exe, OS scripts).
     *
     * @param string $dir
     * @param array<string> $forbiddenExtensions
     */
    private function purgeForbiddenFiles(string $dir, array $forbiddenExtensions): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $forbiddenLookup = array_flip(array_map('strtolower', $forbiddenExtensions));

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $ext = strtolower(pathinfo($item->getFilename(), PATHINFO_EXTENSION));
                if (isset($forbiddenLookup[$ext])) {
                    @unlink($item->getRealPath());
                }
            }
        }
    }
}
