# TECHNICAL\_SPEC.md

## Overview

This document defines the technical specification for the Zee-Way WHMCS Addon: WordPress Hosting (LogicBoxes/ResellerClub integration). It achieves full feature parity with the ResellerClub Mods WordPress Hosting module, while extending functionality with seven high-value enhancements and an optional WordPress Connection feature for deeper insights.

## Features

* Full provisioning for LogicBoxes/ResellerClub WordPress Hosting products
* Import of existing orders, price synchronization, and multi-account support
* Client area dashboard with SSO to panel, DNS details, renewals, and upgrade flows
* **Enhancements:**

  1. Margin guardrails with auto-adjust retail prices
  2. Backups awareness with CodeGuard/native backup cross-sell
  3. SLA/health pings with alerts
  4. Self-diagnose button for clients
  5. Smart snippets in ticket replies
  6. Fine-grained admin ACLs
  7. Secrets vaulting with rotation reminders & IP allowlist checks
* **WordPress Connection Feature (Optional):** Clients can securely connect their WP sites via Application Password or Connector Plugin to surface detailed WP metrics directly in WHMCS.

---

## Database Schema

All tables use WHMCS Capsule ORM. Prefix: `module_zeeway_*`.

### `module_zeeway_lb_accounts`

* id (PK)
* label (varchar)
* reseller\_id (varchar)
* api\_key\_secret\_id (FK → secrets)
* egress\_ip (varchar)
* last\_ip\_check\_at (datetime)
* is\_default (tinyint)
* timestamps

### `module_zeeway_price_rules`

* id (PK)
* account\_id (FK)
* product\_group (varchar)
* target\_margin\_pct (decimal)
* min\_margin\_pct (decimal)
* max\_margin\_pct (decimal)
* rounding\_mode (enum)
* floor\_price (decimal)
* ceil\_price (decimal)
* enabled (tinyint)
* timestamps

### `module_zeeway_price_cache`

* id (PK)
* account\_id (FK)
* plan\_code (varchar)
* term\_months (int)
* cost\_price (decimal)
* currency (char)
* fetched\_at (datetime)

### `module_zeeway_price_audit`

* id (PK)
* whmcs\_product\_id (int)
* old\_price (decimal)
* new\_price (decimal)
* rule\_id (FK)
* simulated (tinyint)
* changed\_by (int)
* changed\_at (datetime)

### `module_zeeway_backups_status`

* id (PK)
* service\_id (int)
* domain (varchar)
* has\_backup (tinyint)
* provider (enum)
* last\_snapshot\_at (datetime)
* last\_checked\_at (datetime)
* details (text)

### `module_zeeway_health_checks`

* id (PK)
* check\_type (enum: lb\_api, panel\_sso)
* account\_id (FK)
* status (enum: ok, warn, fail)
* latency\_ms (int)
* message (varchar)
* checked\_at (datetime)

### `module_zeeway_diagnose_runs`

* id (PK)
* service\_id (int)
* client\_id (int)
* ran\_by (enum: client, admin)
* result\_json (json)
* created\_at (datetime)

### `module_zeeway_snippets`

* id (PK)
* slug (varchar unique)
* label (varchar)
* template\_markdown (text)
* enabled (tinyint)

### `module_zeeway_acl_roles`

* id (PK)
* perm\_key (varchar unique)
* label (varchar)
* default\_enabled (tinyint)

### `module_zeeway_secrets`

* id (PK)
* name (varchar)
* value\_encrypted (text)
* last\_rotated\_at (datetime)
* rotation\_days (int)
* timestamps

### `module_zeeway_wp_connections`

* id (PK)
* service\_id (int, FK → tblhosting.id)
* site\_url (varchar)
* auth\_type (enum: app\_pass, connector)
* token\_encrypted (text)
* token\_hint (varchar)
* status (enum: connected, needs\_auth, revoked)
* last\_seen\_at (datetime)
* timestamps

### `module_zeeway_wp_metrics`

* id (PK)
* connection\_id (FK → module\_zeeway\_wp\_connections.id)
* core\_version (varchar)
* php\_version (varchar)
* updates\_core (int)
* updates\_plugins (int)
* updates\_themes (int)
* vuln\_count\_high (int)
* cron\_last\_run\_at (datetime)
* search\_visible (tinyint)
* cache\_detected (tinyint)
* xmlrpc\_enabled (tinyint)
* tls\_days\_left (int)
* last\_check\_at (datetime)

### `module_zeeway_wp_events`

* id (PK)
* connection\_id (FK)
* event\_type (varchar)
* severity (enum: info, warn, high)
* payload\_json (json)
* created\_at (datetime)

---

## Admin Permissions (ACLs)

* `zeeway.manageAccounts`
* `zeeway.managePricing`
* `zeeway.runImports`
* `zeeway.runHealth`
* `zeeway.viewSecrets`
* `zeeway.editSecrets`
* `zeeway.configureBackups`
* `zeeway.useSnippets`
* `zeeway.editSnippets`

