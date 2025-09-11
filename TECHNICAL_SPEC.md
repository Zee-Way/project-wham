# TECHNICAL_SPEC.md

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

All tables use WHMCS Capsule ORM. Prefix: `mod_zw_*`.

### `mod_zw_lb_accounts`

* id (PK)
* label (varchar)
* reseller_id (varchar)
* api_key_secret_id (FK → secrets)
* egress_ip (varchar)
* last_ip_check_at (datetime)
* is_default (tinyint)
* timestamps

### `mod_zw_price_rules`

* id (PK)
* account_id (FK)
* product_group (varchar)
* target_margin_pct (decimal)
* min_margin_pct (decimal)
* max_margin_pct (decimal)
* rounding_mode (enum)
* floor_price (decimal)
* ceil_price (decimal)
* enabled (tinyint)
* timestamps

### `mod_zw_price_cache`

* id (PK)
* account_id (FK)
* plan_code (varchar)
* term_months (int)
* cost_price (decimal)
* currency (char)
* fetched_at (datetime)

### `mod_zw_price_audit`

* id (PK)
* whmcs_product_id (int)
* old_price (decimal)
* new_price (decimal)
* rule_id (FK)
* simulated (tinyint)
* changed_by (int)
* changed_at (datetime)

### `mod_zw_backups_status`

* id (PK)
* service_id (int)
* domain (varchar)
* has_backup (tinyint)
* provider (enum)
* last_snapshot_at (datetime)
* last_checked_at (datetime)
* details (text)
* timestamps

### `mod_zw_health_checks`

* id (PK)
* check_type (enum: lb_api, panel_sso)
* account_id (FK)
* status (enum: ok, warn, fail)
* latency_ms (int)
* message (varchar)
* checked_at (datetime)

### `mod_zw_diagnose_runs`

* id (PK)
* service_id (int)
* client_id (int)
* ran_by (enum: client, admin)
* result_json (json)
* created_at (datetime)

### `mod_zw_snippets`

* id (PK)
* slug (varchar unique)
* label (varchar)
* template_markdown (text)
* enabled (tinyint)
* timestamps

### `mod_zw_acl_roles`

* id (PK)
* perm_key (varchar unique)
* label (varchar)
* default_enabled (tinyint)
* timestamps

### `mod_zw_secrets`

* id (PK)
* name (varchar)
* value_encrypted (text)
* last_rotated_at (datetime)
* rotation_days (int)
* timestamps

### `mod_zw_wp_connections`

* id (PK)
* service_id (int, FK → tblhosting.id)
* site_url (varchar)
* auth_type (enum: app_pass, connector)
* token_encrypted (text)
* token_hint (varchar)
* status (enum: connected, needs_auth, revoked)
* last_seen_at (datetime)
* timestamps

### `mod_zw_wp_metrics`

* id (PK)
* connection_id (FK → mod_zw_wp_connections.id)
* core_version (varchar)
* php_version (varchar)
* updates_core (int)
* updates_plugins (int)
* updates_themes (int)
* vuln_count_high (int)
* cron_last_run_at (datetime)
* search_visible (tinyint)
* cache_detected (tinyint)
* xmlrpc_enabled (tinyint)
* tls_days_left (int)
* last_check_at (datetime)

### `mod_zw_wp_events`

* id (PK)
* connection_id (FK)
* event_type (varchar)
* severity (enum: info, warn, high)
* payload_json (json)
* created_at (datetime)

---

## Database Schema Optimization Recommendations

### Character Set Consistency
All tables should use consistent character set encoding for better Unicode support:

```sql
ALTER TABLE `mod_zw_*` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Additional Indexes for Performance
```sql
-- Health checks performance
ALTER TABLE `mod_zw_health_checks` ADD INDEX `status_checked_at` (`status`, `checked_at`);

-- Price audit filtering
ALTER TABLE `mod_zw_price_audit` ADD INDEX `simulated_changed_at` (`simulated`, `changed_at`);

-- WordPress connections filtering
ALTER TABLE `mod_zw_wp_connections` ADD INDEX `auth_type_status` (`auth_type`, `status`);

