<?php
/**
 * Settings Model
 */

namespace App\Models;

use App\Core\Database;

class Settings
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->db->fetch('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
        return $row ? $row['setting_value'] : $default;
    }

    public function set(string $key, mixed $value): void
    {
        $existing = $this->db->fetch('SELECT id FROM settings WHERE setting_key = ?', [$key]);
        if ($existing) {
            $this->db->update('settings', ['setting_value' => (string) $value], 'setting_key = ?', [$key]);
        } else {
            $this->db->insert('settings', [
                'setting_key'   => $key,
                'setting_value' => (string) $value,
            ]);
        }
    }

    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT setting_key, setting_value FROM settings');
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }

    public function updateMany(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->set($key, $value);
        }
    }
}
