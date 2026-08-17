<?php
/**
 * Convert Controller — single & batch PDF → DOCX conversion
 */

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Response;
use App\Models\Upload;
use App\Models\History;
use App\Services\PdfConverter;
use App\Services\QueueService;
use App\Services\ZipService;
use App\Services\EncryptionService;

class ConvertController extends BaseController
{
    private Upload $uploadModel;
    private History $historyModel;
    private PdfConverter $converter;
    private QueueService $queue;
    private ZipService $zip;
    private EncryptionService $encryption;

    public function __construct()
    {
        parent::__construct();
        $this->uploadModel = new Upload();
        $this->historyModel = new History();
        $this->converter = new PdfConverter();
        $this->queue = new QueueService();
        $this->zip = new ZipService();
        $this->encryption = new EncryptionService();
    }

    /**
     * POST /api/convert — convert one or more uploads immediately
     * Body: { "upload_ids": [1, 2] } or { "upload_id": 1 }
     */
    public function convert(): void
    {
        $input = $this->input();
        $ids = $input['upload_ids'] ?? (isset($input['upload_id']) ? [(int) $input['upload_id']] : []);

        if (empty($ids) || !is_array($ids)) {
            Response::error('upload_id or upload_ids required', 400);
        }

        $ids = array_map('intval', $ids);
        $useQueue = !empty($input['queue']) || (count($ids) > 1 && QUEUE_ENABLED);

        if ($useQueue && count($ids) > 1) {
            $queueIds = $this->queue->enqueueMany($ids);
            // Process immediately in this request
            $processResult = $this->queue->process(count($ids));
            Response::success([
                'mode'      => 'batch',
                'queued'    => $queueIds,
                'processed' => $processResult,
            ], 'Batch conversion completed');
        }

        $results = [];
        foreach ($ids as $id) {
            $results[] = $this->convertOne($id);
        }

        $successCount = count(array_filter($results, fn($r) => $r['success']));
        Response::success([
            'mode'    => 'immediate',
            'results' => $results,
            'success' => $successCount,
            'failed'  => count($results) - $successCount,
        ], $successCount . ' file(s) converted');
    }

    /**
     * POST /api/convert/queue — enqueue for background processing
     */
    public function enqueue(): void
    {
        $input = $this->input();
        $ids = $input['upload_ids'] ?? (isset($input['upload_id']) ? [(int) $input['upload_id']] : []);

        if (empty($ids)) {
            Response::error('upload_id or upload_ids required', 400);
        }

        $queueIds = $this->queue->enqueueMany(array_map('intval', $ids));
        Response::success(['queue_ids' => $queueIds], 'Added to conversion queue');
    }

    /**
     * POST /api/convert/process — process waiting queue jobs
     */
    public function processQueue(): void
    {
        $result = $this->queue->process();
        Response::success($result, 'Queue processed');
    }

    /**
     * GET /api/convert/queue/status
     */
    public function queueStatus(): void
    {
        Response::success($this->queue->getStatus());
    }

    /**
     * GET /api/download/{historyId}
     */
    public function download(string $historyId): void
    {
        $history = $this->historyModel->find((int) $historyId);
        if (!$history) {
            Response::error('History record not found', 404);
        }

        $path = CONVERTED_PATH . '/' . $history['output_file'];
        if (!file_exists($path)) {
            Response::error('Converted file not found or expired', 404);
        }

        $downloadName = pathinfo($history['original_name'], PATHINFO_FILENAME) . '.docx';
        Response::file(
            $path,
            $downloadName,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
    }

    /**
     * POST /api/download/zip — download multiple as ZIP
     * Body: { "history_ids": [1, 2, 3] }
     */
    public function downloadZip(): void
    {
        $input = $this->input();
        $ids = $input['history_ids'] ?? [];

        if (empty($ids) || !is_array($ids)) {
            Response::error('history_ids required', 400);
        }

        $files = [];
        foreach ($ids as $id) {
            $history = $this->historyModel->find((int) $id);
            if (!$history) {
                continue;
            }
            $path = CONVERTED_PATH . '/' . $history['output_file'];
            if (file_exists($path)) {
                $name = pathinfo($history['original_name'], PATHINFO_FILENAME) . '.docx';
                $files[] = ['path' => $path, 'name' => $name];
            }
        }

        if (empty($files)) {
            Response::error('No downloadable files found', 404);
        }

        $zipName = 'converted_' . date('Ymd_His') . '.zip';
        $zipPath = TEMP_PATH . '/' . $zipName;

        if (!$this->zip->create($files, $zipPath)) {
            Response::error('Failed to create ZIP archive. Ensure PHP Zip extension is enabled.', 500);
        }

        register_shutdown_function(static function () use ($zipPath) {
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }
        });

        Response::file($zipPath, $zipName, 'application/zip');
    }

    private function convertOne(int $uploadId): array
    {
        $upload = $this->uploadModel->find($uploadId);
        if (!$upload) {
            return ['success' => false, 'upload_id' => $uploadId, 'error' => 'Upload not found'];
        }

        if (!in_array($upload['status'], ['ready', 'failed', 'queued'], true)) {
            if ($upload['status'] === 'completed') {
                // Allow re-conversion only if file still exists
                $pdfCheck = UPLOAD_PATH . '/' . $upload['filename'];
                if (!file_exists($pdfCheck)) {
                    return ['success' => false, 'upload_id' => $uploadId, 'error' => 'Original PDF was deleted after previous conversion'];
                }
            } elseif ($upload['status'] === 'converting') {
                return ['success' => false, 'upload_id' => $uploadId, 'error' => 'Already converting'];
            }
        }

        $this->uploadModel->update($uploadId, ['status' => 'converting']);

        $pdfPath = UPLOAD_PATH . '/' . $upload['filename'];
        if (!file_exists($pdfPath)) {
            $this->uploadModel->update($uploadId, ['status' => 'failed', 'error_message' => 'File missing']);
            return ['success' => false, 'upload_id' => $uploadId, 'error' => 'Uploaded file missing'];
        }

        $outputName = pathinfo($upload['original_name'], PATHINFO_FILENAME) . '_' . $uploadId . '.docx';
        $outputName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $outputName);
        $outputPath = CONVERTED_PATH . '/' . $outputName;

        $result = $this->converter->convert($pdfPath, $outputPath, $upload['encryption_iv'] ?? null);

        if ($result['success']) {
            $this->uploadModel->update($uploadId, [
                'status' => 'completed',
                'pages'  => $result['pages'] ?? $upload['pages'],
            ]);

            $historyId = $this->historyModel->create([
                'upload_id'       => $uploadId,
                'output_file'     => $outputName,
                'output_size'     => $result['size'] ?? 0,
                'conversion_time' => $result['time'] ?? 0,
                'status'          => 'success',
            ]);

            if (AUTO_DELETE_UPLOADS) {
                @unlink($pdfPath);
            }

            return [
                'success'         => true,
                'upload_id'       => $uploadId,
                'history_id'      => $historyId,
                'output_file'     => $outputName,
                'pages'           => $result['pages'],
                'conversion_time' => $result['time'],
                'engine'          => $result['engine'] ?? 'unknown',
                'download_url'    => APP_URL . '/api/download/' . $historyId,
            ];
        }

        $this->uploadModel->update($uploadId, [
            'status'        => 'failed',
            'error_message' => $result['error'] ?? 'Conversion failed',
        ]);

        return [
            'success'   => false,
            'upload_id' => $uploadId,
            'error'     => $result['error'] ?? 'Conversion failed',
        ];
    }
}
