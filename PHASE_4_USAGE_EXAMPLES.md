# Phase 4 Features - Usage Examples
## Error Handling & UX Implementation

### **Admin Notification System**

#### **Basic Usage**
```php
use Zeeway\Services\NotificationService;

// Initialize the service
$notificationService = new NotificationService();

// Add a licensing notification
$notificationService->addLicenseNotification(
    'License validation failed for WordPress hosting service. Please contact support.',
    'error',
    'wp_hosting_license'
);

// Add a general notification
$notificationService->addNotification(
    'System maintenance scheduled for tonight.',
    'warning'
);

// Render notifications in admin area
$notificationsHtml = $notificationService->renderAllNotifications();
echo $notificationsHtml;
```

#### **Widget Integration**
```php
use Zeeway\Controllers\Admin\LicensingWidgetController;

// Render licensing status widget
$widgetController = new LicensingWidgetController();
$widgetHtml = $widgetController->renderWidget();

// Get notification badge for admin menu
$badgeHtml = $widgetController->renderNotificationBadge();
```

### **Enhanced Error Messaging**

#### **Basic Usage**
```php
use Zeeway\Services\LicenseErrorService;

// Initialize the service
$errorService = new LicenseErrorService();

// Generate admin error message
$adminError = $errorService->generateAdminError(
    'wp_hosting',
    'license_expired',
    ['domain' => 'example.com', 'server_ip' => '192.168.1.100']
);

// Generate client error message
$clientError = $errorService->generateClientError(
    'backup_service',
    'license_invalid',
    ['feature_name' => 'automated backups']
);

// Get troubleshooting steps
$steps = $errorService->getTroubleshootingSteps('ssl_certificate', 'license_expired');
```

#### **Enhanced Exception Handling**
```php
use Zeeway\Exceptions\LicenseException;
use Zeeway\Services\LicenseErrorService;

// Throw enhanced exception with error context
$errorService = new LicenseErrorService();
$errorData = $errorService->generateErrorMessage(
    'cdn_service',
    'license_invalid',
    ['domain' => 'example.com']
);

throw LicenseException::unlicensedService('CDN service', $errorData);
```

### **Client Area Graceful Degradation**

#### **Basic Usage**
```php
use Zeeway\Services\ClientMessageService;

// Initialize the service
$clientService = new ClientMessageService();

// Get graceful degradation for a service page
$degradation = $clientService->getServicePageDegradation('backup', [
    'reason' => 'maintenance',
    'service_name' => 'Backup Service'
]);

// Check if feature should be hidden
if ($clientService->shouldHideFeature('billing_integration')) {
    // Hide sensitive billing information
}

// Get placeholder content
$placeholder = $clientService->getPlaceholderContent('backup_status');
```

#### **Client Message Rendering**
```php
use Zeeway\Services\ClientMessageService;

$clientService = new ClientMessageService();

// Get feature unavailable message
$message = $clientService->getFeatureUnavailableMessage('ssl_management', [
    'reason' => 'upgrade_required',
    'feature_name' => 'SSL Certificate Management'
]);

// Render the message HTML
echo $message['html'];

// Get support contact information
$supportInfo = $clientService->getSupportContact();
```

### **Hook Integration**

#### **Licensing Hooks (Admin)**
```php
// Automatic integration via hooks.php
// No manual code required - hooks are automatically registered

// The LicensingHooksManager will:
// - Trigger notifications on license violations
// - Generate error messages with context
// - Log issues to WHMCS activity log
// - Show admin alerts for critical issues
```

#### **Client Area Hooks**
```php
// Automatic integration via hooks.php
// No manual code required - hooks are automatically registered

// The ClientAreaHooksManager will:
// - Apply graceful degradation to unlicensed services
// - Hide sensitive information for unlicensed accounts
// - Show user-friendly messages instead of errors
// - Provide alternative content and support options
```

### **Testing Examples**

