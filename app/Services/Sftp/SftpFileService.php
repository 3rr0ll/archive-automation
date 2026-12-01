<?php

namespace App\Services\Sftp;

use Illuminate\Support\Facades\Log;
use phpseclib3\Net\SFTP;
use RuntimeException;

class SftpFileService
{
    public function __construct(
        private SftpConnectionFactory $connectionFactory,
    ) {}

    /**
     * List files and folders in a remote directory.
     *
     * @return array<int, array{name: string, path: string, type: string, size: int, mtime: int}>
     */
    public function listDirectory(string $host, string $remoteDir): array
    {
        $this->guardPath($remoteDir);

        $client = $this->connectionFactory->connect($host);

        if (! $client->is_dir($remoteDir)) {
            throw new RuntimeException("Directory not found: {$remoteDir}");
        }

        $rawList = $client->rawlist($remoteDir);
        if ($rawList === false) {
            throw new RuntimeException("Could not read directory: {$remoteDir}");
        }

        $items = [];
        foreach ($rawList as $filename => $info) {
            if ($filename === '.' || $filename === '..') {
                continue;
            }

            $fullPath = rtrim($remoteDir, '/').'/'.$filename;
            $isDir = isset($info['type']) && $info['type'] === NET_SFTP_TYPE_DIRECTORY;

            $items[] = [
                'name' => (string) $filename,
                'path' => $fullPath,
                'type' => $isDir ? 'directory' : 'file',
                'size' => (int) ($info['size'] ?? 0),
                'mtime' => (int) ($info['mtime'] ?? 0),
            ];
        }

        // Sort: directories first, then alphabetically
        usort($items, function ($a, $b) {
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'directory' ? -1 : 1;
            }

            return strcasecmp($a['name'], $b['name']);
        });

