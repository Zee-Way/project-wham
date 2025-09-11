<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule as DatabaseCapsule;

class SettingsService
{
    private const VALID_SETTINGS = [
        'enable_margin_guardrails',
        'enable_health_monitoring',
        'enable_backup_awareness',
        'enable_client_diagnostics',
        'enable_smart_snippets',
        'webhook_url',
        'health_check_interval',
        'price_sync_schedule',
        'backup_check_frequency',
        'show_backup_crosssell',
        'show_diagnostic_widget',
        'enable_wp_sso_integration',
        'access'
    ];

    private const BOOLEAN_SETTINGS = [
        'enable_margin_guardrails',
        'enable_health_monitoring',
        'enable_backup_awareness',
        'enable_client_diagnostics',
        'enable_smart_snippets',
        'show_backup_crosssell',
        'show_diagnostic_widget',
        'enable_wp_sso_integration'
    ];

    /**
     * Get all addon settings
     *
     * @return array
     */
    public function getAllSettings(): array
    {
        $settings = [];
        foreach (self::VALID_SETTINGS as $setting) {
            $settings[$setting] = $this->getSetting($setting);
        }
        return $settings;
    }

    /**
     * Get a single setting value
     *
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed
     */
    public function getSetting(string $key, $default = null)
    {
        if (!in_array($key, self::VALID_SETTINGS)) {
            throw new \InvalidArgumentException("Invalid setting key: {$key}");
        }

        $value = DatabaseCapsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->where('setting', $key)
            ->value('value');

        return $value !== null ? $value : $default;
    }

    /**
     * Update multiple settings at once
     *
     * @param array $settings Array of setting key/value pairs
     * @throws \Exception
     */
    public function updateSettings(array $settings): void
    {
        foreach ($settings as $key => $value) {
            if (!in_array($key, self::VALID_SETTINGS)) {
                throw new \InvalidArgumentException("Invalid setting key: {$key}");
            }

            // Normalize boolean values
            if (in_array($key, self::BOOLEAN_SETTINGS)) {
                $value = $this->normalizeBooleanValue($value);
            }

            // Validate specific settings
            $this->validateSetting($key, $value);

            $this->updateSetting($key, $value);
        }
    }

    /**
     * Update a single setting
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     */
    private function updateSetting(string $key, $value): void
    {
        DatabaseCapsule::table('tbladdonmodules')
            ->updateOrInsert(
                ['module' => 'zeeway', 'setting' => $key],
                ['value' => $value, 'updated_at' => DatabaseCapsule::raw('NOW()')]
            );
    }

    /**
     * Normalize boolean values to consistent format
     *
     * @param mixed $value
     * @return string
     */
    private function normalizeBooleanValue($value): string
    {
        return ($value === 'on' || $value === 'yes' || $value === '1' || $value === true) ? 'yes' : 'no';
    }

    /**
     * Validate specific setting values
     *
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @throws \InvalidArgumentException
     */
    private function validateSetting(string $key, $value): void
    {
        switch ($key) {
            case 'webhook_url':
                if (!empty($value)) {
                    if (!filter_var($value, FILTER_VALIDATE_URL)) {
                        throw new \InvalidArgumentException('Invalid webhook URL format');
                    }
                    if (!preg_match('/^https?:\/\//', $value)) {
                        throw new \InvalidArgumentException('Webhook URL must start with http:// or https://');
                    }
                }
                break;

            case 'health_check_interval':
                if (!in_array($value, ['15', '30', '60', '120'])) {
                    throw new \InvalidArgumentException('Invalid health check interval');
                }
                break;

            case 'price_sync_schedule':
                if (!in_array($value, ['hourly', 'daily', 'weekly', 'monthly', 'manual'])) {
                    throw new \InvalidArgumentException('Invalid price sync schedule');
                }
                break;

            case 'backup_check_frequency':
                if (!in_array($value, ['daily', 'weekly', 'monthly'])) {
                    throw new \InvalidArgumentException('Invalid backup check frequency');
                }
                break;
        }
    }

    /**
     * Export settings for backup/migration
     *
     * @return array
     */
    public function exportSettings(): array
    {
        return [
            'addon_settings' => $this->getAllSettings(),
            'export_timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0'
        ];
    }
}
