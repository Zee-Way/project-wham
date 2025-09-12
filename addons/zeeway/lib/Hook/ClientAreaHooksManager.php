<?php

namespace Zeeway\Hook;

use Zeeway\Services\ClientMessageService;
use Zeeway\Models\License;
use Exception;

/**
 * Client Area Hooks Manager
 * 
 * Manages graceful degradation in client area when features are unlicensed.
 * Provides seamless user experience with helpful messaging.
 */
class ClientAreaHooksManager
{
    private ClientMessageService $clientMessageService;
    private License $licenseModel;
    
    // Features that should be gracefully degraded
    private array $degradableFeatures = [
        'backup_management',
        'ssl_certificate_status',
        'website_analytics', 
        'cdn_statistics',
        'performance_metrics',
        'security_dashboard',
        'advanced_settings'
    ];

    public function __construct()
    {
        $this->clientMessageService = new ClientMessageService();
        $this->licenseModel = new License();
    }

    /**
     * Register all client area hooks
     */
    public function register(): void
    {
        // Hook into client area page display
        add_hook('ClientAreaPage', 1, [$this, 'handleClientAreaPage']);
        
        // Hook into service page display
        add_hook('ClientAreaPageProductDetails', 1, [$this, 'handleServicePage']);
        
        // Hook into client area head to add CSS
        add_hook('ClientAreaHeadOutput', 1, [$this, 'addClientAreaCSS']);
        
        // Hook into template variables to modify content
        add_hook('ClientAreaPageProductDetailsOutput', 1, [$this, 'processServicePageOutput']);
    }

    /**
     * Handle client area page display
     */
    public function handleClientAreaPage(array $vars): array
    {
        $template = $vars['templatefile'] ?? '';
        
        // Apply degradation to specific templates
        switch ($template) {
            case 'clientareaproducts':
                return $this->handleProductsPage($vars);
                
            case 'clientareadomains':
                return $this->handleDomainsPage($vars);
                
            case 'clientareasupport':
                return $this->handleSupportPage($vars);
                
            default:
                return $vars;
        }
    }

    /**
     * Handle service page display
     */
    public function handleServicePage(array $vars): array
    {
        $serviceId = $vars['serviceid'] ?? 0;
        $productType = $vars['producttype'] ?? '';
        
        if (!$this->isZeewayService($productType)) {
            return $vars;
        }

        // Check license status for this service
        $isLicensed = $this->checkServiceLicense($productType);
        
        if (!$isLicensed) {
            $vars = $this->applyServicePageDegradation($vars, $productType);
        }
        
        return $vars;
    }

