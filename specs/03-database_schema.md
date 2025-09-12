# Database Schema

Summary of the database tables used by the addon. The authoritative SQL dump with table definitions and sample data is available at the repository root: `zeeway_whmcs.sql`.

Prefix: `mod_zw_`

Tables (summary):

- `mod_zw_lb_accounts` — LogicBoxes/Reseller accounts metadata
- `mod_zw_price_rules` — pricing guardrails and rules
- `mod_zw_price_cache` — fetched plan costs from provider
- `mod_zw_price_audit` — audit log of price changes
- `mod_zw_backups_status` — backup detection and provider mapping
- `mod_zw_health_checks` — SLA/health ping results
- `mod_zw_diagnose_runs` — self-diagnose saved results
- `mod_zw_snippets` — admin-managed smart snippets
- `mod_zw_acl_roles` — permission keys and labels
- `mod_zw_secrets` — encrypted secrets metadata
- `mod_zw_wp_connections` — WordPress connection records
- `mod_zw_wp_metrics` — WordPress metrics cache
- `mod_zw_wp_events` — WordPress events and alerts
- `mod_zw_licenses` — per-service license keys and status
- `mod_zw_service_catalog` — cached catalog of services/plans and attributes
- `mod_zw_catalog_accounts` — mapping of catalog entries to LB accounts/availability

For exact column definitions, indexes, and sample rows, see `zeeway_whmcs.sql` in the repo root.
