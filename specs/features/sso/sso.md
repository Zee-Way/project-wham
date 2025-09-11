# Single Sign-On (SSO) Integration

Provide seamless access to LogicBoxes hosting panel for both clients and administrators without requiring separate authentication.

## Purpose

- Enable one-click access from WHMCS to LogicBoxes hosting control panels
- Eliminate password management burden for clients and admins
- Provide secure, time-limited access tokens for panel authentication
- Support both client self-service and admin management scenarios

## Scope

- SSO token generation and validation for LogicBoxes panel access
- Client area integration for seamless panel access
- Admin area integration for management and support
- Token lifecycle management (creation, validation, expiration, revocation)
- Security audit logging for all SSO operations

## User Stories

### Client Stories

**As a hosting client**, I want to access my hosting control panel with one click from WHMCS so that I don't need to remember additional passwords or go through separate login processes.

**As a hosting client**, I want my panel access to be secure and automatically expire after a reasonable time so that my account remains protected even if I forget to log out.

### Admin Stories

**As a support administrator**, I want to generate SSO access for clients so that I can quickly access their hosting panel to provide support without asking for their credentials.

**As a support administrator**, I want to see audit logs of SSO access so that I can track who accessed which panels and when for security and compliance purposes.

**As a system administrator**, I want SSO tokens to automatically expire so that we maintain security without manual intervention.

### Technical Stories

**As a system**, I want to validate SSO tokens with LogicBoxes so that only legitimate access attempts are allowed.

**As a system**, I want to log all SSO operations so that security events can be audited and monitored.

## Data Model: SSO Token Tracking

### `mod_zw_sso_tokens`

- id (PK)
- service_id (FK → tblhosting.id)  
- order_id (varchar) - LogicBoxes order ID
- token_hash (varchar) - Hashed token for validation
- generated_by (enum: client, admin)
- admin_id (int, nullable) - Admin who generated token
- client_id (int) - Client who owns the service
- expires_at (datetime)
- used_at (datetime, nullable)
- revoked_at (datetime, nullable)
- created_at (datetime)

## Behaviors

- Token generation creates secure, time-limited tokens (default 1 hour expiration)
- Tokens can only be used once for security
- Admin-generated tokens are logged with admin ID and reason
- Client-generated tokens are tracked for usage analytics
- Expired tokens are automatically cleaned up by cron jobs
- Revoked tokens cannot be used even if not expired

## Security Requirements

- All tokens must be cryptographically secure and unpredictable
- Token transmission must use HTTPS only
- Tokens stored in database must be hashed, not plaintext
- Access attempts with invalid tokens must be logged as security events
- Rate limiting must prevent token generation abuse

## API Endpoints

### Client API
- `POST /api/v1/sso/generate` - Generate SSO token for own service
- `GET /api/v1/sso/validate/{token}` - Validate token (internal use)

### Admin API  
- `POST /api/v1/admin/sso/generate` - Generate SSO token for any service
- `POST /api/v1/admin/sso/revoke` - Revoke active tokens
- `GET /api/v1/admin/sso/audit` - Get SSO audit logs

## Dependencies

- LogicBoxes API for SSO token validation
- WHMCS authentication system
- Audit logging system
- Secrets management for token signing

## Permissions

- `zeeway.generateSSO` - Generate SSO tokens for clients
- `zeeway.viewSSOAudit` - View SSO access logs
- `zeeway.revokSSO` - Revoke active SSO tokens

## Integration Points

- Client area service details page
- Admin service management pages  
- Ticket system for support SSO generation
- Audit logging system

## Open Questions

## Decisions

- Token validity: 1 hour default, configurable via settings
- Single-use tokens for enhanced security
- Automatic cleanup of expired tokens via daily cron
- Audit retention: 90 days for compliance
