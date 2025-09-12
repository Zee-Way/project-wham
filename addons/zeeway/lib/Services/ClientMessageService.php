<?php

namespace Zeeway\Services;

use Zeeway\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * Client Message Service
 * 
 * Handles graceful degradation for client area when features are unlicensed.
 * Provides user-friendly messaging and alternative options.
 */
class ClientMessageService
{
    private License $licenseModel;
    
    // Configuration defaults
    private array $config = [
        'zeeway_show_support_contact' => true,
        'zeeway_support_email' => 'support@zeeway.com',
        'zeeway_support_phone' => '',
        'zeeway_support_hours' => 'Monday-Friday 9AM-5PM EST',
        'zeeway_contact_form_url' => '/contact.php',
        'zeeway_knowledge_base_url' => '/knowledgebase.php',
        'zeeway_company_name' => 'Zeeway'
    ];
    
    // Message templates for different scenarios
    private array $messageTemplates = [
        'feature_unavailable' => [
            'title' => 'Feature Temporarily Unavailable',
            'message' => 'This feature is currently being updated to serve you better. Please check back soon or contact support if you need immediate assistance.',
            'type' => 'info',
            'show_contact' => true
        ],
        'service_maintenance' => [
            'title' => 'Service Maintenance',
            'message' => 'This service is currently undergoing maintenance to improve performance and reliability. We apologize for any inconvenience.',
            'type' => 'warning',
            'show_contact' => false
        ],
        'upgrade_required' => [
            'title' => 'Upgrade Required',
            'message' => 'This feature requires a service upgrade. Contact our sales team to learn about available options.',
            'type' => 'info',
            'show_contact' => true,
            'show_upgrade' => true
        ],
        'coming_soon' => [
            'title' => 'Coming Soon',
            'message' => 'This exciting new feature will be available soon! We\'ll notify you when it\'s ready.',
            'type' => 'info',
            'show_contact' => false
        ]
    ];

    public function __construct(License $licenseModel = null)
    {
        $this->licenseModel = $licenseModel ?? new License();
    }

    /**
     * Get configuration value with default fallback
     */
    private function getConfig(string $key, $default = null)
    {
        // Handle special WHMCS settings
        if ($key === 'zeeway_company_name') {
            return $this->getWhmcsCompanyName($default ?? 'Zeeway');
        }
        
        return $this->config[$key] ?? $default;
    }

    /**
     * Get company name from WHMCS configuration
     */
    private function getWhmcsCompanyName(string $default = 'Zeeway'): string
    {
        try {
            // Check if WHMCS database is available
            if (!class_exists('WHMCS\Database\Capsule')) {
                return $default;
            }
            
            $result = DatabaseCapsule::table('tblconfiguration')
                ->where('setting', 'CompanyName')
                ->first();
            
            return $result && !empty($result->value) ? $result->value : $default;
            
        } catch (Exception $e) {
            // Log error if logging is available
            if (function_exists('logActivity')) {
                logActivity('ZeeWay ClientMessageService: Failed to get company name - ' . $e->getMessage());
            }
            return $default;
        }
    }

    /**
     * Get client-friendly message for unlicensed feature
     */
    public function getFeatureUnavailableMessage(string $feature, array $context = []): array
    {
        $template = $this->getMessageTemplate($feature, $context);
        
        return [
            'title' => $template['title'],
            'message' => $this->processMessageTemplate($template['message'], $context),
            'type' => $template['type'],
            'html' => $this->renderMessageHTML($template, $context),
            'actions' => $this->getAvailableActions($template, $context)
        ];
    }