#### **Testing Notifications**
```php
// Test notification creation and display
$notificationService = new NotificationService();

// Add test notifications of different severities
$notificationService->addNotification('Test info message', 'info');
$notificationService->addNotification('Test warning message', 'warning');
$notificationService->addNotification('Test error message', 'error');
$notificationService->addLicenseNotification('Test license critical', 'critical', 'test_service');

// Verify notification counts
$counts = $notificationService->getNotificationCounts();
var_dump($counts); // Should show counts by severity
```

#### **Testing Error Messages**
```php
// Test error message generation
$errorService = new LicenseErrorService();

// Test different error types
$errors = [
    'license_expired' => $errorService->generateErrorMessage('wp_hosting', 'license_expired'),
    'license_invalid' => $errorService->generateErrorMessage('backup', 'license_invalid'),
    'validation_failed' => $errorService->generateErrorMessage('ssl', 'validation_failed')
];

foreach ($errors as $type => $error) {
    echo "Error Type: $type\n";
    echo "Message: " . $error['message'] . "\n";
    echo "Steps: " . implode(', ', $error['troubleshooting_steps']) . "\n\n";
}
```

#### **Testing Client Degradation**
```php
// Test graceful degradation
$clientService = new ClientMessageService();

// Test different service types
$services = ['backup', 'ssl', 'analytics', 'cdn'];

foreach ($services as $service) {
    $degradation = $clientService->getServicePageDegradation($service);
    
    echo "Service: $service\n";
    echo "Hide sensitive info: " . ($degradation['hide_sensitive_info'] ? 'Yes' : 'No') . "\n";
    echo "Alternative content: " . $degradation['alternative_content']['title'] . "\n";
    echo "Message: " . $degradation['message']['title'] . "\n\n";
}
```

### **Integration with WHMCS Templates**

#### **Admin Template Integration**
```smarty
{* In admin template *}
{if $zeeway_notifications}
    {$zeeway_notifications}
{/if}

{* Widget integration *}
<div class="licensing-widget">
    {$zeeway_licensing_widget}
</div>
```

#### **Client Area Template Integration**
```smarty
{* In client area product template *}
{if $zeeway_degradation}
    {if $zeeway_degradation.show_placeholder}
        <div class="zeeway-placeholder-content">
            {$zeeway_alternative_content.title}
        </div>
    {/if}
    
    {$zeeway_message}
{/if}

{* Hide sensitive information if degraded *}
{if !$zeeway_degradation.hide_sensitive_info}
    <tr>
        <td>Password:</td>
        <td>{$password}</td>
    </tr>
{/if}
```

### **Configuration Options**

#### **Notification Configuration**
```php
// Customize notification settings
$notificationService = new NotificationService();

// Set custom cleanup threshold (default: 50)
$notificationService->cleanupOldNotifications(30);

// Set custom severity display
$customSeverities = ['info', 'warning', 'error', 'critical'];
```

#### **Error Message Configuration**
```php
// Customize error service settings
$errorService = new LicenseErrorService();

// Override support contact (if needed)
$customContext = [
    'support_email' => 'custom-support@company.com',
    'support_phone' => '+1-555-123-4567'
];
```

#### **Client Message Configuration**
```php
// Customize client service settings
$clientService = new ClientMessageService();

// Get current support contact settings
$support = $clientService->getSupportContact();

// Modify configuration if needed (via constructor or config array)
```

---

## **Best Practices**

### **Error Handling**
1. Always provide context in error messages
2. Use appropriate severity levels for notifications
3. Include troubleshooting steps when possible
4. Log important licensing events

### **User Experience**
1. Use graceful degradation instead of hard failures
2. Provide clear, actionable error messages
3. Offer alternative content when features are unavailable
4. Include support contact information

### **Performance**
1. Use session-based notifications for temporary alerts
2. Implement efficient hook processing
3. Cache template-rendered content when possible
4. Minimize database queries in degradation logic

### **Security**
1. Hide sensitive information for unlicensed services
2. Validate all user inputs in error contexts
3. Use proper HTML escaping in all output
4. Log security-related licensing events
