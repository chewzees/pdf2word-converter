<?php
/**
 * History Model
 */

namespace App\Models;

use App\Core\Database;

class History
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        return $this->db->insert('history', $data);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch(
            'SELECT h.*, u.original_name, u.filesize, u.pages, u.status AS upload_status
             FROM history h
             JOIN uploads u ON u.id = h.upload_id
             WHERE h.id = ?',
            [$id]
        );
    }

    public function all(int $limit = 50, int $offset = 0, ?string $search = null): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);

        if ($search) {
            $like = '%' . $search . '%';
            return $this->db->fetchAll(
                "SELECT h.*, u.original_name, u.filesize, u.pages, u.status AS upload_status
                 FROM history h
                 JOIN uploads u ON u.id = h.upload_id
                 WHERE u.original_name LIKE ?
                 ORDER BY h.created_at DESC
                 LIMIT {$limit} OFFSET {$offset}",
                [$like]
            );
        }

        return $this->db->fetchAll(
            "SELECT h.*, u.original_name, u.filesize, u.pages, u.status AS upload_status
             FROM history h
             JOIN uploads u ON u.id = h.upload_id
             ORDER BY h.created_at DESC
             LIMIT {$limit} OFFSET {$offset}"
        );
    }

    public function delete(int $id): int
    {
        return $this->db->delete('history', 'id = ?', [$id]);
    }

    public function deleteAll(): int
    {
        return $this->db->query('DELETE FROM history')->rowCount();
    }

    public function totalConversions(): int
    {
        $row = $this->db->fetch('SELECT COUNT(*) AS cnt FROM history WHERE status = ?', ['success']);
        return (int) ($row['cnt'] ?? 0);
    }

    public function todaysConversions(): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM history WHERE status = ? AND DATE(created_at) = CURDATE()',
            ['success']
        );
        return (int) ($row['cnt'] ?? 0);
    }

    public function averageConversionTime(): float
    {
        $row = $this->db->fetch(
            'SELECT AVG(conversion_time) AS avg_time FROM history WHERE status = ?',
            ['success']
        );
        return round((float) ($row['avg_time'] ?? 0), 3);
    }

    public function filesConverted(): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(DISTINCT upload_id) AS cnt FROM history WHERE status = ?',
            ['success']
        );
        return (int) ($row['cnt'] ?? 0);
    }
}
