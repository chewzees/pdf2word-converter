<?php
/**
 * Upload Controller — handle PDF uploads with validation & encryption
 */

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Response;
use App\Models\Upload;
use App\Services\EncryptionService;
use App\Services\PdfConverter;

class UploadController extends BaseController
{
    private Upload $uploadModel;
    private EncryptionService $encryption;
    private PdfConverter $converter;

    public function __construct()
    {
        parent::__construct();
        $this->uploadModel = new Upload();
        $this->encryption = new EncryptionService();
        $this->converter = new PdfConverter();
    }

    /**
     * POST /api/upload — single or multiple PDF upload
     */
    public function upload(): void
    {
        if (empty($_FILES['files']) && empty($_FILES['file'])) {
            Response::error('No files uploaded', 400);
        }

        // Normalize to array of files
        $files = $this->normalizeFiles($_FILES['files'] ?? $_FILES['file']);

        if (count($files) > MAX_BATCH_FILES) {
            Response::error('Maximum ' . MAX_BATCH_FILES . ' files allowed per batch', 400);
        }

        $results = [];
        $errors = [];

        foreach ($files as $file) {
            $result = $this->processFile($file);
            if ($result['success']) {
                $results[] = $result['data'];
            } else {
                $errors[] = [
                    'name'    => $file['name'] ?? 'unknown',
                    'message' => $result['error'],
                ];
            }
        }

        if (empty($results) && !empty($errors)) {
            Response::error('All uploads failed', 400, $errors);
        }

        Response::success([
            'uploads' => $results,
            'errors'  => $errors,
            'count'   => count($results),
        ], count($results) . ' file(s) uploaded successfully');
    }

    /**
     * GET /api/upload/{id}
     */
    public function show(string $id): void
    {
        $upload = $this->uploadModel->find((int) $id);
        if (!$upload) {
            Response::error('Upload not found', 404);
        }
        Response::success($this->formatUpload($upload));
    }

    /**
     * GET /api/upload/{id}/preview — stream decrypted PDF for preview
     */
    public function preview(string $id): void
    {
        $upload = $this->uploadModel->find((int) $id);
        if (!$upload) {
            Response::error('Upload not found', 404);
        }

        $path = UPLOAD_PATH . '/' . $upload['filename'];
        if (!file_exists($path)) {
            Response::error('File no longer available (may have been deleted after conversion)', 404);
        }

        $tempPath = TEMP_PATH . '/preview_' . $upload['id'] . '_' . uniqid() . '.pdf';
        if (!empty($upload['encryption_iv'])) {
            $ok = $this->encryption->decryptFile($path, $tempPath, $upload['encryption_iv']);
            if (!$ok) {
                Response::error('Failed to decrypt file for preview', 500);
            }
            $servePath = $tempPath;
        } else {
            $servePath = $path;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($upload['original_name']) . '"');
        header('Content-Length: ' . filesize($servePath));
        readfile($servePath);

        if ($servePath === $tempPath) {
            @unlink($tempPath);
        }
        exit;
    }

    /**
     * GET /api/uploads/recent
     */
    public function recent(): void
    {
        $limit = min(50, max(1, (int) ($_GET['limit'] ?? 10)));
        $items = $this->uploadModel->recent($limit);
        Response::success(array_map([$this, 'formatUpload'], $items));
    }

    /**
     * DELETE /api/upload/{id}
     */
    public function delete(string $id): void
    {
        $upload = $this->uploadModel->find((int) $id);
        if (!$upload) {
            Response::error('Upload not found', 404);
        }

        $path = UPLOAD_PATH . '/' . $upload['filename'];
        if (file_exists($path)) {
            @unlink($path);
        }

        $this->uploadModel->update((int) $id, ['status' => 'deleted']);
        Response::success(null, 'Upload deleted');
    }

    private function processFile(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => $this->uploadErrorMessage($file['error'] ?? 0)];
        }

        $originalName = basename($file['name']);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $size = (int) $file['size'];
        $tmp = $file['tmp_name'];

        if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
            return ['success' => false, 'error' => 'Only PDF files are allowed'];
        }

        if ($size > MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'File exceeds maximum size of 100MB'];
        }

        if ($size === 0) {
            return ['success' => false, 'error' => 'File is empty'];
        }

        // Validate MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp);
        finfo_close($finfo);

        if (!in_array($mime, ALLOWED_MIME_TYPES, true) && $mime !== 'application/octet-stream') {
            // Some browsers send application/octet-stream for PDFs
            if ($ext !== 'pdf') {
                return ['success' => false, 'error' => 'Invalid file type: ' . $mime];
            }
        }

        // PDF magic bytes check
        $header = file_get_contents($tmp, false, null, 0, 5);
        if ($header !== '%PDF-') {
            return ['success' => false, 'error' => 'File does not appear to be a valid PDF'];
        }

        $storedName = bin2hex(random_bytes(16)) . '.pdf';
        $dest = UPLOAD_PATH . '/' . $storedName;

        if (!move_uploaded_file($tmp, $dest)) {
            return ['success' => false, 'error' => 'Failed to save uploaded file'];
        }

        // Encrypt file at rest
        $iv = $this->encryption->encryptFile($dest);

        // Page count (decrypt temporarily)
        $tempPath = TEMP_PATH . '/count_' . uniqid() . '.pdf';
        $this->encryption->decryptFile($dest, $tempPath, $iv);
        $pages = $this->converter->getPageCount($tempPath);
        @unlink($tempPath);

        $expiresAt = date('Y-m-d H:i:s', time() + (FILE_EXPIRATION_HOURS * 3600));

        $id = $this->uploadModel->create([
            'filename'      => $storedName,
            'original_name' => $originalName,
            'filesize'      => $size,
            'pages'         => $pages,
            'status'        => 'ready',
            'mime_type'     => 'application/pdf',
            'encryption_iv' => $iv,
            'expires_at'    => $expiresAt,
        ]);

        $upload = $this->uploadModel->find($id);

        return ['success' => true, 'data' => $this->formatUpload($upload)];
    }

    private function normalizeFiles(array $files): array
    {
        // Single file structured as non-array
        if (!is_array($files['name'])) {
            return [$files];
        }

        $normalized = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];
        }
        return $normalized;
    }

    private function formatUpload(?array $upload): ?array
    {
        if (!$upload) {
            return null;
        }
        return [
            'id'            => (int) $upload['id'],
            'original_name' => $upload['original_name'],
            'filesize'      => (int) $upload['filesize'],
            'filesize_human'=> $this->humanSize((int) $upload['filesize']),
            'pages'         => (int) $upload['pages'],
            'status'        => $upload['status'],
            'expires_at'    => $upload['expires_at'],
            'created_at'    => $upload['created_at'],
            'preview_url'   => APP_URL . '/api/upload/' . $upload['id'] . '/preview',
        ];
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds size limit',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'Upload blocked by extension',
            default => 'Unknown upload error',
        };
    }
}
