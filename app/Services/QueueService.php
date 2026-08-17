<?php
/**
 * Conversion Queue Service
 */

namespace App\Services;

use App\Core\Database;
use App\Models\Upload;
use App\Models\History;

class QueueService
{
    private Database $db;
    private Upload $uploadModel;
    private History $historyModel;
    private PdfConverter $converter;
    private EncryptionService $encryption;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->uploadModel = new Upload();
        $this->historyModel = new History();
        $this->converter = new PdfConverter();
        $this->encryption = new EncryptionService();
    }

    public function enqueue(int $uploadId, int $priority = 5): int
    {
        $this->uploadModel->update($uploadId, ['status' => 'queued']);
        return $this->db->insert('queue', [
            'upload_id' => $uploadId,
            'priority'  => $priority,
            'status'    => 'waiting',
        ]);
    }

    public function enqueueMany(array $uploadIds): array
    {
        $ids = [];
        foreach ($uploadIds as $uploadId) {
            $ids[] = $this->enqueue((int) $uploadId);
        }
        return $ids;
    }

    /**
     * Process next waiting jobs up to max concurrent.
     */
    public function process(int $max = QUEUE_MAX_CONCURRENT): array
    {
        $processing = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM queue WHERE status = ?',
            ['processing']
        );
        $slots = max(0, $max - (int) ($processing['cnt'] ?? 0));
        if ($slots === 0) {
            return ['processed' => 0, 'results' => []];
        }

        $slots = max(1, (int) $slots);
        $jobs = $this->db->fetchAll(
            "SELECT * FROM queue WHERE status = ? ORDER BY priority ASC, created_at ASC LIMIT {$slots}",
            ['waiting']
        );

        $results = [];
        foreach ($jobs as $job) {
            $results[] = $this->processJob((int) $job['id']);
        }

        return ['processed' => count($results), 'results' => $results];
    }

    public function processJob(int $queueId): array
    {
        $job = $this->db->fetch('SELECT * FROM queue WHERE id = ?', [$queueId]);
        if (!$job) {
            return ['success' => false, 'error' => 'Job not found'];
        }

        $this->db->update('queue', [
            'status'     => 'processing',
            'started_at' => date('Y-m-d H:i:s'),
            'attempts'   => ((int) $job['attempts']) + 1,
        ], 'id = ?', [$queueId]);

        $upload = $this->uploadModel->find((int) $job['upload_id']);
        if (!$upload) {
            $this->db->update('queue', ['status' => 'failed', 'finished_at' => date('Y-m-d H:i:s')], 'id = ?', [$queueId]);
            return ['success' => false, 'error' => 'Upload not found'];
        }

        $this->uploadModel->update((int) $upload['id'], ['status' => 'converting']);

        $pdfPath = UPLOAD_PATH . '/' . $upload['filename'];
        $outputName = pathinfo($upload['original_name'], PATHINFO_FILENAME) . '_' . $upload['id'] . '.docx';
        $outputName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $outputName);
        $outputPath = CONVERTED_PATH . '/' . $outputName;

        $result = $this->converter->convert($pdfPath, $outputPath, $upload['encryption_iv'] ?? null);

        if ($result['success']) {
            $this->uploadModel->update((int) $upload['id'], [
                'status' => 'completed',
                'pages'  => $result['pages'] ?? $upload['pages'],
            ]);

            $historyId = $this->historyModel->create([
                'upload_id'       => $upload['id'],
                'output_file'     => $outputName,
                'output_size'     => $result['size'] ?? 0,
                'conversion_time' => $result['time'] ?? 0,
                'status'          => 'success',
            ]);

            $this->db->update('queue', [
                'status'      => 'done',
                'finished_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$queueId]);

            // Auto-delete encrypted upload after conversion
            if (AUTO_DELETE_UPLOADS && file_exists($pdfPath)) {
                @unlink($pdfPath);
                $this->uploadModel->update((int) $upload['id'], ['status' => 'completed']);
            }

            return [
                'success'    => true,
                'upload_id'  => $upload['id'],
                'history_id' => $historyId,
                'output'     => $outputName,
                'time'       => $result['time'],
                'pages'      => $result['pages'],
                'engine'     => $result['engine'] ?? 'unknown',
            ];
        }

        $this->uploadModel->update((int) $upload['id'], [
            'status'        => 'failed',
            'error_message' => $result['error'] ?? 'Unknown error',
        ]);
        $this->db->update('queue', [
            'status'      => 'failed',
            'finished_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$queueId]);

        return ['success' => false, 'upload_id' => $upload['id'], 'error' => $result['error'] ?? 'Conversion failed'];
    }

    public function getStatus(): array
    {
        $counts = $this->db->fetchAll(
            'SELECT status, COUNT(*) AS cnt FROM queue GROUP BY status'
        );
        $map = ['waiting' => 0, 'processing' => 0, 'done' => 0, 'failed' => 0];
        foreach ($counts as $row) {
            $map[$row['status']] = (int) $row['cnt'];
        }
        return $map;
    }
}
