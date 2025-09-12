<?php
/**
 * ZeeWay License Error Messaging Service
 * 
 * Provides contextual, user-friendly error messages and guidance for licensing issues
 *
 * @package    ZeeWay
 * @author     ZeeWay Development Team
 * @copyright  Copyright (c) ZeeWay 2025
 */

namespace ZeeWay\Services;

use ZeeWay\Models\License;
use Exception;
use DateTime;

class LicenseErrorService
{
    const ERROR_TEMPLATES = [
        'unlicensed_service' => [
            'title' => 'Service License Required',
            'message' => 'The {service_name} service requires a valid Zee-Way license to operate.',
            'action' => 'Please contact your Zee-Way representative to obtain the required license.',
            'severity' => 'critical',
            'support_contact' => true
        ],
        'expired_license' => [
            'title' => 'License Expired',
            'message' => 'Your {service_name} license has expired and needs to be renewed.',
            'action' => 'Contact Zee-Way support to renew your license and restore service functionality.',
            'severity' => 'critical',
            'support_contact' => true
        ],
        'grace_period' => [
            'title' => 'License Grace Period',
            'message' => 'Your {service_name} license validation is experiencing issues. Service will continue to operate until {grace_expires}.',
            'action' => 'Please check your network connectivity and contact support if issues persist.',
            'severity' => 'high',
            'support_contact' => true
        ],
        'validation_failed' => [
            'title' => 'License Validation Failed',
            'message' => 'Unable to validate your {service_name} license: {error_detail}',
            'action' => 'Check your network connection and server IP configuration.',
            'severity' => 'high',
            'support_contact' => true
        ],
        'ip_mismatch' => [
            'title' => 'IP Address Mismatch',
            'message' => 'Your server IP address ({current_ip}) is not authorized for this license.',
            'action' => 'Contact Zee-Way support to update your license IP authorization.',
            'severity' => 'critical',
            'support_contact' => true
        ],
        'network_error' => [
            'title' => 'Network Connectivity Issue',
            'message' => 'Unable to contact Zee-Way licensing servers for validation.',
            'action' => 'Check your network connectivity and firewall settings.',
            'severity' => 'medium',
            'support_contact' => false
        ],
        'configuration_error' => [
            'title' => 'License Configuration Error',
            'message' => 'There is an issue with your license configuration: {error_detail}',
            'action' => 'Review your license settings and contact support if needed.',
            'severity' => 'high',
            'support_contact' => true
        ]
    ];

    const SERVICE_DISPLAY_NAMES = [
        'wham' => 'WHAM Parent System',
        'wp' => 'WordPress Hosting',
        'dedicated' => 'Dedicated Servers',
        'vps' => 'Cloud VPS',
        'domain' => 'Domain Services',
        'shared' => 'Shared Hosting'
    ];

    const SUPPORT_CONTACT = [
        'email' => 'support@zee-way.com',
        'phone' => '+1 (555) 123-4567',
        'hours' => 'Monday - Friday, 9 AM - 6 PM EST',
        'emergency' => '+1 (555) 123-4568'
    ];

    /**
     * Generate contextual error message for license issue
     */
    public function generateErrorMessage($errorType, $serviceType, $context = [])
    {
        if (!isset(self::ERROR_TEMPLATES[$errorType])) {
            return $this->generateGenericError($serviceType, $context);
        }

        $template = self::ERROR_TEMPLATES[$errorType];
        $serviceName = self::SERVICE_DISPLAY_NAMES[$serviceType] ?? ucfirst($serviceType);

        // Process message template
        $message = $this->processTemplate($template['message'], array_merge($context, [
            'service_name' => $serviceName,
            'service_type' => $serviceType
        ]));

        $action = $this->processTemplate($template['action'], array_merge($context, [
            'service_name' => $serviceName,
            'service_type' => $serviceType
        ]));

        return [
            'title' => $template['title'],
            'message' => $message,
            'action' => $action,
            'severity' => $template['severity'],
            'support_contact' => $template['support_contact'],
            'service_type' => $serviceType,
            'service_name' => $serviceName,
            'troubleshooting' => $this->getTroubleshootingSteps($errorType, $serviceType),
            'support_info' => self::SUPPORT_CONTACT
        ];
    }

