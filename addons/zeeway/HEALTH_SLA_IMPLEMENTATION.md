# Health Monitoring & SLA Management Implementation

## Overview

This implementation enhances the existing ZeeWay health monitoring system with comprehensive SLA (Service Level Agreement) management capabilities. The system provides configurable thresholds, violation tracking, performance metrics collection, and real-time monitoring with automated alerting.

## Components Implemented

### 1. Core Models

#### SlaThreshold (`lib/Models/SlaThreshold.php`)
- **Purpose**: Define configurable SLA thresholds for different health check types
- **Features**:
  - Per-account or global threshold configuration
  - OK, Warning, and Critical latency thresholds
  - Uptime percentage requirements
  - Support for multiple metric units (milliseconds, percentage, count)
  - Default thresholds for lb_api, panel_sso, wordpress check types

#### SlaViolation (`lib/Models/SlaViolation.php`)  
- **Purpose**: Track and manage SLA threshold violations
- **Features**:
  - Active violation lifecycle management
  - Severity levels (Warning, Critical)
  - Acknowledgment workflow with user tracking
  - Automatic resolution tracking
  - Detailed violation metadata storage

#### SlaMetric (`lib/Models/SlaMetric.php`)
- **Purpose**: Store aggregated performance metrics for reporting and analysis
- **Features**:
  - Uptime percentage calculations
  - Average, P95, P99 latency tracking
  - Error rate monitoring
  - Configurable time periods (hourly, daily, weekly, monthly)
  - Automated metric generation from health check data

### 2. Enhanced Services

#### HealthService (Enhanced)
- **New SLA-Aware Methods**:
  - `determineSlaAwareHealthStatus()` - Uses configurable thresholds instead of hardcoded values
  - `checkSlaViolation()` - Automatically detects and records violations
  - `generateSlaMetrics()` - Creates aggregated metrics for reporting
  - `getSlaOverview()` - Provides dashboard-ready SLA status data
  - `sendSlaViolationAlert()` - Automated violation notifications

### 3. Database Schema

#### SLA Thresholds Table (`mod_zw_sla_thresholds`)
```sql
- id (primary key)
- account_id (nullable, for account-specific thresholds)
- check_type (lb_api, panel_sso, wordpress)
- name, description
- ok_threshold, warning_threshold, critical_threshold (milliseconds)
- uptime_threshold (percentage)
- metric_unit, enabled
- created_at, updated_at
```

#### SLA Violations Table (`mod_zw_sla_violations`)
```sql
- id (primary key)
- threshold_id, check_id, account_id
- metric_value, severity, status
- acknowledged, acknowledged_by, acknowledged_at
- started_at, resolved_at
- details (JSON metadata)
- created_at, updated_at
```

#### SLA Metrics Table (`mod_zw_sla_metrics`)
```sql
- id (primary key)
- account_id, check_type, metric_name
- metric_value, sample_count
- period_start, period_end, period_type
- metadata (JSON)
- created_at, updated_at
```

### 4. API Controllers

#### SlaController (`lib/Controllers/Api/SlaController.php`)
- **Endpoints**:
  - `GET /api/sla/overview` - Comprehensive SLA dashboard data
  - `GET/POST /api/sla/thresholds` - Threshold management
  - `GET /api/sla/violations` - Violation listing and filtering
  - `POST /api/sla/violations/{id}/acknowledge` - Violation acknowledgment
  - `POST /api/sla/violations/{id}/resolve` - Violation resolution
  - `GET /api/sla/metrics` - Chart data for dashboards
  - `GET /api/sla/statistics` - Reporting statistics
  - `POST /api/sla/generate-metrics` - Manual metric generation

### 5. Automated Monitoring

#### SlaMonitoringCron (`lib/Cron/SlaMonitoringCron.php`)
- **Hourly Tasks**:
  - Generate aggregated metrics for previous hour
  - Check for ongoing SLA violations
  - Clean up old data based on retention policies
- **Daily Tasks**:
  - Generate daily SLA reports
  - Calculate daily uptime/latency metrics
  - Archive resolved violations

## Integration Points

### Enhanced Health Checking Flow

1. **Health Check Execution** → Uses `determineSlaAwareHealthStatus()` instead of hardcoded thresholds
2. **Violation Detection** → Automatically creates `SlaViolation` records for threshold breaches
3. **Alert Generation** → Sends SLA-specific alerts with detailed violation context
4. **Metric Collection** → Aggregates performance data for dashboard display

### Database Migration Files

All database schema changes are provided in migration files:
- `database/migrations/CreateSlaThresholdsTable.php`
- `database/migrations/CreateSlaViolationsTable.php` 
- `database/migrations/CreateSlaMetricsTable.php`

### AbstractModel Enhancements

Added missing relationship methods to support the new models:
- `belongsTo()`, `hasMany()`, `hasOne()` for model relationships
- `whereNull()`, `whereNotNull()`, `whereIn()` for advanced querying
- `avg()`, `first()`, `update()` for data manipulation

## Default SLA Thresholds

The system ships with sensible defaults for each check type:

### LogicBoxes API (`lb_api`)
- OK: < 800ms
- Warning: 800-2000ms  
- Critical: > 2000ms
- Uptime: 99.9%

### Panel SSO (`panel_sso`)
- OK: < 1000ms
- Warning: 1000-3000ms
- Critical: > 3000ms
- Uptime: 99.5%

### WordPress (`wordpress`)
- OK: < 2000ms
- Warning: 2000-5000ms
- Critical: > 5000ms
- Uptime: 99.0%

## Key Features

1. **Configurable Thresholds** - No more hardcoded limits, per-account customization
2. **Automated Violation Tracking** - Seamless integration with existing health checks  
3. **Rich Metrics Collection** - Uptime, latency percentiles, error rates
4. **Violation Lifecycle** - From detection → acknowledgment → resolution
5. **Real-time Alerting** - Enhanced alerts with SLA context
6. **Dashboard Integration** - API endpoints for admin/client dashboards
7. **Data Retention** - Automated cleanup with configurable retention periods
8. **Backward Compatibility** - Falls back to legacy thresholds when SLA not configured

## Usage Examples

### Setting Custom SLA Thresholds
```php
SlaThreshold::create([
    'account_id' => 123,
    'check_type' => 'lb_api',
    'name' => 'Premium Customer SLA',
    'ok_threshold' => 500,      // 500ms
    'warning_threshold' => 1000, // 1s
    'critical_threshold' => 2000, // 2s
    'uptime_threshold' => 99.95  // 99.95%
]);
```

### Retrieving SLA Overview
```php
$healthService = new HealthService();
$overview = $healthService->getSlaOverview($accountId);
// Returns uptime %, avg latency, active violations per check type
```

### Managing Violations
```php
$violations = SlaViolation::getActiveViolations($accountId);
foreach ($violations as $violation) {
    $violation->acknowledge($userId);
}
```

This implementation provides a robust, scalable SLA management system that enhances the existing health monitoring with enterprise-grade tracking and reporting capabilities.
