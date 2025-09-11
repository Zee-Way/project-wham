# Automated Task Scheduling (Cron System)

Comprehensive automation system for price synchronization, health monitoring, data maintenance, and WordPress service management.

## Purpose

- Automate routine maintenance tasks without manual intervention
- Ensure data consistency between WHMCS, ZeeWay, and LogicBoxes
- Provide reliable health monitoring and alerting
- Maintain system performance through automated cleanup
- Enable proactive service management and issue detection

## Scope

- Price synchronization from LogicBoxes API
- WordPress service health monitoring
- Backup status checking and alerts
- Data cleanup and retention management
- Health check execution and SLA monitoring
- Automated reporting and notifications

## User Stories

### Business Owner Stories

**As a business owner**, I want pricing to be automatically synchronized with LogicBoxes so that our customers always see current prices without manual updates.

**As a business owner**, I want to be alerted when services are experiencing issues so that we can address problems before customers are impacted.

**As a business owner**, I want automated cleanup of old data so that our system remains performant without manual database maintenance.

### Operations Stories

**As an operations manager**, I want scheduled health checks for all WordPress services so that I can proactively identify and resolve issues.

**As an operations manager**, I want automated backup verification so that I know our customers' data is properly protected.

**As an operations manager**, I want SLA compliance monitoring so that I can ensure we're meeting our service commitments.

### Customer Impact Stories

**As a hosting customer**, I want my service health to be monitored automatically so that issues are detected and resolved before I notice them.

**As a hosting customer**, I want my backup status to be verified regularly so that I can trust my data is protected.

## Cron Job Specifications

### Price Synchronization (`price_sync`)
**Schedule**: Every 6 hours
**Purpose**: Fetch current pricing from LogicBoxes and cache for performance

**Process**:
1. Fetch pricing data for all accounts and plans
2. Cache pricing data with timestamps
3. Identify significant price changes
4. Generate price change reports
5. Optionally apply automated price updates (if configured)

**Error Handling**:
- Retry failed API calls with exponential backoff
- Log pricing sync failures for investigation
- Maintain last-known-good pricing data
- Alert administrators of persistent failures

### WordPress Health Monitoring (`wp_health_check`)
**Schedule**: Every 15 minutes
**Purpose**: Monitor WordPress service health and performance

**Process**:
1. Check all active WordPress connections
2. Collect metrics (core version, updates, security status)
3. Verify backup status with providers
4. Run diagnostic checks for each service
5. Generate health alerts for issues

**Metrics Collected**:
- WordPress core and plugin versions
- Available updates and security patches
- PHP version and configuration
- SSL certificate status and expiry
- Site availability and response time
- Search engine visibility settings

### Data Cleanup (`data_cleanup`)
**Schedule**: Daily at 2 AM
**Purpose**: Maintain system performance and comply with retention policies

**Cleanup Tasks**:
- Remove expired SSO tokens
- Archive old diagnostic runs (30+ days)
- Clean up old price cache entries (7+ days)
- Remove old WordPress metrics (30+ days)
- Archive old audit logs per retention policy
- Optimize database indexes

### Health Check Execution (`system_health`)
**Schedule**: Every 5 minutes
**Purpose**: Monitor ZeeWay system health and LogicBoxes connectivity

**Process**:
1. Test LogicBoxes API connectivity for all accounts
2. Verify database connectivity and performance
3. Check service response times
4. Monitor system resource usage
5. Validate secret rotation requirements

### Backup Verification (`backup_verification`)
**Schedule**: Daily at 6 AM  
**Purpose**: Verify backup status and alert on issues

**Process**:
1. Check backup status for all services
2. Verify backup recency and completeness
3. Test backup provider connectivity
4. Generate backup health reports
5. Alert on backup failures or gaps

## Data Models

### `mod_zw_cron_jobs`
- id (PK)
- job_name (varchar)
- last_run_at (datetime)
- next_run_at (datetime)  
- status (enum: running, completed, failed)
- run_duration_ms (int)
- error_message (text, nullable)
- created_at (datetime)

### `mod_zw_cron_logs`
- id (PK)
- job_name (varchar)
- started_at (datetime)
- completed_at (datetime, nullable)
- status (enum: success, error, timeout)
- records_processed (int)
- error_details (json, nullable)
- performance_metrics (json, nullable)

## Error Handling & Recovery

### Retry Logic
- Exponential backoff for transient failures
- Maximum retry attempts per job type
- Circuit breaker pattern for external API calls
- Graceful degradation when services are unavailable

### Monitoring & Alerting
- Job execution time monitoring
- Failure rate tracking
- SLA compliance measurement
- Administrative alerts for persistent issues

### Recovery Procedures
- Automatic job restart for transient failures
- Manual intervention triggers for persistent issues
- Rollback procedures for data consistency issues
- Emergency stop capabilities for runaway jobs

## Performance Requirements

- Price sync must complete within 30 minutes
- Health checks must complete within 5 minutes
- Data cleanup must not impact system performance
- All jobs must include progress monitoring

## Security Requirements

- All external API calls must use authenticated requests
- Sensitive data must be encrypted in transit and at rest
- Cron execution must be logged for audit purposes
- Failed authentication attempts must be alerting

## Configuration

### Configurable Settings
- Job schedules and frequencies
- Retry attempt limits and backoff strategies
- Data retention periods
- Alert thresholds and notification methods
- Performance timeout limits

### Administrative Controls
- Enable/disable individual job types
- Manual job execution triggers
- Job execution monitoring dashboard
- Performance metrics and reporting

## Dependencies

- LogicBoxes API for pricing and service data
- WordPress API connections for health monitoring
- Backup provider APIs for verification
- WHMCS database for service information
- Email/notification system for alerts

## Permissions

- `zeeway.manageCrons` - Configure cron job settings
- `zeeway.viewCronLogs` - Access cron execution logs
- `zeeway.executeCrons` - Manually trigger cron jobs

## Integration Points

- Admin dashboard for job status monitoring
- Health monitoring system for alerts
- Audit logging system for compliance
- Notification system for alerts and reports

## Open Questions

## Decisions

- Cron jobs run via WHMCS DailyCronJob and custom scheduling
- Failed jobs retry with exponential backoff (max 3 attempts)
- All job execution logged for audit and debugging
- Critical job failures trigger immediate admin alerts
- Data retention follows configurable policies (default 30-90 days)
