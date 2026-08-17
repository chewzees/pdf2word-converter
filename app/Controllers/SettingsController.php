<?php
/**
 * Settings Controller
 */

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\Response;
use App\Models\Settings;

class SettingsController extends BaseController
{
    private Settings $settings;

    public function __construct()
    {
        parent::__construct();
        $this->settings = new Settings();
    }

    /**
     * GET /api/settings
     */
    public function index(): void
    {
        $all = $this->settings->all();
        // Merge with config defaults
        $defaults = [
            'theme'             => 'light',
            'auto_delete'       => AUTO_DELETE_UPLOADS ? '1' : '0',
            'expiration_hours'  => (string) FILE_EXPIRATION_HOURS,
            'max_file_size_mb'  => (string) (MAX_FILE_SIZE / (1024 * 1024)),
            'notifications'     => '1',
        ];
        Response::success(array_merge($defaults, $all));
    }

    /**
     * PUT /api/settings
     */
    public function update(): void
    {
        $input = $this->input();
        $allowed = ['theme', 'auto_delete', 'expiration_hours', 'notifications'];
        $toUpdate = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $input)) {
                $toUpdate[$key] = $input[$key];
            }
        }

        if (empty($toUpdate)) {
            Response::error('No valid settings provided', 400);
        }

        // Validate theme
        if (isset($toUpdate['theme']) && !in_array($toUpdate['theme'], ['light', 'dark', 'system'], true)) {
            Response::error('Invalid theme value', 400);
        }

        $this->settings->updateMany($toUpdate);
        Response::success($this->settings->all(), 'Settings updated');
    }
}
