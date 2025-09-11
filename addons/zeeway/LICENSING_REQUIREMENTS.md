# ZeeWay PHP Sodium Extension Requirements

This document outlines the runtime checks and requirements for the php-s### LicensingService Methods

```php
// Check if sodium extension is available
LicensingService::isSodiumAvailable(): bool

// Source protection is always enabled (not configurable)
LicensingService::isLicensingEnabled(): bool

// Validate requirements and get status message
LicensingService::validateLicensingRequirements(): array

// Get comprehensive system report
LicensingService::getSystemRequirementsReport(): array

// Log warning about missing sodium
LicensingService::logSodiumWarning(): void
```n for source protection in distributed ZeeWay modules.

## PHP Sodium Extension Requirement

The ZeeWay addon **requires** the `php-sodium` (libsodium) extension for source protection. This extension is used for:

- Binary protection and encrypted source artifacts
- License-specific functionality with authenticated encryption
- Advanced source code protection features

**Note:** The php-sodium extension is NOT used for primary secret storage - WHMCS SafeStorage remains the canonical backend for secrets.

**Important:** Source protection is built-in and always enabled in distributed versions. This is not a user-configurable option.

## Configuration

**Note:** Source protection is always enabled and cannot be disabled. The php-sodium extension is mandatory.

### Runtime Checks

The addon performs the following checks:

#### On Activation

- Validates php-sodium extension availability
- Logs warnings if extension not found
- Allows activation to continue with warnings

#### On Admin Access

- Validates requirements before processing admin requests
- Shows error page if php-sodium is missing
- Logs warnings to WHMCS activity log

#### Dashboard Display

- Shows warning banner if system requirements are not met
- Provides link to detailed system requirements page

## System Requirements Page

Access: **Addon Modules > ZeeWay > System Requirements**

Displays:

- PHP version status
- Source Protection status (always enabled)
- PHP Sodium extension status (loaded/not found)
- Overall requirements status
- Action items if requirements are not met

## Installation Notes

### Install php-sodium Extension

**Ubuntu/Debian:**
```bash
sudo apt-get install php-sodium
sudo systemctl restart apache2
# or
sudo systemctl restart nginx php7.4-fpm
```

**CentOS/RHEL:**
```bash
sudo yum install php-sodium
# or
sudo dnf install php-sodium
sudo systemctl restart httpd
```

**Windows (XAMPP/WAMP):**
- Uncomment `extension=sodium` in php.ini
- Restart web server

**Verify Installation:**
```bash
php -m | grep sodium
```

## CLI Testing

Use the included CLI tool to test dry-run functionality:

```bash
cd addons/zeeway/tools
php dry_run_test.php [rule_id]
```

## Troubleshooting

### Common Issues

1. **"php-sodium extension required" error**
   - Install php-sodium extension (see installation instructions below)

2. **System Requirements warning on dashboard**
   - Check System Requirements page for details
   - Follow action items listed

3. **Admin access blocked**
   - Check error log for specific requirements not met
   - Install php-sodium extension

### Error Logging

Check the following locations for warnings and errors:
- WHMCS Activity Log: **Utilities > Logs > Activity Log**
- PHP Error Log: Check your PHP error log file
- Console output: Browser developer console for JS errors

## API Reference

### LicensingService Methods

```php
// Check if sodium extension is available
LicensingService::isSodiumAvailable(): bool

// Check if licensing features are enabled
LicensingService::isLicensingEnabled(): bool

// Validate requirements and get status message
LicensingService::validateLicensingRequirements(): array

// Get comprehensive system report
LicensingService::getSystemRequirementsReport(): array

// Log warning about missing sodium
LicensingService::logSodiumWarning(): void
```

### Example Usage

```php
use ZeeWay\Services\LicensingService;

// Basic check - sodium is always required
if (!LicensingService::isSodiumAvailable()) {
    LicensingService::logSodiumWarning();
    // Handle missing extension - show error or block functionality
}

// Detailed validation
$validation = LicensingService::validateLicensingRequirements();
if (!$validation['valid']) {
    echo $validation['message'];
}

// Full system report
$report = LicensingService::getSystemRequirementsReport();
if (!$report['requirements_met']) {
    // Show requirements page or warnings
}
```