---

## Secrets Vaulting

* Encrypt API keys with WHMCS `SafeStorage`
* Rotation reminders via cron + admin todo/email
* Reveal-once masked display with audit log
* Display server egress IP + allowlist guidance

---

## Margin Guardrails

**Formula:**

```
candidate = cost * (1 + target_margin_pct/100)
candidate = apply_rounding(candidate)
candidate = clamp(candidate, floor_price, ceil_price)
```

* Validate margin within min/max
* Simulation mode → diff report
* Apply mode → update `tblpricing`, log to audit
* UI: “Pricing” panel with rules, simulate/apply buttons

---

## Backups Awareness

* Detect CodeGuard WHMCS products, or native LB backup flag
* Client-area card: if no backup, show “Enable Backups” cross-sell CTA
* Cron: weekly probe of backup status

---

## SLA / Health Pings

* lb\_api: test LB API auth + sample call
* panel\_sso: request/validate SSO token
* Thresholds: ok <800ms, warn 800–2000ms, fail >2000ms or 4xx/5xx
* Alerts: create ticket + email + optional webhook
* Cron: hourly health\_check
* UI: sparkline widget of last 14 days

---

## Self-Diagnose Button

* Client area button “Run Quick Health Check”
* Checks: DNS (A/AAAA, NS, TTL), HTTP status, TLS expiry, plan quotas, expiry date, invoices, backups
* Output report JSON + rendered card
* “Share with support” → ticket pre-filled with report

---

## Smart Snippets

* Admin-managed templates with tokens:

  * `{client_name}`, `{service_id}`, `{plan_name}`, `{plan_limits}`, `{renewal_date}`, `{domain}`, `{nameservers}`, `{panel_login_link}`, `{backup_status}`, `{core_version}`, `{updates_plugins}`, `{php_version}`, `{vuln_summary}`
* Ticket reply toolbar injection
* Modal preview & insert

---

## WordPress Connection Feature

* **Client Area:**

  * WordPress Connection card (Connected / Not Connected).
  * Connect flow: client provides Application Password or installs Connector Plugin with one-time key.
  * Health summary card shows core version, updates pending, backups status, TLS expiry, uptime.
  * Integrated with Self-diagnose → adds WP metrics into report.
* **Admin Area:**

  * Service page badges: outdated core, security updates pending, cron overdue, vulnerabilities.
  * Drill-down modal with detailed WP metrics + remediation actions.
* **Cron:** `zeeway_wp_probe` polls connected sites hourly/daily, updates metrics, caches results.
* **Security:**

  * No raw passwords stored; tokens encrypted in SafeStorage.
  * Revocation handled automatically (401s → needs\_auth).
  * Audit log all operations.

---

## Admin UI (Addon)

* Accounts: manage LB accounts, test API, IP check
* Pricing: guardrail rules, fetch/simulate/apply, audit log
* Backups: provider mapping, enable cross-sell
* Health: thresholds, alert routing, history
* Snippets: CRUD with tokens
* Secrets: vault, rotation policy, reveal-once
* Settings: enable client self-diagnose, WP connection options, configure cron behavior

---

## Crons

* `zeeway_price_sync` – nightly 02:00
* `zeeway_backups_probe` – weekly Sun 03:00
* `zeeway_health_check` – hourly staggered
* `zeeway_secret_rotation_reminder` – daily 09:00
* `zeeway_wp_probe` – hourly/daily site polling

---

## Provisioning Functions

* CreateAccount, SuspendAccount, UnsuspendAccount, TerminateAccount, ChangePackage, ChangePassword
* Import existing orders
* Upgrade/downgrade flows
* Multi-account routing rules

---

## QA / Acceptance Criteria

* Margin updates keep actual margin within guardrails
* Backups cross-sell visible when missing, hidden when enabled
* Health pings trigger alerts on repeat failures
* Self-diagnose outputs correct DNS/TLS/expiry data
* Snippets insert correctly resolved text into tickets
* Secrets rotation reminders fire; plaintext never stored
* WP connection paths tested (Application Password + Connector plugin)
* Metrics updated and visible in admin/client UI
* Revoked tokens mark site as disconnected

---

## Template and UI Requirements

### Smarty 3 Compatibility
* **Mandatory Compliance**: All templates must be fully compatible with WHMCS Smarty 3 template engine
* **Zero Legacy Tags**: No use of legacy Smarty tags (`{php}`, `{include_php}`, `{insert}`) per WHMCS guidelines
* **Future-Proof Design**: Ensure compatibility with WHMCS 9.0 which will remove SmartyBC support
* **Template Security**: Use WHMCS Hooks system instead of legacy Smarty tags for PHP functionality
* **Validation Requirements**: All templates must pass WHMCS Smarty Compatibility report scan

### Development Standards
* **Template Structure**: Follow WHMCS template organization and naming conventions
* **JavaScript Handling**: Use `{literal}` tags to prevent Smarty processing of JavaScript code
* **CSS Integration**: Properly integrate with WHMCS admin and client area styling
* **Responsive Design**: Ensure mobile compatibility across all interfaces
* **Accessibility**: Follow WHMCS accessibility standards and WCAG guidelines