-- Metrics query optimization
ALTER TABLE `mod_zw_wp_metrics` ADD INDEX `last_check_at_core_version` (`last_check_at`, `core_version`);
```

### Foreign Key Constraints
```sql
-- Add foreign key constraints for data integrity
ALTER TABLE `mod_zw_lb_accounts` 
  ADD CONSTRAINT `fk_lb_accounts_secret` 
  FOREIGN KEY (`api_key_secret_id`) 
  REFERENCES `mod_zw_secrets` (`id`) 
  ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `mod_zw_price_rules`
  ADD CONSTRAINT `fk_price_rules_account`
  FOREIGN KEY (`account_id`)
  REFERENCES `mod_zw_lb_accounts` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `mod_zw_wp_metrics`
  ADD CONSTRAINT `fk_wp_metrics_connection`
  FOREIGN KEY (`connection_id`)
  REFERENCES `mod_zw_wp_connections` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `mod_zw_wp_events`
  ADD CONSTRAINT `fk_wp_events_connection`
  FOREIGN KEY (`connection_id`)
  REFERENCES `mod_zw_wp_connections` (`id`)
  ON DELETE CASCADE ON UPDATE CASCADE;
```

### Database Service Class Implementation
A central database service class should handle table names and connections:

```php
class ZeeWayDatabaseService
{
    const TABLE_PREFIX = 'mod_zw_';
    
    public static function table($name)
    {
        return self::TABLE_PREFIX . $name;
    }
    
