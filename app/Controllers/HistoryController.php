<?php
/**
 * History Controller
 */

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Response;
use App\Models\History;
use App\Models\Upload;

class HistoryController extends BaseController
{
    private History $historyModel;
    private Upload $uploadModel;

    public function __construct()
    {
        parent::__construct();
        $this->historyModel = new History();
        $this->uploadModel = new Upload();
    }

    /**
     * GET /api/history?search=&limit=&offset=
     */
    public function index(): void
    {
        $search = trim($_GET['search'] ?? '');
        $limit = min(100, max(1, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $items = $this->historyModel->all($limit, $offset, $search !== '' ? $search : null);

        $formatted = array_map(function ($item) {
            return [
                'id'               => (int) $item['id'],
                'upload_id'        => (int) $item['upload_id'],
                'original_name'    => $item['original_name'],
                'output_file'      => $item['output_file'],
                'filesize'         => (int) $item['filesize'],
                'pages'            => (int) $item['pages'],
                'conversion_time'  => (float) $item['conversion_time'],
                'status'           => $item['status'],
                'upload_status'    => $item['upload_status'],
                'created_at'       => $item['created_at'],
                'download_url'     => APP_URL . '/api/download/' . $item['id'],
                'available'        => file_exists(CONVERTED_PATH . '/' . $item['output_file']),
            ];
        }, $items);

        Response::success([
            'items'  => $formatted,
            'count'  => count($formatted),
            'limit'  => $limit,
            'offset' => $offset,
        ]);
    }

    /**
     * GET /api/history/{id}
     */
    public function show(string $id): void
    {
        $item = $this->historyModel->find((int) $id);
        if (!$item) {
            Response::error('History item not found', 404);
        }
        Response::success($item);
    }

    /**
     * DELETE /api/history/{id}
     */
    public function delete(string $id): void
    {
        $item = $this->historyModel->find((int) $id);
        if (!$item) {
            Response::error('History item not found', 404);
        }

        // Delete converted file
        $path = CONVERTED_PATH . '/' . $item['output_file'];
        if (file_exists($path)) {
            @unlink($path);
        }

        $this->historyModel->delete((int) $id);
        Response::success(null, 'History item deleted');
    }

    /**
     * DELETE /api/history
     */
    public function deleteAll(): void
    {
        $items = $this->historyModel->all(10000, 0);
        foreach ($items as $item) {
            $path = CONVERTED_PATH . '/' . $item['output_file'];
            if (file_exists($path)) {
                @unlink($path);
            }
        }
        $count = $this->historyModel->deleteAll();
        Response::success(['deleted' => $count], 'All history cleared');
    }
}