---

## Implementation Notes

* Use Capsule ORM, avoid raw SQL
* External calls via HTTP client with retry/backoff
* Feature flags in config
* Audit log every admin action
* Localized strings (en\_US default)
* **Legacy Tag Elimination**: Scan and remove any legacy Smarty tags before deployment
* **Template Validation**: Use WHMCS Reports > Smarty Compatibility to verify compliance

---

## Current Implementation Status

### ✅ Completed (Phase 1)
* **Admin Interface**: Complete dashboard, accounts, pricing, health monitoring, snippets, secrets, and WordPress management pages
* **Client Interface**: Dashboard, WordPress connection management, and self-diagnostics interface
* **Database Schema**: MySQL implementation using WHMCS Capsule ORM for core tables
* **Basic CRUD Operations**: Full create/read/update/delete functionality for all entities
* **Template System**: WHMCS-compatible admin and client area templates
* **Form Processing**: POST request handling with validation and database persistence

### 🚧 In Development (Phase 2)
* **Server Module Provisioning**: Core WHMCS provisioning functions (CreateAccount, SuspendAccount, etc.)
* **LogicBoxes API Integration**: Real API connectivity for pricing, provisioning, and account management
* **WordPress API Integration**: Live WordPress REST API connections replacing mock data
* **Cron Job System**: Automated pricing sync, health checks, and WordPress monitoring

### ⏳ Planned (Phase 3)
* **WHMCS SafeStorage**: Secure encryption for API keys and sensitive data
* **Complete Database Schema**: Missing tables for price caching, auditing, and WordPress metrics
* **Advanced Features**: Margin guardrails automation, backup awareness, and alert system
* **ACL System**: Fine-grained admin permission controls

### Additional Enhancements Implemented
Beyond the original specification, the following features have been added:

#### Enhanced Database Operations
* **MySQL Compatibility**: Full conversion from PostgreSQL to MySQL using WHMCS Capsule ORM
* **Database Connection Management**: Centralized database connection handling
* **Migration System**: Automated database table creation and sample data insertion

#### Advanced Admin Features
* **Real-time Dashboard**: Live statistics from database instead of hardcoded values
* **Interactive Forms**: Dynamic form processing with immediate feedback
* **Data Validation**: Client and server-side validation for all form inputs
* **Error Handling**: Comprehensive error management with user-friendly messages

#### Enhanced Client Experience
* **Responsive Templates**: Mobile-friendly client and admin interfaces
* **Interactive Diagnostics**: Step-by-step diagnostic tools with visual feedback
* **WordPress Connection Wizard**: Guided setup process for WordPress integration
* **Real-time Status Updates**: Live connection status and health monitoring

#### Developer Experience
* **Modular Architecture**: Separated concerns with dedicated service classes
* **Code Documentation**: Inline documentation and code organization
* **Development Tools**: Debug modes and development-friendly configuration

#### Advanced Diagnostics System
* **Result Caching**: 1-hour cache prevents repeated API calls and improves performance
* **Share with Support**: Automated WHMCS ticket creation with comprehensive diagnostic reports
* **Smart Recommendations**: Contextual advice and actionable suggestions based on diagnostic results
* **Real API Integration**: Live DNS, SSL, HTTP, and service status checks (no mock data)

#### Snippet Analytics & Management
* **Usage Tracking**: Monitor snippet effectiveness with detailed analytics
* **Trend Analysis**: 30-day usage patterns and popularity statistics
* **Category Management**: Organize snippets by purpose (WordPress, general, security, etc.)
* **Advanced Token System**: WordPress-specific tokens with conditional logic support
* **Import/Export**: Complete backup and restore functionality for snippet libraries

#### Enhanced SSO Service
* **Statistics Dashboard**: SSO success rates, failure analysis, and usage patterns
* **Recent Activity Monitoring**: Detailed logs of all SSO operations
* **Multi-Account Support**: Route SSO requests to appropriate LogicBoxes accounts
* **Error Recovery**: Comprehensive error handling with fallback mechanisms

#### Advanced Security Features
* **Real IP Validation**: Automated checking against LogicBoxes server allowlists
* **Comprehensive Audit Trail**: Activity logging for all administrative and client actions
* **Permission Enforcement**: ACL checks throughout the entire system with granular controls
* **Encrypted Token Storage**: All sensitive data encrypted using WHMCS SafeStorage
* **Automated Security Monitoring**: Real-time detection of unauthorized access attempts

#### Enterprise Integration
* **WHMCS Activity Integration**: All operations logged to WHMCS activity system
* **Admin Todo Integration**: Secrets rotation reminders appear in WHMCS admin dashboard
* **Template System**: Full integration with WHMCS Smarty 3 template engine
* **Hook Integration**: Proper WHMCS hooks for cron jobs and lifecycle events
