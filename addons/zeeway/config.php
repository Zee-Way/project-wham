<?php

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

if (!function_exists('zeeway_config')) {

    function zeeway_config()
    {
        return [
            'name' => 'Zee-Way LogicBoxes WordPress Hosting',
            'description' => 'Comprehensive WHMCS addon for WordPress hosting management with LogicBoxes/ResellerClub integration',
            'version' => '1.0.0',
            'author' => 'Zee-Way',
            'language' => 'english',
            'fields' => [
                'access' => [
                    'FriendlyName' => 'Access Control',
                    'Type' => 'text',
                    'Description' => 'Admin role IDs that can access this module',
                    'Default' => '1',
                ],
                'enable_margin_guardrails' => [
                    'FriendlyName' => 'Enable Margin Guardrails',
                    'Type' => 'yesno',
                    'Description' => 'Enable automatic pricing adjustments based on margin rules',
                    'Default' => 'on',
                ],
                'enable_health_monitoring' => [
                    'FriendlyName' => 'Enable Health Monitoring',
                    'Type' => 'yesno',
                    'Description' => 'Enable SLA/health pings with alerts',
                    'Default' => 'on',
                ],
                'enable_backup_awareness' => [
                    'FriendlyName' => 'Enable Backup Awareness',
                    'Type' => 'yesno',
                    'Description' => 'Enable backup status monitoring and cross-sell',
                    'Default' => 'on',
                ],
                'enable_client_diagnostics' => [
                    'FriendlyName' => 'Enable Client Diagnostics',
                    'Type' => 'yesno',
                    'Description' => 'Enable diagnostic tools for clients',
                    'Default' => 'on',
                ],
                'enable_smart_snippets' => [
                    'FriendlyName' => 'Enable Smart Snippets',
                    'Type' => 'yesno',
                    'Description' => 'Enable smart code snippet management',
                    'Default' => 'on',
                ],
                'webhook_url' => [
                    'FriendlyName' => 'Webhook URL',
                    'Type' => 'text',
                    'Description' => 'URL for receiving webhook notifications',
                    'Default' => '',
                ],
                'health_check_interval' => [
                    'FriendlyName' => 'Health Check Interval',
                    'Type' => 'text',
                    'Description' => 'Interval in minutes between health checks',
                    'Default' => '60',
                ],
                'price_sync_schedule' => [
                    'FriendlyName' => 'Price Sync Schedule',
                    'Type' => 'dropdown',
                    'Options' => 'hourly,daily,weekly,monthly',
                    'Description' => 'When to sync prices from LogicBoxes',
                    'Default' => 'daily',
                ],
                'backup_check_frequency' => [
                    'FriendlyName' => 'Backup Check Frequency',
                    'Type' => 'dropdown',
                    'Options' => 'daily,weekly,monthly',
                    'Default' => 'weekly',
                ],
                'show_backup_crosssell' => [
                    'FriendlyName' => 'Show Backup Cross-sell',
                    'Type' => 'yesno',
                    'Description' => 'Show backup service cross-sell offers',
                    'Default' => 'on',
                ],
                'show_diagnostic_widget' => [
                    'FriendlyName' => 'Show Diagnostic Widget',
                    'Type' => 'yesno',
                    'Description' => 'Display diagnostic widget in client area',
                    'Default' => 'on',
                ],
                'enable_wp_sso_integration' => [
                    'FriendlyName' => 'Enable WordPress SSO',
                    'Type' => 'yesno',
                    'Description' => 'Enable Single Sign-On with WordPress sites',
                    'Default' => 'on',
                ],
            ]
        ];
    }
}