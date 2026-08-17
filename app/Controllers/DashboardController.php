<?php
/**
 * Dashboard Controller — stats overview
 */

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Response;
use App\Models\History;
use App\Models\Upload;
use App\Services\QueueService;

class DashboardController extends BaseController
{
    /**
     * GET /api/dashboard
     */
    public function stats(): void
    {
        $history = new History();
        $upload = new Upload();
        $queue = new QueueService();

        // Cleanup expired files opportunistically
        $this->cleanupExpired($upload);

        Response::success([
            'total_conversions'      => $history->totalConversions(),
            'todays_conversions'     => $history->todaysConversions(),
            'files_converted'        => $history->filesConverted(),
            'average_conversion_time'=> $history->averageConversionTime(),
            'uploads_ready'          => $upload->countByStatus('ready'),
            'uploads_failed'         => $upload->countByStatus('failed'),
            'queue'                  => $queue->getStatus(),
            'max_file_size_mb'       => MAX_FILE_SIZE / (1024 * 1024),
            'expiration_hours'       => FILE_EXPIRATION_HOURS,
            'app_version'            => APP_VERSION,
        ]);
    }

    private function cleanupExpired(Upload $upload): void
    {
        $expired = $upload->getExpired();
        foreach ($expired as $item) {
            $path = UPLOAD_PATH . '/' . $item['filename'];
            if (file_exists($path)) {
                @unlink($path);
            }
            $upload->update((int) $item['id'], ['status' => 'expired']);
        }
    }
}