    public static function getTableNames()
    {
        return [
            'acl_roles' => self::TABLE_PREFIX . 'acl_roles',
            'backups_status' => self::TABLE_PREFIX . 'backups_status',
            'lb_accounts' => self::TABLE_PREFIX . 'lb_accounts',
            // ... all other tables
        ];
    }
}
```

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
* UI: "Pricing" panel with rules, simulate/apply buttons

---

## Backups Awareness

* Detect CodeGuard WHMCS products, or native LB backup flag
* Client-area card: if no backup, show "Enable Backups" cross-sell CTA
* Cron: weekly probe of backup status

---

## SLA / Health Pings

* lb_api: test LB API auth + sample call
* panel_sso: request/validate SSO token
* Thresholds: ok <800ms, warn 800-2000ms, fail >2000ms or 4xx/5xx
* Alerts: create ticket + email + optional webhook
* Cron: hourly health_check
* UI: sparkline widget of last 14 days

---

## Self-Diagnose Button

* Client area button "Run Quick Health Check"
* Checks: DNS (A/AAAA, NS, TTL), HTTP status, TLS expiry, plan quotas, expiry date, invoices, backups
* Output report JSON + rendered card
* "Share with support" → ticket pre-filled with report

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
  * Revocation handled automatically (401s → needs_auth).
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
* Localized strings (en_US default)
* **Legacy Tag Elimination**: Scan and remove any legacy Smarty tags before deployment
* **Template Validation**: Use WHMCS Reports > Smarty Compatibility to verify compliance

---

## Current Implementation Status

### ✅ Completed (Phase 1)
* **Admin Interface**: Complete dashboard, accounts, pricing, health monitoring, snippets, secrets, and WordPress management pages
* **Client Interface**: Dashboard, WordPress connection management, and self-diagnostics interface
* **Database Schema**: MySQL implementation using WHMCS Capsule ORM for all tables with `mod_zw_` prefix
* **Basic CRUD Operations**: Full create/read/update/delete functionality for all entities
* **Template System**: WHMCS-compatible admin and client area templates
* **Form Processing**: POST request handling with validation and database persistence
* **Enhanced Database Operations**: Full conversion from PostgreSQL to MySQL using WHMCS Capsule ORM
* **Advanced Admin Features**: Real-time dashboard with live statistics, interactive forms with validation
* **Enhanced Client Experience**: Responsive templates, interactive diagnostics, connection wizard
* **Advanced Diagnostics System**: Result caching, share with support feature, smart recommendations
* **Snippet Analytics & Management**: Usage tracking, trend analysis, category management
* **Enhanced SSO Service**: Statistics dashboard, multi-account support, error recovery
* **Advanced Security Features**: Real IP validation, comprehensive audit trail, permission enforcement

### 🚧 In Development (Phase 2)
* **Server Module Provisioning**: Core WHMCS provisioning functions (CreateAccount, SuspendAccount, etc.)
* **LogicBoxes API Integration**: Real API connectivity for pricing, provisioning, and account management
* **WordPress API Integration**: Live WordPress REST API connections replacing mock data
* **Cron Job System**: Automated pricing sync, health checks, and WordPress monitoring
* **Encryption Implementation**: WHMCS SafeStorage integration for sensitive data
* **Database Consistency**: Update codebase to use correct table names, implement proper encryption
* **Data Access Layer**: Create repository classes for all tables with proper error handling
* **Foreign Key Implementation**: Add proper relational integrity constraints

### ⏳ Planned (Phase 3)
* **Margin Guardrails System**: Pricing rules management, margin calculation, simulation/application
* **Backups Awareness System**: CodeGuard detection, cross-sell functionality, weekly status probing
* **SLA/Health Pings System**: Health check service, threshold-based alerting, sparkline widget
* **ACL System Implementation**: Permission middleware, role assignment, interface permission checks
* **Performance Optimization**: Database indexing, query optimization, connection pooling
* **Character Set Consistency**: Convert all tables to utf8mb4 for better Unicode support
* **Additional Indexes**: Implement performance-optimizing indexes for frequently queried tables

### Priority Implementation Tasks

#### 1. **Security Implementation**
- [ ] Implement WHMCS SafeStorage encryption for sensitive data
- [ ] Create migration to re-encrypt existing plaintext data
- [ ] Add proper foreign key constraints for data integrity
- [ ] Clean up test data from production environment

#### 2. **API Integration**
- [ ] Implement LogicBoxes API client with error handling
- [ ] Create WordPress REST API client for both auth methods
- [ ] Add rate limiting and retry logic for external API calls
- [ ] Implement comprehensive error management for API failures

#### 3. **Core Feature Implementation**
- [ ] Build margin guardrails system with pricing simulation
- [ ] Implement backups awareness with cross-sell functionality
- [ ] Create health monitoring system with alert routing
- [ ] Develop ACL system with permission middleware

#### 4. **Cron System**
- [ ] Implement all scheduled tasks with proper WHMCS hook integration
- [ ] Add staggered execution for hourly jobs
- [ ] Implement failure recovery and logging for cron jobs

#### 5. **Database Optimization**
- [ ] Add missing indexes for performance
- [ ] Implement database repository pattern
- [ ] Set up query optimization and caching
- [ ] Ensure character set consistency across all tables

### Critical Dependencies

1. **LogicBoxes API Documentation** - Required for proper API integration
2. **WHMCS SafeStorage Implementation** - Need to understand encryption methodology
3. **php-sodium (libsodium) PHP extension** - Required on the PHP runtime for advanced binary protection and encrypted source artifacts used by the licensing system (see Security & Secrets). This extension is not used for primary secret storage (WHMCS SafeStorage remains the canonical backend) but is required to protect final source code bundles and to enable license-specific features that rely on authenticated encryption.
3. **WordPress REST API Documentation** - For Application Password and Connector Plugin integration

### Risk Areas

1. **API Rate Limiting** - LogicBoxes and WordPress APIs may have rate limits that need handling
2. **Error Handling** - Comprehensive error management needed for external API calls
3. **Data Migration** - Strategy needed for transitioning from mock data to real data
4. **Encryption Implementation** - Proper handling of encryption/decryption for sensitive data
5. **Performance Optimization** - Database query optimization for large datasets

### Implementation Timeline

#### Phase 1 (1-2 weeks): Security & Data Integrity
- Implement WHMCS SafeStorage encryption
- Add foreign key constraints
- Clean up test data
- Update codebase to use correct table names

#### Phase 2 (2-3 weeks): API Integration
- Build LogicBoxes API client
- Implement WordPress REST API integration
- Add comprehensive error handling
- Implement rate limiting and retry logic

#### Phase 3 (2-3 weeks): Core Features
- Develop margin guardrails system
- Build backups awareness functionality
- Create health monitoring with alerts
- Implement ACL permission system

#### Phase 4 (1-2 weeks): Optimization & Polish
- Add database indexes and optimize queries
- Implement cron job system
- Performance testing and optimization
- Final security review and testing

The codebase has a solid foundation with completed admin and client interfaces, but requires implementation of core business logic, API integrations, security enhancements, and performance optimizations to be production-ready.
