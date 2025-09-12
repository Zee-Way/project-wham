# LogicBoxes API Integration

Production-hardened integration layer for LogicBoxes services with comprehensive error handling, rate limiting, and monitoring. The integration is white‑label: no LogicBoxes brand is surfaced in any UI or copy; use WHMCS Company Name for branding when needed.

## Purpose

- Provide reliable and secure communication with LogicBoxes API
- Implement production-grade error handling and retry logic
- Monitor API performance and maintain service reliability
- Ensure data consistency between WHMCS and LogicBoxes systems

## Scope

- Complete LogicBoxes API wrapper with all required endpoints across supported services
- Rate limiting and throttling to prevent API abuse
- Connection testing and health monitoring
- Response caching for performance optimization
- Comprehensive error handling and recovery
- Security validation and request sanitization

## User Stories

### Operations Stories

**As an operations manager**, I want reliable LogicBoxes API integration so that customer services are provisioned and managed without failures.

**As an operations manager**, I want API performance monitoring so that I can identify and resolve integration issues before they impact customers.

**As a system administrator**, I want rate limiting on API calls so that we don't exceed LogicBoxes quotas or get blocked.

### Developer Stories

**As a developer**, I want a clean API wrapper so that I can integrate LogicBoxes functionality without dealing with low-level HTTP details.

**As a developer**, I want comprehensive error handling so that I can provide meaningful feedback when API operations fail.

### Support Stories

**As a support agent**, I want API connectivity testing tools so that I can quickly diagnose integration issues when customers report problems.

## API Capabilities

### Connection Management

- Multi-account support with credential management
- Connection testing with latency measurement
- Health monitoring and status reporting
- Automatic failover between accounts (if configured)
- SSL certificate validation and security verification

### Service Operations

- Catalog and plan discovery per service type (WordPress Hosting, Dedicated Servers, Cloud VPS, Domains)
- Price/cost retrieval and caching per plan
- Account/service creation and provisioning
- Service suspension and reactivation
- Service termination and cleanup
- Plan upgrades and downgrades (where supported)
- SSO token generation for panel access (when applicable)

### WordPress Hosting (implemented)

- Plan discovery and pricing retrieval
- Account creation and provisioning
- Service suspension and reactivation
- Service termination and cleanup
- Plan upgrades and downgrades
- SSO token generation for panel access

### Dedicated Servers (roadmap)

- Inventory/plan discovery, provisioning requests, lifecycle actions

### Cloud VPS (roadmap)

- Plan discovery, provisioning, resize/reboot, lifecycle actions

### Domain Registration (roadmap)

- TLD catalog, availability, register/transfer/renew, DNS management hooks

### Account Management

- Reseller account validation
- Customer account creation and management
- Service ownership transfer
- Account status monitoring
- Billing integration and synchronization

## Technical Implementation

### Rate Limiting Strategy

- 10 requests per minute per account (configurable)
- Exponential backoff for rate limit violations
- Request queuing during high traffic periods
- Priority queuing for critical operations
- Rate limit status monitoring and alerting

### Caching Strategy

- Price data cached for 6 hours
- Plan information cached for 24 hours
- Account status cached for 15 minutes
- Cache invalidation on relevant updates
- Cache warming for frequently accessed data

### Error Handling

- Comprehensive HTTP status code handling
- LogicBoxes-specific error code interpretation
- Automatic retry with exponential backoff
- Circuit breaker pattern for persistent failures
- Graceful degradation when API is unavailable

### Security Measures

- API key encryption and secure storage
- Request signing and validation
- SSL/TLS enforcement for all communications
- Request sanitization and validation
- Audit logging for all API operations

## Data Models

### `mod_zw_api_requests`

- id (PK)
- account_id (FK → mod_zw_lb_accounts.id)
- endpoint (varchar)
- method (enum: GET, POST, PUT, DELETE)
- request_data (json, encrypted)
- response_data (json)
- response_code (int)
- latency_ms (int)
- success (tinyint)
- error_message (text, nullable)
- created_at (datetime)

### `mod_zw_api_rate_limits`

- id (PK)
- account_id (FK → mod_zw_lb_accounts.id)
- window_start (datetime)
- requests_count (int)
- requests_limit (int)
- last_request_at (datetime)
- violations_count (int)
- created_at (datetime)

## API Endpoints (Internal)

### Connection Testing

