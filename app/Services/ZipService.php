<?php
/**
 * ZIP Archive Service for batch downloads
 */

namespace App\Services;

class ZipService
{
    /**
     * Create a ZIP archive from a list of file paths.
     *
     * @param array<int, array{path: string, name: string}> $files
     */
    public function create(array $files, string $zipPath): bool
    {
        if (!class_exists(\ZipArchive::class)) {
            return false;
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $added = 0;
        foreach ($files as $file) {
            if (!empty($file['path']) && file_exists($file['path'])) {
                $zip->addFile($file['path'], $file['name'] ?? basename($file['path']));
                $added++;
            }
        }

        $zip->close();
        return $added > 0 && file_exists($zipPath);
    }
}