        return $items;
    }

    /**
     * Read the contents of a remote file.
     */
    public function readFile(string $host, string $filePath): string
    {
        $this->guardPath($filePath);

        $client = $this->connectionFactory->connect($host);

        if (! $client->is_file($filePath)) {
            throw new RuntimeException("File not found: {$filePath}");
        }

        // 10MB safety limit for in-browser editing
        $size = $client->filesize($filePath);
        if ($size !== false && $size > 10 * 1024 * 1024) {
            throw new RuntimeException('File is too large to open in the editor (max 10MB).');
        }

        $content = $client->get($filePath);
        if ($content === false) {
            throw new RuntimeException("Could not read file: {$filePath}");
        }

        return $content;
    }

    /**
     * Read a remote file when it exists; return null when it does not.
     */
    public function readFileIfExists(string $host, string $filePath): ?string
    {
        $this->guardPath($filePath);

        $client = $this->connectionFactory->connect($host);

        if (! $client->is_file($filePath)) {
            return null;
        }

        $size = $client->filesize($filePath);
        if ($size !== false && $size > 10 * 1024 * 1024) {
            throw new RuntimeException('File is too large to open in the editor (max 10MB).');
        }

        $content = $client->get($filePath);
        if ($content === false) {
            throw new RuntimeException("Could not read file: {$filePath}");
        }

        return $content;
    }

    /**
     * Check if a remote file exists.
     */
    public function fileExists(string $host, string $filePath): bool
    {
        $this->guardPath($filePath);

        $client = $this->connectionFactory->connect($host);

        return $client->is_file($filePath);
    }

    /**
     * Get remote file permissions (e.g. 0644), or null if file does not exist.
     */
    public function getFilePermissions(string $host, string $filePath): ?int
    {
        $this->guardPath($filePath);

        $client = $this->connectionFactory->connect($host);

        if (! $client->is_file($filePath)) {
            return null;
        }

        $stat = $client->stat($filePath);

        return isset($stat['mode']) ? ((int) $stat['mode'] & 0777) : null;
    }

    /**
     * Write contents to a remote file, optionally restoring/setting file permissions.
     */
    public function writeFile(string $host, string $filePath, string $content, ?int $permissions = null): void
    {
        $this->guardPath($filePath);

        $client = $this->connectionFactory->connect($host);

        $dir = dirname($filePath);
        if (! $client->is_dir($dir) && ! $client->mkdir($dir, -1, true)) {
            throw new RuntimeException("Could not create parent directory: {$dir}");
        }

        if (! $client->put($filePath, $content)) {
            throw new RuntimeException("Failed to save file: {$filePath}");
        }

        if ($permissions !== null) {
            $client->chmod($permissions, $filePath);
        }
    }

    /**
     * Create a remote directory recursively.
     */
    public function createDirectory(string $host, string $dirPath): void
    {
        $this->guardPath($dirPath);

        $client = $this->connectionFactory->connect($host);

        if ($client->is_dir($dirPath)) {
            throw new RuntimeException('Folder already exists.');
        }

        if ($client->is_file($dirPath)) {
            throw new RuntimeException('A file with that name already exists.');
        }

        if (! $client->mkdir($dirPath, -1, true)) {
            throw new RuntimeException("Could not create folder: {$dirPath}");
        }
    }

    /**
     * Rename a remote file or directory.
     */
    public function renamePath(string $host, string $oldPath, string $newPath): void
    {
        $this->guardPath($oldPath);
        $this->guardPath($newPath);

        if ($oldPath === $newPath) {
            return;
        }

        $client = $this->connectionFactory->connect($host);

        if (! $client->file_exists($oldPath)) {
            throw new RuntimeException("Source path not found: {$oldPath}");
        }

        if ($client->file_exists($newPath)) {
            throw new RuntimeException('A file or folder with that name already exists.');
        }

        $parentDir = dirname($newPath);
        if (! $client->is_dir($parentDir) && ! $client->mkdir($parentDir, -1, true)) {
            throw new RuntimeException("Could not create parent directory: {$parentDir}");
        }

        if (! $client->rename($oldPath, $newPath)) {
            throw new RuntimeException("Could not rename {$oldPath} to {$newPath}");
        }
    }

    /**
     * Create an archive (ZIP or tar.gz) on the remote server directly.
     * Returns metadata: [ 'path' => string, 'size' => int, 'format' => 'zip'|'tar.gz' ]
     *
     * @return array{path: string, size: int, format: string}
     */
    public function createRemoteArchive(string $host, string $remoteDir, string $zipBasename = 'archive'): array
    {
        $this->guardPath($remoteDir);
        @set_time_limit(300);

        $remoteDirClean = rtrim(str_replace('\\', '/', $remoteDir), '/');
        $sftp = $this->connectionFactory->connect($host);
        $remoteTempZip = "/tmp/{$zipBasename}_".uniqid().'.zip';

        // Execute zip in the target directory; if zip is unavailable, fallback to tar.gz
        $cmd = sprintf(
            'cd %s && if command -v zip >/dev/null 2>&1; then zip -rq %s . -x ".*"; elif command -v tar >/dev/null 2>&1; then tar -czf %s.tar.gz .; fi',
            escapeshellarg($remoteDirClean),
            escapeshellarg($remoteTempZip),
            escapeshellarg($remoteTempZip)
        );
        $output = $sftp->exec($cmd);
        $exitStatus = $sftp->getExitStatus();

        if ($sftp->is_file($remoteTempZip)) {
            $size = (int) $sftp->filesize($remoteTempZip);
            if ($size > 0) {
                return [
                    'path' => $remoteTempZip,
                    'size' => $size,
                    'format' => 'zip',
                ];
            }
        }

        $remoteTarGz = $remoteTempZip.'.tar.gz';
        if ($sftp->is_file($remoteTarGz)) {
            $size = (int) $sftp->filesize($remoteTarGz);
            if ($size > 0) {
                return [
                    'path' => $remoteTarGz,
                    'size' => $size,
                    'format' => 'tar.gz',
                ];
            }
        }

        throw new RuntimeException("Failed to generate archive on remote server. Exit: {$exitStatus}. Output: {$output}");
    }

    /**
     * Stream a remote file directly to an output stream (e.g. php://output) in chunks,
     * then delete the remote file.
     *
     * @param  callable(string): void|null  $chunkCallback  Optional custom handler per chunk
     */
    public function streamRemoteFile(string $host, string $remoteFilePath, ?callable $chunkCallback = null, bool $deleteAfter = true): void
    {
        $sftp = $this->connectionFactory->connect($host);

        try {
            $handler = $chunkCallback ?? function (string $chunk) {
                echo $chunk;
                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                flush();
            };

            $sftp->get($remoteFilePath, $handler);
        } finally {
            if ($deleteAfter) {
                try {
                    $sftp->delete($remoteFilePath);
                } catch (\Throwable $e) {
                    Log::warning('Failed to delete temporary remote archive: '.$e->getMessage());
                }
            }
        }
    }

    /**
     * Download an entire remote directory as a local temporary ZIP or tar.gz file.
     *
     * @return string Path to the temporary file
     */
    public function downloadDirectoryAsZip(string $host, string $remoteDir, string $zipBasename = 'archive'): string
    {
        $this->guardPath($remoteDir);

        // Increase execution time for zip creation
        @set_time_limit(300);

        $remoteDirClean = rtrim(str_replace('\\', '/', $remoteDir), '/');

        // Approach 1 (Fastest): Execute zip natively on the remote Linux server via SSH/SFTP
        try {
            $archive = $this->createRemoteArchive($host, $remoteDirClean, $zipBasename);
            $sftp = $this->connectionFactory->connect($host);
            $extension = $archive['format'] === 'tar.gz' ? '.tar.gz' : '.zip';
            $localFile = tempnam(sys_get_temp_dir(), 'arch_').$extension;

            $sftp->get($archive['path'], $localFile);
            $sftp->delete($archive['path']);

            return $localFile;
        } catch (\Throwable $e) {
            Log::warning('Remote SSH/SFTP zip failed, attempting SFTP fallback: '.$e->getMessage());
        }

        // Approach 2 (Fallback): SFTP recursive file fetch
        $client = $this->connectionFactory->connect($host);

        if (! $client->is_dir($remoteDirClean)) {
            throw new RuntimeException("Directory not found: {$remoteDirClean}");
        }

        $tempZipPath = tempnam(sys_get_temp_dir(), 'zip_').'.zip';
        $zip = new \ZipArchive;

        if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Failed to create local zip archive.');
        }

        $addDirToZip = function ($dir) use (&$addDirToZip, $client, $zip, $remoteDirClean) {
            $rawList = $client->rawlist($dir);
            if ($rawList === false) {
                return;
            }

            foreach ($rawList as $filename => $info) {
                if ($filename === '.' || $filename === '..') {
                    continue;
                }

                $fullPath = $dir.'/'.$filename;
                $relativePath = ltrim(substr($fullPath, strlen($remoteDirClean)), '/');
                $isDir = isset($info['type']) && $info['type'] === NET_SFTP_TYPE_DIRECTORY;

                if ($isDir) {
                    $zip->addEmptyDir($relativePath);
                    $addDirToZip($fullPath);
                } else {
                    $content = $client->get($fullPath);
                    if ($content !== false) {
                        $zip->addFromString($relativePath, $content);
                    }
                }
            }
        };

        $addDirToZip($remoteDirClean);
        $zip->close();

        return $tempZipPath;
    }

    /**
     * Prevent path traversal outside allowed root paths.
     */
    private function guardPath(string $path): void
    {
        $normalized = str_replace('\\', '/', $path);

        if (str_contains($normalized, '..')) {
            throw new RuntimeException('Path traversal is not permitted.');
        }

        /** @var list<string> $allowedRoots */
        $allowedRoots = config('services.sftp.allowed_roots', ['/home/runcloud']);

        $allowed = false;
        foreach ($allowedRoots as $root) {
            $root = rtrim(str_replace('\\', '/', $root), '/');
            if (str_starts_with($normalized, $root)) {
                $allowed = true;
                break;
            }
        }

        if (! $allowed) {
            throw new RuntimeException("Remote path [{$path}] is outside allowed directories.");
        }
    }
}