    /**
     * Generate admin-specific error message
     */
    public function generateAdminError($errorType, $serviceType, $context = [])
    {
        $baseError = $this->generateErrorMessage($errorType, $serviceType, $context);
        
        // Add admin-specific information
        $baseError['admin_actions'] = $this->getAdminActions($errorType, $serviceType);
        $baseError['technical_details'] = $this->getTechnicalDetails($errorType, $context);
        $baseError['escalation_steps'] = $this->getEscalationSteps($errorType, $serviceType);

        return $baseError;
    }

    /**
     * Generate client-friendly error message (white-labeled)
     */
    public function generateClientError($errorType, $serviceType, $context = [])
    {
        $baseError = $this->generateErrorMessage($errorType, $serviceType, $context);
        
        // Make message more client-friendly and white-labeled
        $baseError['client_message'] = $this->generateClientFriendlyMessage($baseError);
        $baseError['contact_cta'] = $this->generateContactCTA($serviceType);
        
        // Remove technical details
        unset($baseError['technical_details']);
        
        return $baseError;
    }

    /**
     * Get troubleshooting steps for specific error types
     */
    private function getTroubleshootingSteps($errorType, $serviceType)
    {
        $steps = [
            'unlicensed_service' => [
                'Verify that you have purchased a license for this service',
                'Check that your license covers the correct service type',
                'Contact Zee-Way sales if you need to purchase additional licenses'
            ],
            'expired_license' => [
                'Check your license renewal date',
                'Contact your Zee-Way representative for renewal options',
                'Review your license agreement for renewal terms'
            ],
            'grace_period' => [
                'Check your internet connectivity',
                'Verify firewall settings allow outbound HTTPS connections',
                'Test access to zee-way.com from your server'
            ],
            'validation_failed' => [
                'Check network connectivity to zee-way.com',
                'Verify server time is accurate (NTP sync recommended)',
                'Check for firewall or proxy blocking outbound connections'
            ],
            'ip_mismatch' => [
                'Verify your current external IP address',
                'Contact Zee-Way to update your license IP authorization',
                'Check if you are behind a load balancer or proxy'
            ],
            'network_error' => [
                'Test connectivity to zee-way.com',
                'Check DNS resolution for licensing servers',
                'Verify firewall allows outbound HTTPS (port 443)'
            ],
            'configuration_error' => [
                'Review licensing configuration in admin panel',
                'Check license codes for typos',
                'Verify service type mapping is correct'
            ]
        ];

        return $steps[$errorType] ?? [
            'Contact Zee-Way support for assistance',
            'Provide error details and service information'
        ];
    }

    /**
     * Get admin-specific actions for error resolution
     */
    private function getAdminActions($errorType, $serviceType)
    {
        $actions = [
            'unlicensed_service' => [
                'action' => 'Purchase License',
                'url' => 'https://www.zee-way.com/licensing/',
                'description' => 'Contact Zee-Way to purchase the required license'
            ],
            'expired_license' => [
                'action' => 'Renew License',
                'url' => 'addonmodules.php?module=zeeway&page=licensing',
                'description' => 'Review license details and contact support for renewal'
            ],
            'grace_period' => [
                'action' => 'Force Validation',
                'url' => 'addonmodules.php?module=zeeway&page=licensing&action=validate',
                'description' => 'Attempt manual license validation'
            ],
            'validation_failed' => [
                'action' => 'Test Connection',
                'url' => 'addonmodules.php?module=zeeway&page=licensing&action=test',
                'description' => 'Test connectivity to licensing servers'
            ],
            'ip_mismatch' => [
                'action' => 'Update IP',
                'url' => 'https://www.zee-way.com/support/',
                'description' => 'Contact support to update authorized IP address'
            ],
            'network_error' => [
                'action' => 'Check Network',
                'url' => 'addonmodules.php?module=zeeway&page=diagnostics',
                'description' => 'Run network diagnostics'
            ],
            'configuration_error' => [
                'action' => 'Review Config',
                'url' => 'addonmodules.php?module=zeeway&page=licensing&tab=config',
                'description' => 'Review and update license configuration'
            ]
        ];

        return $actions[$errorType] ?? [
            'action' => 'Contact Support',
            'url' => 'https://www.zee-way.com/support/',
            'description' => 'Get help from Zee-Way technical support'
        ];
    }

