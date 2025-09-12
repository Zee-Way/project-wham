# PHASE 2 CRITICAL INTEGRATION - IMMEDIATE PRIORITIES

## Overview
Phase 1 foundations are complete. Phase 2 addresses critical gaps identified in architectural review that prevent the system from being functional.

---

## T2.1: Cron Integration for Background Validation ⚡ CRITICAL

**Priority**: Critical  
**Estimate**: 1 day  
**Status**: Ready to implement  
**Dependencies**: Phase 1 complete ✅

### Description
Wire existing `LicensingService::validatePendingLicenses()` into the cron system for automatic background validation. Currently, licenses are only validated on-demand, defeating the purpose of proactive validation.

### Implementation Plan
```php
// Add to addons/zeeway/cron.php in the 'hourly' case:
case 'hourly':
    // ... existing hourly tasks ...
    
    // Add license validation
    if (class_exists('ZeeWay\Services\LicensingService')) {
        try {
            $licensingService = new \ZeeWay\Services\LicensingService();
            $results = $licensingService->validatePendingLicenses();
            
            $successCount = 0;
            $failureCount = 0;
            
            foreach ($results as $result) {
                if ($result['result']['success']) {
                    $successCount++;
                } else {
                    $failureCount++;
                    logActivity("License validation failed for {$result['service_type']}: {$result['result']['message']}");
                }
            }
            
            if ($successCount > 0 || $failureCount > 0) {
                logActivity("License validation completed: {$successCount} successful, {$failureCount} failed");
            }
            
        } catch (Exception $e) {
            logActivity("License validation cron error: " . $e->getMessage());
        }
    }
    break;
```

### Acceptance Criteria
- [ ] Valid licenses checked every 24 hours automatically
- [ ] Grace/invalid licenses checked every 1 hour automatically  
- [ ] Validation failures logged to WHMCS activity log
- [ ] Cron execution doesn't break existing hourly tasks
- [ ] Error handling prevents cron failures

### Files to Modify
- `addons/zeeway/cron.php` - Add licensing validation to hourly case

---

## T2.2: Development License Bypass System ⚡ HIGH

**Priority**: High  
**Estimate**: 0.5 days  
**Status**: Ready to implement  
**Dependencies**: Phase 1 complete ✅

### Description
Implement `.zeeway_license_bypass` file system for development/testing environments. This is essential for testing the system without requiring actual Zee-Way licenses.

### Implementation Plan

#### 1. Update LicensingService with bypass detection
```php
// Add to ZeeWay\Services\LicensingService class:

/**
 * Check if development license bypass is active
 */
private function isDevelopmentBypassActive()
{
    $bypassFile = dirname(__DIR__, 2) . '/.zeeway_license_bypass';
    
    if (!file_exists($bypassFile)) {
        return false;
    }
    
    $content = trim(file_get_contents($bypassFile));
    $today = date('Y-m-d');
    
    // File must contain today's date for security
    if ($content !== $today) {
        return false;
    }
    
    // Only allow in development environments
    $isDevelopment = (
        defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE ||
        strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false ||
        strpos($_SERVER['HTTP_HOST'] ?? '', '.local') !== false
    );
    
    if ($isDevelopment) {
        logActivity("ZeeWay License Bypass: Development bypass active for " . ($_SERVER['HTTP_HOST'] ?? 'CLI'));
        return true;
    }
    
    return false;
}

/**
 * Check if a specific service type is licensed (with bypass support)
 */
public function isServiceLicensed($serviceType)
{
    if ($this->isDevelopmentBypassActive()) {
        return true;
    }
    
    return License::isServiceLicensed($serviceType);
}

/**
 * Check if the parent WHAM module is licensed (with bypass support)  
 */
public function isWhamLicensed()
{
    if ($this->isDevelopmentBypassActive()) {
        return true;
    }
    
    return License::isWhamLicenseValid();
}
```

#### 2. Create example bypass file
```
# Content of .zeeway_license_bypass.example
2025-09-11

# Instructions:
# 1. Copy this file to .zeeway_license_bypass (remove .example)
# 2. Update the date to today's date (YYYY-MM-DD format)
# 3. File must be renewed daily for security
# 4. Only works in development environments (localhost, .local domains)
# 5. Bypass usage is logged to WHMCS activity log
```

### Acceptance Criteria
- [ ] `.zeeway_license_bypass` file with current date bypasses all license checks
- [ ] Bypass only works in development environments (localhost, .local, etc.)
- [ ] Bypass usage is logged for security auditing
- [ ] File requires daily renewal (date-based)
- [ ] Production environments ignore bypass file
- [ ] Example file provided with instructions