    /**
     * Get graceful degradation for service page
     */
    public function getServicePageDegradation(string $serviceType, array $context = []): array
    {
        $degradation = [
            'show_placeholder' => true,
            'hide_sensitive_info' => true,
            'alternative_content' => $this->getAlternativeContent($serviceType),
            'message' => $this->getFeatureUnavailableMessage($serviceType, $context)
        ];

        // Add service-specific degradation
        switch ($serviceType) {
            case 'backup':
                $degradation['show_backup_info'] = false;
                $degradation['show_last_backup'] = false;
                $degradation['alternative_content']['title'] = 'Backup Service Information';
                $degradation['alternative_content']['description'] = 'Your data protection is important to us. Contact support for backup status and options.';
                break;

            case 'ssl':
                $degradation['show_ssl_status'] = false;
                $degradation['show_certificate_details'] = false;
                $degradation['alternative_content']['title'] = 'SSL Certificate Service';
                $degradation['alternative_content']['description'] = 'Secure your website with SSL certificates. Contact our team for available options.';
                break;

            case 'analytics':
                $degradation['show_stats'] = false;
                $degradation['show_reports'] = false;
                $degradation['alternative_content']['title'] = 'Website Analytics';
                $degradation['alternative_content']['description'] = 'Get insights into your website performance. This feature will be available soon.';
                break;

            case 'cdn':
                $degradation['show_cdn_stats'] = false;
                $degradation['show_cache_status'] = false;
                $degradation['alternative_content']['title'] = 'Content Delivery Network';
                $degradation['alternative_content']['description'] = 'Speed up your website with our global CDN. Contact sales for more information.';
                break;
        }

        return $degradation;
    }

