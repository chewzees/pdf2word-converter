<?php
/**
 * Upload Model
 */

namespace App\Models;

use App\Core\Database;

class Upload
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function create(array $data): int
    {
        return $this->db->insert('uploads', $data);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM uploads WHERE id = ?', [$id]);
    }

    public function findByFilename(string $filename): ?array
    {
        return $this->db->fetch('SELECT * FROM uploads WHERE filename = ?', [$filename]);
    }

    public function update(int $id, array $data): int
    {
        return $this->db->update('uploads', $data, 'id = ?', [$id]);
    }

    public function delete(int $id): int
    {
        return $this->db->delete('uploads', 'id = ?', [$id]);
    }

    public function recent(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT * FROM uploads WHERE status != ? ORDER BY created_at DESC LIMIT {$limit}",
            ['deleted']
        );
    }

    public function search(string $query, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $like = '%' . $query . '%';
        return $this->db->fetchAll(
            "SELECT * FROM uploads WHERE original_name LIKE ? AND status != ? ORDER BY created_at DESC LIMIT {$limit}",
            [$like, 'deleted']
        );
    }

    public function getExpired(): array
    {
        return $this->db->fetchAll(
            'SELECT * FROM uploads WHERE expires_at IS NOT NULL AND expires_at < NOW() AND status NOT IN (?, ?)',
            ['expired', 'deleted']
        );
    }

    public function countByStatus(?string $status = null): int
    {
        if ($status) {
            $row = $this->db->fetch('SELECT COUNT(*) AS cnt FROM uploads WHERE status = ?', [$status]);
        } else {
            $row = $this->db->fetch('SELECT COUNT(*) AS cnt FROM uploads WHERE status != ?', ['deleted']);
        }
        return (int) ($row['cnt'] ?? 0);
    }

    public function countToday(): int
    {
        $row = $this->db->fetch(
            'SELECT COUNT(*) AS cnt FROM uploads WHERE DATE(created_at) = CURDATE() AND status != ?',
            ['deleted']
        );
        return (int) ($row['cnt'] ?? 0);
    }
}