    /**
     * Add client area CSS for graceful degradation
     */
    public function addClientAreaCSS(array $vars): string
    {
        $css = '
        <style>
        .zeeway-client-message {
            margin: 15px 0;
            border-radius: 5px;
        }
        .zeeway-client-message .message-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }
        .zeeway-client-message .message-header i {
            margin-right: 8px;
            font-size: 18px;
        }
        .zeeway-client-message .message-header h5 {
            margin: 0;
        }
        .zeeway-client-message .message-actions {
            margin-top: 15px;
        }
        .zeeway-client-message .message-actions .btn {
            margin-right: 10px;
        }
        .zeeway-placeholder-content {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 5px;
            padding: 30px;
            text-align: center;
            color: #6c757d;
        }
        .zeeway-placeholder-content i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #adb5bd;
        }
        .zeeway-hidden-feature {
            display: none !important;
        }
        .zeeway-disabled-section {
            opacity: 0.5;
            pointer-events: none;
            position: relative;
        }
        .zeeway-disabled-section::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
            z-index: 10;
        }
        </style>';
        
        return $css;
    }

    /**
     * Process service page output for content modification
     */
    public function processServicePageOutput(array $vars): array
    {
        $output = $vars['output'] ?? '';
        $serviceId = $vars['serviceid'] ?? 0;
        $productType = $vars['producttype'] ?? '';
        
        if (!$this->isZeewayService($productType)) {
            return $vars;
        }

        // Check if service is licensed
        $isLicensed = $this->checkServiceLicense($productType);
        
        if (!$isLicensed) {
            $output = $this->modifyServicePageContent($output, $productType);
            $vars['output'] = $output;
        }
        
        return $vars;
    }

    /**
     * Apply degradation to products page
     */
    private function handleProductsPage(array $vars): array
    {
        // Add notification about service status if needed
        $unlicensedServices = $this->getUnlicensedServices();
        
        if (!empty($unlicensedServices)) {
            $message = $this->clientMessageService->getFeatureUnavailableMessage(
                'service_features',
                [
                    'reason' => 'maintenance',
                    'feature_name' => 'advanced features'
                ]
            );
            
            $vars['zeeway_service_notice'] = $message['html'];
        }
        
        return $vars;
    }

    /**
     * Apply degradation to domains page  
     */
    private function handleDomainsPage(array $vars): array
    {
        // Check if domain-related services are licensed
        $domainServicesLicensed = $this->checkServiceLicense('ssl') && 
                                  $this->checkServiceLicense('cdn');
        
        if (!$domainServicesLicensed) {
            $placeholder = $this->clientMessageService->getPlaceholderContent('ssl_info');
            $vars['zeeway_ssl_placeholder'] = $placeholder;
        }
        
        return $vars;
    }

    /**
     * Apply degradation to support page
     */
    private function handleSupportPage(array $vars): array
    {
        // Always show enhanced support contact information
        $supportContact = $this->clientMessageService->getSupportContact();
        $vars['zeeway_support_info'] = $supportContact;
        
        return $vars;
    }

    /**
     * Apply service page degradation
     */
    private function applyServicePageDegradation(array $vars, string $serviceType): array
    {
        $degradation = $this->clientMessageService->getServicePageDegradation($serviceType);
        
        // Add degradation data to template vars
        $vars['zeeway_degradation'] = $degradation;
        $vars['zeeway_message'] = $degradation['message']['html'];
        $vars['zeeway_alternative_content'] = $degradation['alternative_content'];
        
        // Hide sensitive information
        if ($degradation['hide_sensitive_info']) {
            unset($vars['password']);
            unset($vars['serverip']);
            unset($vars['dedicatedip']);
        }

        return $vars;
    }

    /**
     * Modify service page content to apply graceful degradation
     */
    private function modifyServicePageContent(string $output, string $serviceType): string
    {
        $degradation = $this->clientMessageService->getServicePageDegradation($serviceType);
        
        // Replace sensitive sections with placeholders
        if ($degradation['hide_sensitive_info']) {
            // Hide password fields
            $output = preg_replace(
                '/<tr[^>]*>\s*<td[^>]*>[^<]*password[^<]*<\/td>\s*<td[^>]*>.*?<\/td>\s*<\/tr>/is',
                $this->generatePlaceholderRow('Password', 'Contact support for password information'),
                $output
            );
            
            // Hide server IP information
            $output = preg_replace(
                '/<tr[^>]*>\s*<td[^>]*>[^<]*IP[^<]*<\/td>\s*<td[^>]*>.*?<\/td>\s*<\/tr>/is',
                $this->generatePlaceholderRow('Server IP', 'Contact support for server information'),
                $output
            );
        }

        // Add service message at the top
        $messageHtml = $degradation['message']['html'];
        $output = preg_replace(
            '/(<div[^>]*class[^>]*panel-body[^>]*>)/i',
            '$1' . $messageHtml,
            $output,
            1
        );

        return $output;
    }

    /**
     * Generate placeholder table row
     */
    private function generatePlaceholderRow(string $label, string $message): string
    {
        return '<tr>
            <td><strong>' . htmlspecialchars($label) . '</strong></td>
            <td class="zeeway-placeholder-content">
                <i class="fa fa-info-circle"></i>
                <div>' . htmlspecialchars($message) . '</div>
            </td>
        </tr>';
    }

    /**
     * Check if service is Zeeway-managed
     */
    private function isZeewayService(string $productType): bool
    {
        $zeewayServices = [
            'zeeway',
            'zeeway_backup', 
            'zeeway_ssl',
            'zeeway_analytics',
            'zeeway_cdn'
        ];
        
        return in_array($productType, $zeewayServices) || 
               strpos($productType, 'zeeway') !== false;
    }

    /**
     * Check license status for service type
     */
    private function checkServiceLicense(string $serviceType): bool
    {
        try {
            // Map product type to license service type
            $licenseServiceType = $this->mapProductToLicenseType($serviceType);
            
            $license = License::forServiceType($licenseServiceType);
            return $license && $license->status === License::STATUS_VALID;
            
        } catch (Exception $e) {
            // If we can't check license, assume unlicensed for graceful degradation
            return false;
        }
    }

    /**
     * Map product type to license service type
     */
    private function mapProductToLicenseType(string $productType): string
    {
        $mapping = [
            'zeeway' => 'wham',
            'zeeway_backup' => 'backup',
            'zeeway_ssl' => 'ssl', 
            'zeeway_analytics' => 'analytics',
            'zeeway_cdn' => 'cdn'
        ];
        
        return $mapping[$productType] ?? 'wham';
    }

    /**
     * Get list of unlicensed services
     */
    private function getUnlicensedServices(): array
    {
        $unlicensed = [];
        $serviceTypes = ['wham', 'backup', 'ssl', 'analytics', 'cdn'];
        
        foreach ($serviceTypes as $serviceType) {
            if (!$this->checkServiceLicense($serviceType)) {
                $unlicensed[] = $serviceType;
            }
        }
        
        return $unlicensed;
    }
}