    /**
     * Render client message as HTML
     */
    public function renderClientMessage(array $messageData): string
    {
        $type = $messageData['type'] ?? 'info';
        $iconClass = $this->getIconClass($type);
        
        $html = '<div class="zeeway-client-message alert alert-' . $type . '">';
        $html .= '<div class="message-header">';
        $html .= '<i class="' . $iconClass . '"></i>';
        $html .= '<h5>' . htmlspecialchars($messageData['title']) . '</h5>';
        $html .= '</div>';
        $html .= '<div class="message-content">';
        $html .= '<p>' . htmlspecialchars($messageData['message']) . '</p>';
        
        if (!empty($messageData['actions'])) {
            $html .= '<div class="message-actions">';
            foreach ($messageData['actions'] as $action) {
                $html .= $this->renderActionButton($action);
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Get placeholder content for unlicensed sections
     */
    public function getPlaceholderContent(string $section): array
    {
        $placeholders = [
            'dashboard_widget' => [
                'title' => 'Service Overview',
                'content' => 'Your service information will appear here once fully activated.',
                'icon' => 'fa-cog'
            ],
            'stats_panel' => [
                'title' => 'Statistics',
                'content' => 'Detailed statistics and reports will be available here.',
                'icon' => 'fa-chart-bar'
            ],
            'backup_status' => [
                'title' => 'Backup Status',
                'content' => 'Backup information and controls will be displayed here.',
                'icon' => 'fa-shield-alt'
            ],
            'ssl_info' => [
                'title' => 'SSL Certificate',
                'content' => 'SSL certificate details and management options will appear here.',
                'icon' => 'fa-lock'
            ]
        ];

        return $placeholders[$section] ?? [
            'title' => 'Service Information',
            'content' => 'This section will be available once the service is fully configured.',
            'icon' => 'fa-info-circle'
        ];
    }

    /**
     * Check if feature should be hidden or shown with message
     */
    public function shouldHideFeature(string $feature): bool
    {
        $hideFeatures = [
            'billing_integration',
            'payment_processing', 
            'sensitive_data_access',
            'admin_controls'
        ];

        return in_array($feature, $hideFeatures);
    }

    /**
     * Get alternative content suggestions
     */
    public function getAlternativeContent(string $serviceType): array
    {
        $alternatives = [
            'backup' => [
                'title' => 'Data Protection',
                'description' => 'Learn about our backup solutions and data protection services.',
                'suggestions' => [
                    'Contact support for backup status',
                    'Learn about backup best practices',
                    'Explore our data protection plans'
                ]
            ],
            'ssl' => [
                'title' => 'Website Security',
                'description' => 'Secure your website with SSL certificates and security features.',
                'suggestions' => [
                    'Contact sales for SSL options',
                    'Learn about website security',
                    'View security best practices'
                ]
            ],
            'analytics' => [
                'title' => 'Website Insights',
                'description' => 'Get valuable insights about your website performance and visitors.',
                'suggestions' => [
                    'Check back soon for analytics',
                    'Contact support for current status',
                    'Learn about available reporting tools'
                ]
            ]
        ];

        return $alternatives[$serviceType] ?? [
            'title' => 'Service Information',
            'description' => 'This service provides enhanced functionality for your account.',
            'suggestions' => [
                'Contact support for more information',
                'Check service documentation',
                'Explore available options'
            ]
        ];
    }

    /**
     * Get contact information for support
     */
    public function getSupportContact(): array
    {
        return [
            'show_contact' => $this->getConfig('zeeway_show_support_contact', true),
            'support_email' => $this->getConfig('zeeway_support_email', 'support@zeeway.com'),
            'support_phone' => $this->getConfig('zeeway_support_phone', ''),
            'support_hours' => $this->getConfig('zeeway_support_hours', 'Monday-Friday 9AM-5PM EST'),
            'contact_form_url' => $this->getConfig('zeeway_contact_form_url', '/contact.php'),
            'knowledge_base_url' => $this->getConfig('zeeway_knowledge_base_url', '/knowledgebase.php')
        ];
    }

    /**
     * Get message template based on feature and context
     */
    private function getMessageTemplate(string $feature, array $context): array
    {
        // Determine appropriate template based on context
        if (isset($context['reason'])) {
            switch ($context['reason']) {
                case 'maintenance':
                    return $this->messageTemplates['service_maintenance'];
                case 'upgrade_required':
                    return $this->messageTemplates['upgrade_required'];
                case 'coming_soon':
                    return $this->messageTemplates['coming_soon'];
            }
        }

        // Default to feature unavailable
        return $this->messageTemplates['feature_unavailable'];
    }

    /**
     * Process message template with context variables
     */
    private function processMessageTemplate(string $template, array $context): string
    {
        $variables = [
            '{feature}' => $context['feature_name'] ?? 'feature',
            '{service}' => $context['service_name'] ?? 'service',
            '{support_email}' => $this->getSupportContact()['support_email'],
            '{company_name}' => $this->getConfig('zeeway_company_name', 'Zeeway')
        ];

        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    /**
     * Render message HTML with template
     */
    private function renderMessageHTML(array $template, array $context): string
    {
        $messageData = [
            'title' => $template['title'],
            'message' => $this->processMessageTemplate($template['message'], $context),
            'type' => $template['type'],
            'actions' => $this->getAvailableActions($template, $context)
        ];

        return $this->renderClientMessage($messageData);
    }

    /**
     * Get available actions for message template
     */
    private function getAvailableActions(array $template, array $context): array
    {
        $actions = [];
        $supportContact = $this->getSupportContact();

        if ($template['show_contact'] ?? false) {
            if (!empty($supportContact['support_email'])) {
                $actions[] = [
                    'type' => 'email',
                    'label' => 'Contact Support',
                    'url' => 'mailto:' . $supportContact['support_email'],
                    'class' => 'btn btn-primary btn-sm'
                ];
            }

            if (!empty($supportContact['contact_form_url'])) {
                $actions[] = [
                    'type' => 'link',
                    'label' => 'Contact Form',
                    'url' => $supportContact['contact_form_url'],
                    'class' => 'btn btn-outline-primary btn-sm'
                ];
            }
        }

        if ($template['show_upgrade'] ?? false) {
            $actions[] = [
                'type' => 'link',
                'label' => 'Upgrade Options',
                'url' => '/upgrade.php',
                'class' => 'btn btn-success btn-sm'
            ];
        }

        if (!empty($supportContact['knowledge_base_url'])) {
            $actions[] = [
                'type' => 'link',
                'label' => 'Learn More',
                'url' => $supportContact['knowledge_base_url'],
                'class' => 'btn btn-outline-secondary btn-sm'
            ];
        }

        return $actions;
    }

    /**
     * Render action button HTML
     */
    private function renderActionButton(array $action): string
    {
        $html = '<a href="' . htmlspecialchars($action['url']) . '" ';
        $html .= 'class="' . htmlspecialchars($action['class']) . '"';
        
        if ($action['type'] === 'email') {
            $html .= ' target="_blank"';
        }
        
        $html .= '>' . htmlspecialchars($action['label']) . '</a> ';
        
        return $html;
    }

    /**
     * Get icon class for message type
     */
    private function getIconClass(string $type): string
    {
        $icons = [
            'info' => 'fa fa-info-circle',
            'warning' => 'fa fa-exclamation-triangle',
            'danger' => 'fa fa-exclamation-circle',
            'success' => 'fa fa-check-circle'
        ];

        return $icons[$type] ?? 'fa fa-info-circle';
    }
}