    /**
     * Get technical details for admin reference
     */
    private function getTechnicalDetails($errorType, $context)
    {
        $details = [
            'timestamp' => (new DateTime())->format('Y-m-d H:i:s'),
            'error_type' => $errorType,
            'server_ip' => $this->getCurrentServerIP(),
            'validation_endpoint' => 'https://www.zee-way.com/licensecheck.php',
            'context' => $context
        ];

        // Add specific technical information based on error type
        switch ($errorType) {
            case 'ip_mismatch':
                $details['current_ip'] = $context['current_ip'] ?? 'Unknown';
                $details['authorized_ip'] = $context['authorized_ip'] ?? 'Unknown';
                break;
            
            case 'validation_failed':
                $details['http_status'] = $context['http_status'] ?? 'Unknown';
                $details['response_body'] = $context['response_body'] ?? 'No response';
                break;
                
            case 'grace_period':
                $details['grace_expires'] = $context['grace_expires'] ?? 'Unknown';
                $details['failure_count'] = $context['failure_count'] ?? 0;
                break;
        }

        return $details;
    }

    /**
     * Get escalation steps for critical issues
     */
    private function getEscalationSteps($errorType, $serviceType)
    {
        $criticalErrors = ['unlicensed_service', 'expired_license', 'ip_mismatch'];
        
        if (in_array($errorType, $criticalErrors)) {
            return [
                'immediate' => 'Contact Zee-Way support immediately for critical license issues',
                'phone' => self::SUPPORT_CONTACT['emergency'],
                'email' => self::SUPPORT_CONTACT['email'],
                'priority' => 'HIGH - Service functionality affected'
            ];
        }

        return [
            'normal' => 'Contact Zee-Way support during business hours',
            'phone' => self::SUPPORT_CONTACT['phone'],
            'email' => self::SUPPORT_CONTACT['email'],
            'hours' => self::SUPPORT_CONTACT['hours']
        ];
    }

    /**
     * Generate client-friendly message (removes technical details)
     */
    private function generateClientFriendlyMessage($errorData)
    {
        $clientMessage = "We're experiencing an issue with your {$errorData['service_name']} service. ";
        
        switch ($errorData['severity']) {
            case 'critical':
                $clientMessage .= "This requires immediate attention to restore full functionality. ";
                break;
            case 'high':
                $clientMessage .= "Some features may be temporarily unavailable. ";
                break;
            default:
                $clientMessage .= "We're working to resolve this issue. ";
                break;
        }
        
        $clientMessage .= "Please contact our support team for assistance.";
        
        return $clientMessage;
    }

    /**
     * Generate contact CTA for client area
     */
    private function generateContactCTA($serviceType)
    {
        return [
            'primary_text' => 'Contact Support',
            'secondary_text' => 'Get help resolving this issue',
            'email' => self::SUPPORT_CONTACT['email'],
            'phone' => self::SUPPORT_CONTACT['phone'],
            'hours' => self::SUPPORT_CONTACT['hours'],
            'subject' => "License Issue - {$serviceType} Service",
            'ticket_category' => 'licensing'
        ];
    }

    /**
     * Process template placeholders
     */
    private function processTemplate($template, $context)
    {
        foreach ($context as $key => $value) {
            $placeholder = '{' . $key . '}';
            $template = str_replace($placeholder, $value, $template);
        }
        
        return $template;
    }

    /**
     * Generate generic error for unknown error types
     */
    private function generateGenericError($serviceType, $context)
    {
        $serviceName = self::SERVICE_DISPLAY_NAMES[$serviceType] ?? ucfirst($serviceType);
        
        return [
            'title' => 'License Issue',
            'message' => "There is an issue with your {$serviceName} license.",
            'action' => 'Please contact Zee-Way support for assistance.',
            'severity' => 'medium',
            'support_contact' => true,
            'service_type' => $serviceType,
            'service_name' => $serviceName,
            'support_info' => self::SUPPORT_CONTACT
        ];
    }

    /**
     * Get current server IP address
     */
    private function getCurrentServerIP()
    {
        // Try to get external IP
        try {
            $ip = file_get_contents('https://ipv4.icanhazip.com/');
            return trim($ip);
        } catch (Exception $e) {
            // Fallback to server IP
            return $_SERVER['SERVER_ADDR'] ?? 'Unknown';
        }
    }
}