- `POST /api/v1/logicboxes/test-connection/{accountId}` - Test API connectivity
- `GET /api/v1/logicboxes/health/{accountId}` - Get connection health status
- `GET /api/v1/logicboxes/performance` - API performance metrics

### Catalog & Plans

- `GET /api/v1/logicboxes/catalog` - List services available to the reseller account (types and capabilities)
- `GET /api/v1/logicboxes/plans/{serviceType}` - Get available plans for a service (with read-only attributes)
- `GET /api/v1/logicboxes/pricing/{serviceType}/{planCode}` - Get plan pricing/costs

### Service Management

- `POST /api/v1/logicboxes/provision/{serviceType}` - Provision new service
- `POST /api/v1/logicboxes/suspend/{orderId}` - Suspend service
- `POST /api/v1/logicboxes/unsuspend/{orderId}` - Reactivate service
- `POST /api/v1/logicboxes/terminate/{orderId}` - Terminate service

### Information Retrieval

- `GET /api/v1/logicboxes/service/{orderId}` - Get service details
- `GET /api/v1/logicboxes/services/{clientId}` - List services for a client (for health dashboard)

### Domain Registrar Integration (v1.5)

- Prefer WHMCS Registrar Module semantics for domain registration/transfer/renewal while still surfacing controls in the parent addon UI.
- Domain management actions (DNS records, privacy, lock, nameservers, EPP retrieval) should use native WHMCS flows where possible; add white‑label UI surfaces that link into native flows.

## Behaviors

### Automatic Retry Logic

- Transient errors: 3 retries with exponential backoff
- Rate limit violations: Wait and retry based on rate limit headers
- Connection timeouts: Immediate retry up to 2 attempts
- Server errors (5xx): Exponential backoff up to 5 minutes

### Circuit Breaker Implementation

- Open circuit after 5 consecutive failures
- Half-open state after 30 seconds
- Close circuit after 3 successful requests
- Fallback to cached data when circuit is open

### Performance Monitoring

- Track response times for all API calls
- Monitor success/failure rates by endpoint
- Alert on performance degradation
- Generate performance reports for optimization

## Error Recovery Procedures

### API Unavailability

- Serve cached data when available
- Queue non-critical operations for later retry
- Display appropriate user messages for service degradation
- Log incidents for post-mortem analysis

### Authentication Failures

- Validate API credentials automatically
- Attempt credential refresh if supported
- Alert administrators of authentication issues
- Provide clear error messages to users

### Data Consistency Issues

- Implement eventual consistency patterns
- Retry failed synchronization operations
- Manual reconciliation tools for administrators
- Audit trails for all data modifications

## Performance Requirements

- API calls must complete within 30 seconds
- 95% of requests should complete within 5 seconds
- Cache hit ratio should exceed 80% for frequently accessed data
- Rate limiting should prevent API quota violations

## Security Requirements

- All API keys stored encrypted using ZeeWay secrets system
- HTTPS enforcement for all API communications
- Request signing for sensitive operations
- IP whitelisting support where available
- Comprehensive audit logging for compliance

## Monitoring & Alerting

### Health Monitoring

- Continuous API availability monitoring
- Response time tracking and alerting
- Error rate monitoring with thresholds
- Success rate tracking and reporting

### Alert Conditions

- API unavailable for more than 5 minutes
- Error rate exceeding 10% over 15 minutes
- Response times consistently above 10 seconds
- Rate limit violations or quota approaching limits

## Dependencies

- ZeeWay secrets management for API key storage
- WHMCS database for service information
- Caching system for performance optimization
- Logging system for audit and debugging
- Notification system for alerts and monitoring

## Permissions

- `zeeway.manageAPI` - Configure API settings and accounts
- `zeeway.testAPI` - Test API connectivity
- `zeeway.viewAPILogs` - Access API request logs and monitoring

## Integration Points

- Account management system for credential storage
- Health monitoring system for API status
- Audit logging system for compliance
- Admin dashboard for monitoring and management
- Notification system for alerts and reports

## Open Questions

## Decisions

- Rate limiting set to 10 requests per minute (LogicBoxes standard)
- Response caching used extensively to minimize API calls
- Circuit breaker prevents cascading failures
- All API requests logged for debugging and audit
- Exponential backoff prevents API abuse during failures
- Security-first approach with encryption and audit logging
- White‑label enforcement: no LogicBoxes brand leaks via logs surfaced to UI or messages