### Files to Modify/Create
- `addons/zeeway/lib/Services/LicensingService.php` - Add bypass methods
- `addons/zeeway/.zeeway_license_bypass.example` - Create example file
- `addons/zeeway/.gitignore` - Add `.zeeway_license_bypass` to ignore list

---

## T2.3: Admin Licensing Dashboard ⚡ CRITICAL

**Priority**: Critical  
**Estimate**: 3 days  
**Status**: Ready to implement  
**Dependencies**: Phase 1 complete ✅

### Description
Create admin interface for viewing license status, manual validation, and troubleshooting. Without this, admins have no way to see or manage licensing.

### Implementation Plan

#### 1. Admin Page Structure
```php
// addons/zeeway/admin/licensing.php
<?php
require_once dirname(__DIR__) . '/lib/bootstrap.php';

use ZeeWay\Controllers\Admin\LicensingController;

$controller = new LicensingController();
$controller->handleRequest();
```

#### 2. Controller Implementation
```php
// addons/zeeway/lib/Controllers/Admin/LicensingController.php
<?php
namespace ZeeWay\Controllers\Admin;

use ZeeWay\Services\LicensingService;
use ZeeWay\Models\License;

class LicensingController extends BaseAdminController
{
    public function index()
    {
        $licensingService = new LicensingService();
        
        $data = [
            'licenses' => License::getLicenseStatusSummary(),
            'server_ip' => $this->getCurrentServerIP(),
            'validation_endpoint' => License::VALIDATION_ENDPOINT,
            'bypass_active' => $licensingService->isDevelopmentBypassActive()
        ];
        
        return $this->render('licensing/index', $data);
    }
    
    public function validateService()
    {
        $serviceType = $_POST['service_type'] ?? null;
        
        if (!$serviceType) {
            return $this->jsonError('Service type required');
        }
        
        try {
            $licensingService = new LicensingService();
            $result = $licensingService->validateServiceLicense($serviceType);
            
            return $this->jsonSuccess('Validation completed', $result);
            
        } catch (Exception $e) {
            return $this->jsonError('Validation failed: ' . $e->getMessage());
        }
    }
    
    public function validateAll()
    {
        try {
            $licensingService = new LicensingService();
            $results = $licensingService->validatePendingLicenses();
            
            return $this->jsonSuccess('All validations completed', $results);
            
        } catch (Exception $e) {
            return $this->jsonError('Validation failed: ' . $e->getMessage());
        }
    }
}
```

#### 3. Template Structure
```html
<!-- addons/zeeway/templates/admin/licensing/index.tpl -->
<div class="licensing-dashboard">
    <div class="row">
        <div class="col-md-12">
            <h2>License Management</h2>
            
            {if $bypass_active}
                <div class="alert alert-warning">
                    <strong>Development Mode:</strong> License bypass is active
                </div>
            {/if}
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        License Status 
                        <button class="btn btn-sm btn-primary pull-right" onclick="validateAllLicenses()">
                            Check All Now
                        </button>
                    </h3>
                </div>
                <div class="panel-body">
                    <div class="row">
                        {foreach $licenses as $license}
                            {include file="licensing/service-card.tpl" license=$license}
                        {/foreach}
                    </div>
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">Server Information</h3>
                </div>
                <div class="panel-body">
                    <table class="table table-striped">
                        <tr>
                            <td><strong>Server IP Address:</strong></td>
                            <td><code>{$server_ip}</code></td>
                        </tr>
                        <tr>
                            <td><strong>Validation Endpoint:</strong></td>
                            <td><code>{$validation_endpoint}</code></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
```

### Acceptance Criteria
- [ ] Dashboard shows status of all service licenses (WHAM, WordPress, etc.)
- [ ] Manual validation triggers immediate license checks  
- [ ] Grace period countdowns visible for failing licenses
- [ ] Server IP address and validation history displayed
- [ ] Admin notifications for unlicensed services
- [ ] Development bypass status clearly indicated
- [ ] AJAX-powered real-time validation updates

### Files to Create
- `addons/zeeway/admin/licensing.php`
- `addons/zeeway/lib/Controllers/Admin/LicensingController.php`  
- `addons/zeeway/templates/admin/licensing/index.tpl`
- `addons/zeeway/templates/admin/licensing/service-card.tpl`
- `addons/zeeway/assets/js/admin-licensing.js`
- `addons/zeeway/assets/css/admin-licensing.css`

---

## Implementation Order

1. **T2.2: Development Bypass** (0.5 days) - Enable testing
2. **T2.1: Cron Integration** (1 day) - Make system functional  
3. **T2.3: Admin Dashboard** (3 days) - Enable management

**Total Phase 2: 4.5 days**

After Phase 2 completion, the licensing system will be functional and manageable, ready for Phase 3 (WHMCS Hooks Integration).
