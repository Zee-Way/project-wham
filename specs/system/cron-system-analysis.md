# ZeeWay Cron Automation System - Feature Preservation Documentation

## Overview
The ZeeWay addon includes a sophisticated cron automation system (164 lines) that handles critical background tasks including price synchronization, health monitoring, data maintenance, and secret rotation. This system is designed to work with both WHMCS internal cron jobs and external cron schedulers.

## Cron Job Categories

### 1. Hourly Tasks
**Purpose**: Real-time monitoring and immediate response operations
**Execution Frequency**: Every hour
**Configuration**: Controlled by `enable_health_monitoring` setting

#### WordPress Connection Probing
```php
CronService::probeWordPressConnections();
```
- Tests connectivity to all managed WordPress instances
- Updates connection status in health database
- Triggers alerts for failed connections
- Validates SSL certificates and security headers

#### Health Metrics Collection
```php
CronService::checkHealthMetrics();
```
- Collects performance metrics from WordPress sites
- Monitors response times and availability
- Tracks resource usage and performance trends
- Updates health status dashboards

### 2. Daily Tasks
**Purpose**: Core business operations and data synchronization
**Execution Frequency**: Once per day
**Configuration**: Multiple feature flags control different operations

#### Price Synchronization
```php
if (isZeeWayConfigEnabled('enable_margin_guardrails')) {
    CronService::executePriceSync();
}
```
- Synchronizes pricing data from LogicBoxes API
- Applies margin guardrails and pricing rules
- Updates WHMCS product pricing automatically
- Logs pricing changes for audit compliance

#### Data Maintenance
```php
CronService::cleanupOldData();
```
- Removes expired temporary data and cache entries
- Archives old diagnostic logs and health records
- Maintains database performance through cleanup
- Preserves audit trails per retention policies

#### Secret Rotation Check
```php
CronService::checkSecretRotation();
```
- Identifies secrets approaching expiration
- Queues secrets for automatic rotation
- Sends notifications for manual secret updates
- Maintains security compliance

### 3. Weekly Tasks
**Purpose**: Deep maintenance and comprehensive system audits
**Execution Frequency**: Once per week
**Configuration**: Feature-specific flags for different operations

#### Pricing Rule Audits
```php
CronService::auditPricingRules();
```
- Reviews all pricing rules for accuracy
- Identifies potential pricing discrepancies
- Generates compliance reports for management
- Validates margin guardrail effectiveness

#### Log Cleanup
```php
CronService::cleanupOldLogs();
```
- Archives old activity logs and diagnostic data
- Maintains optimal database performance
- Preserves required audit trails
- Implements configurable retention policies

#### Backup Status Monitoring
```php
if (isZeeWayConfigEnabled('enable_backup_awareness')) {
    $backupService = new BackupService();
    $backupService->probeBackupStatus();
}
```
- Verifies backup completion across all services
- Tests backup integrity and accessibility
- Updates backup status in service dashboards
- Triggers alerts for failed or missing backups

### 4. Secret Rotation Tasks
**Purpose**: Security maintenance and compliance
**Execution Frequency**: On-demand or scheduled
**Trigger**: Manual execution or automated scheduling

#### Automated Secret Rotation
```php
SecretService::rotateExpiredSecrets();
```
- Rotates API keys and authentication tokens
- Updates stored credentials across all systems
- Maintains service continuity during rotation
- Logs all rotation activities for audit

## Integration with New Cron Tracking System

### Database Integration
The existing cron system will be enhanced with the new tracking tables:

#### Cron Job Registration
```php
// Register cron job before execution
CronJobModel::registerJob([
    'job_name' => 'daily_price_sync',
    'job_type' => 'daily', 
    'scheduled_at' => date('Y-m-d H:i:s'),
    'status' => 'running'
]);
```

#### Execution Logging
```php  
// Log cron execution results
CronLogModel::logExecution([
    'job_id' => $jobId,
    'status' => 'success',
    'execution_time' => $executionTime,
    'output' => $outputData,
    'error_message' => null
]);
```

### Enhanced Monitoring
The new tracking system will provide:
- Real-time cron job status monitoring
- Execution time tracking and optimization
- Failure detection and automated alerting
- Historical performance analysis

## Configuration Management

### Feature Flags
The cron system respects configuration flags for conditional execution:

- `enable_health_monitoring` - Controls WordPress health checks
- `enable_margin_guardrails` - Enables price synchronization
- `enable_backup_awareness` - Activates backup monitoring

### Execution Safety
The system includes multiple safety mechanisms:

#### Duplicate Prevention
```php
function getCronLastRun($jobType) {
    // Prevents overlapping executions
    // Maintains job execution history
    // Implements cooldown periods
}
```

#### Error Handling
```php
try {
    // Cron job execution
} catch (Exception $e) {
    $error = "ZeeWay Cron Error: " . $e->getMessage();
    error_log($error);
    logActivity($error);
    return false;
}
```

## Performance Considerations

### Resource Management
- Each cron category designed for specific execution frequency
- Database queries optimized for batch processing
- Memory usage monitored and controlled
- Execution timeouts implemented for safety

### Scalability Features
- Modular task design allows selective execution
- Configuration flags enable/disable resource-intensive operations
- Database cleanup maintains optimal performance
- Logging rotation prevents disk space issues

## Integration Points

### WHMCS Hook System
The cron system integrates with WHMCS hooks:
```php
add_hook('DailyCronJob', 1, function($vars) {
    executeZeeWayCron('daily');
});

add_hook('AfterCronJob', 1, function($vars) {
    // Log cron completion
    CronLogModel::logHookExecution($vars);
});
```

### External Cron Scheduling
Supports direct command-line execution:
```bash
# Hourly cron
0 * * * * cd /path/to/whmcs/modules/addons/zeeway && php cron.php hourly

# Daily cron  
0 2 * * * cd /path/to/whmcs/modules/addons/zeeway && php cron.php daily

# Weekly cron
0 3 * * 0 cd /path/to/whmcs/modules/addons/zeeway && php cron.php weekly
```

## Current Implementation Status

### Existing Features (164 lines)
- ✅ Multi-frequency task scheduling (hourly, daily, weekly)
- ✅ Configuration-driven task execution
- ✅ WordPress health monitoring integration
- ✅ Price synchronization automation
- ✅ Data cleanup and maintenance
- ✅ Secret rotation scheduling
- ✅ Backup status monitoring
- ✅ Comprehensive error handling and logging

### Enhancement Opportunities
- **Database Tracking**: Integration with new `mod_zw_cron_jobs` and `mod_zw_cron_logs` tables
- **Performance Monitoring**: Execution time tracking and optimization alerts
- **Advanced Scheduling**: More granular scheduling options and dependencies
- **Notification System**: Enhanced alerting for failed or delayed jobs

This cron system provides essential automation for ZeeWay operations while maintaining compatibility with WHMCS scheduling systems. The new tracking enhancements will provide better visibility and control over automated processes.
