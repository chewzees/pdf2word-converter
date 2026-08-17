<?php
/**
 * Base Controller
 */

namespace App\Core;

abstract class BaseController
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    protected function input(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            return is_array($data) ? $data : [];
        }

        return array_merge($_GET, $_POST);
    }

    protected function validateRequired(array $data, array $fields): ?string
    {
        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                return "Field '{$field}' is required";
            }
        }
        return null;
    }
}
