# Zee-Way IP-Based License Validation System

## Overview
The Zee-Way licensing system validates licenses by checking with Zee-Way's licensing server at `https://www.zee-way.com/licensecheck.php` using the server's egress IP address. This is **not** a license key storage system, but rather a validation system that checks if the current server IP has valid licenses.

## How It Works

### 1. License Validation Endpoint
- **URL**: `https://www.zee-way.com/licensecheck.php`
- **Method**: POST
- **Data**: Server's egress IP address
- **Response**: JSON array containing valid license codes for that IP

### 2. License Codes
The system checks for these specific license codes:
- `ZW-WHAM` - Parent module license (required for all functionality)
- `ZW-WORDPRESS` - WordPress hosting services
- `ZW-DEDICATED` - Dedicated server services  
- `ZW-VPS` - Cloud VPS services
- `ZW-SHARED` - Shared hosting services
- `ZW-DOMAIN` - Domain registration services

### 3. Validation Flow
1. System detects server's public egress IP address
2. Makes HTTP POST request to Zee-Way licensing server with IP
3. Server responds with JSON array of valid licenses for that IP
4. System checks if required license codes are present in response
5. Updates local license status based on validation result

### 4. Grace Period
- **Duration**: 72 hours from last successful validation
- **Purpose**: Allows continued operation during temporary network issues
- **Behavior**: After 5 failed validation attempts, license becomes invalid

## Database Schema

### mod_zw_licenses Table
```sql
CREATE TABLE `mod_zw_licenses` (
    `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
    `service_type` varchar(50) NOT NULL COMMENT 'wp, dedicated, vps, domain, shared',
    `license_code` varchar(50) NOT NULL COMMENT 'Expected license code (e.g., ZW-WHAM, ZW-WORDPRESS)',
    `bound_ip` varchar(45) NOT NULL COMMENT 'WHMCS egress IP address',
    `status` enum('valid','grace','expired','invalid') NOT NULL DEFAULT 'invalid',
    `last_validated_at` timestamp NULL DEFAULT NULL,
    `next_check_at` timestamp NULL DEFAULT NULL,
    `grace_expires_at` timestamp NULL DEFAULT NULL COMMENT '72 hours from last valid check',
    `validation_failures` int(10) unsigned NOT NULL DEFAULT 0,
    `last_validation_response` text NULL COMMENT 'Last validation response for debugging',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_service_type` (`service_type`)
);
```

## Implementation Components

### 1. License Model (`lib/Models/License.php`)
- **Purpose**: Manages license validation records
- **Key Methods**:
  - `validateWithZeeWay()` - Validates license with Zee-Way server
  - `isValid()` - Checks if license is currently valid (including grace period)
  - `needsValidation()` - Determines if license needs re-validation
  - `isWhamLicenseValid()` - Static check for parent WHAM license
  - `isServiceLicensed($type)` - Static check for specific service licensing

### 2. LicensingService (`lib/Services/LicensingService.php`)
- **Purpose**: High-level licensing operations and enforcement
- **Key Methods**:
  - `enforceLicense($serviceType)` - Enforce licensing at operation start
  - `validatePendingLicenses()` - Batch validate licenses needing checks
  - `testLicensingConnection()` - Test connectivity to Zee-Way server
  - `generateLicensingReport()` - Generate licensing status for support

### 3. Validation Logic
```php
// Example licensing enforcement
$licensingService = new LicensingService();

// Check if WordPress hosting is licensed
if (!$licensingService->isServiceLicensed('wp')) {
    throw new Exception('WordPress hosting requires ZW-WORDPRESS license');
}

// Enforce license with automatic validation
$licensingService->enforceLicense('wp'); // Throws exception if not licensed
```

## Admin Interface Integration

### License Status Dashboard
- Shows current status of all service licenses
- Displays server IP address and last validation times
- Provides manual "Check Now" button for immediate validation
- Shows grace period countdown for failing licenses

### Configuration Requirements
- No license keys to enter - system automatically detects based on IP
- Admin can test connection to Zee-Way licensing server
- System alerts when licenses are invalid or in grace period
- Licensing status affects feature availability

## Cron Integration

### Automatic Validation
- Valid licenses: Check every 24 hours
- Grace/Invalid licenses: Check every 1 hour
- Background validation prevents user-facing delays
- Failed validations trigger admin notifications

### Cron Implementation
```php
// In cron.php - validate pending licenses
$licensingService = new LicensingService();
$results = $licensingService->validatePendingLicenses();

foreach ($results as $result) {
    if (!$result['result']['success']) {
        // Log license validation failure
        logActivity("License validation failed for {$result['service_type']}: {$result['result']['message']}");
    }
}
```

## Error Handling

### Connection Failures
- Graceful degradation during network issues
- Grace period prevents immediate service disruption
- Detailed logging for troubleshooting

### Invalid Licenses
- Clear error messages indicating required license
- Contact information for license acquisition
- Feature-specific enforcement (not global shutdown)

## Development/Testing Support

### License Bypass
- Create `.zeeway_license_bypass` file in addon root
- File must contain current date (YYYY-MM-DD) for daily renewal
- Only works in development environments
- Allows testing without valid licenses

## Security Considerations

### IP Binding
- Licenses are bound to server's egress IP address
- Prevents license sharing between servers
- Automatic IP detection and updates

### Validation Frequency
- Regular validation prevents license abuse
- Grace period balances security with reliability
- Failed validation attempts are tracked and limited

## Example API Response

### Request to https://www.zee-way.com/licensecheck.php
```
POST data: ip=123.456.789.0&check_license=ZW-WHAM
```

### Response
```json
{
    "licenses": ["ZW-WHAM", "ZW-WORDPRESS", "ZW-DEDICATED"],
    "ip": "123.456.789.0",
    "status": "valid"
}
```

This implementation provides robust IP-based license validation while maintaining operational reliability through grace periods and automatic validation scheduling.
