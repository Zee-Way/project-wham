<?php

namespace ZeeWay\Controllers;

use WHMCS\Database\Capsule;
use Exception;

class SettingsController extends AdminController
{
    public function settingsAction()
    {
        return [
            'templatefile' => 'admin/settings',
            'pagetitle' => 'ZeeWay Settings',
            'vars' => [
                'settings' => $this->getSettings(),
                'token' => $this->generateToken()
            ]
        ];
    }

    public function saveSettingsAction()
    {
        try {
            // Validate CSRF token
            if (!$this->validateToken($_POST['token'] ?? '')) {
                throw new Exception('Invalid security token');
            }

            $settings = [
                'enable_margin_guardrails' => $_POST['enable_margin_guardrails'] ?? 'no',
                'enable_health_monitoring' => $_POST['enable_health_monitoring'] ?? 'no',
                'enable_backup_awareness' => $_POST['enable_backup_awareness'] ?? 'no',
                'enable_smart_snippets' => $_POST['enable_smart_snippets'] ?? 'no',
                'webhook_url' => $_POST['webhook_url'] ?? '',
                'health_check_interval' => (int)($_POST['health_check_interval'] ?? 60),
                'backup_check_frequency' => $_POST['backup_check_frequency'] ?? 'weekly'
            ];

            foreach ($settings as $key => $value) {
                Capsule::table('tbladdonmodules')
                    ->where('module', 'zeeway')
                    ->where('setting', $key)
                    ->update(['value' => $value]);
            }

            return [
                'templatefile' => 'admin/settings',
                'vars' => [
                    'success' => true,
                    'settings' => $settings
                ]
            ];

        } catch (Exception $e) {
            if (function_exists('logActivity')) {
                logActivity('ZeeWay Settings Save Failed: ' . $e->getMessage());
            }

            return [
                'templatefile' => 'admin/settings',
                'vars' => [
                    'error' => $e->getMessage(),
                    'settings' => $_POST
                ]
            ];
        }
    }

    protected function getSettings()
    {
        return Capsule::table('tbladdonmodules')
            ->where('module', 'zeeway')
            ->pluck('value', 'setting')
            ->all();
    }

    protected function generateToken()
    {
        $token = hash('sha256', uniqid() . time() . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $_SESSION['zeeway_csrf_token'] = $token;
        return $token;
    }

    protected function validateToken($token)
    {
        return !empty($token) && 
               !empty($_SESSION['zeeway_csrf_token']) && 
               hash_equals($_SESSION['zeeway_csrf_token'], $token);
    }
}
