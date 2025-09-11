<?php

namespace Zeeway\Api;

use Zeeway\Services\SettingsService;
use Zeeway\Models\Setting;

class SettingsApiController extends BaseApiController
{
    private $settingsService;

    public function __construct()
    {
        parent::__construct();
        $this->settingsService = new SettingsService();
    }

    /**
     * GET /api/settings
     * Get all settings
     */
    public function getSettings()
    {
        if (!$this->hasPermission('zw.settings.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $category = $params['category'] ?? null;

        try {
            $settings = $this->settingsService->getSettings($category);
            return $this->successResponse($settings);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch settings: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/settings/{key}
     * Get specific setting
     */
    public function getSetting($params)
    {
        if (!$this->hasPermission('zw.settings.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $key = $params['key'] ?? null;
        if (!$key) {
            return $this->errorResponse('Setting key required', 400);
        }

        try {
            $setting = $this->settingsService->getSetting($key);
            if ($setting === null) {
                return $this->errorResponse('Setting not found', 404);
            }

            return $this->successResponse([
                'key' => $key,
                'value' => $setting['value'],
                'type' => $setting['type'],
                'description' => $setting['description'],
                'category' => $setting['category'],
                'is_public' => $setting['is_public'],
                'updated_at' => $setting['updated_at']
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch setting: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/settings/{key}
     * Update setting
     */
    public function updateSetting($params)
    {
        if (!$this->hasPermission('zw.settings.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $key = $params['key'] ?? null;
        if (!$key) {
            return $this->errorResponse('Setting key required', 400);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['value'])) {
                return $this->errorResponse('Setting value required', 400);
            }

            $this->settingsService->updateSetting($key, $data['value']);

            return $this->successResponse(['message' => 'Setting updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update setting: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/settings
     * Create new setting
     */
    public function createSetting()
    {
        if (!$this->hasPermission('zw.settings.create')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['key', 'value', 'type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $this->settingsService->createSetting($data);

            return $this->successResponse([
                'message' => 'Setting created successfully',
                'key' => $data['key']
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create setting: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/settings/{key}
     * Delete setting
     */
    public function deleteSetting($params)
    {
        if (!$this->hasPermission('zw.settings.delete')) {
            return $this->errorResponse('Access denied', 403);
        }

        $key = $params['key'] ?? null;
        if (!$key) {
            return $this->errorResponse('Setting key required', 400);
        }

        try {
            $this->settingsService->deleteSetting($key);

            return $this->successResponse(['message' => 'Setting deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete setting: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/settings/categories
     * Get setting categories
     */
    public function getCategories()
    {
        if (!$this->hasPermission('zw.settings.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $categories = $this->settingsService->getCategories();
            return $this->successResponse($categories);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch categories: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/settings/bulk-update
     * Update multiple settings
     */
    public function bulkUpdateSettings()
    {
        if (!$this->hasPermission('zw.settings.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['settings']) || !is_array($data['settings'])) {
                return $this->errorResponse('Settings array required', 400);
            }

            $results = $this->settingsService->bulkUpdateSettings($data['settings']);

            return $this->successResponse([
                'message' => 'Settings updated successfully',
                'results' => $results
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update settings: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/settings/validate
     * Validate setting value
     */
    public function validateSetting()
    {
        if (!$this->hasPermission('zw.settings.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['key', 'value'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $validation = $this->settingsService->validateSetting($data['key'], $data['value']);

            return $this->successResponse($validation);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to validate setting: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/settings/public
     * Get public settings (no authentication required)
     */
    public function getPublicSettings()
    {
        try {
            $settings = $this->settingsService->getPublicSettings();
            return $this->successResponse($settings);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch public settings: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/settings/defaults
     * Get default setting values
     */
    public function getDefaultSettings()
    {
        if (!$this->hasPermission('zw.settings.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $defaults = $this->settingsService->getDefaultSettings();
            return $this->successResponse($defaults);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch default settings: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/settings/reset
     * Reset settings to defaults
     */
    public function resetSettings()
    {
        if (!$this->hasPermission('zw.settings.reset')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            $category = $data['category'] ?? null;
            
            $result = $this->settingsService->resetToDefaults($category);

            return $this->successResponse([
                'message' => 'Settings reset successfully',
                'reset_count' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to reset settings: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/settings/export
     * Export settings configuration
     */
    public function exportSettings()
    {
        if (!$this->hasPermission('zw.settings.export')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $category = $params['category'] ?? null;
        $format = $params['format'] ?? 'json';

        try {
            $export = $this->settingsService->exportSettings($category, $format);
            
            return $this->successResponse([
                'format' => $format,
                'data' => $export,
                'exported_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to export settings: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/settings/import
     * Import settings configuration
     */
    public function importSettings()
    {
        if (!$this->hasPermission('zw.settings.import')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['settings']) || !is_array($data['settings'])) {
                return $this->errorResponse('Settings data required', 400);
            }

            $result = $this->settingsService->importSettings($data['settings'], $data['overwrite'] ?? false);

            return $this->successResponse([
                'message' => 'Settings imported successfully',
                'imported_count' => $result['imported'],
                'skipped_count' => $result['skipped'],
                'errors' => $result['errors']
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to import settings: ' . $e->getMessage());
        }
    }
}
