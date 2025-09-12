# Specs

This folder contains the split technical specification extracted from the repository root `TECHNICAL_SPEC.md`.

Files in this folder are split by concern to make the specification easier to review and maintain. The authoritative SQL dump with table definitions and sample data is available at the repository root: `zeeway_whmcs.sql`.

Files:

- `01-overview.md` — high-level overview and features
- `02-features.md` — detailed feature descriptions
- `03-database_schema.md` — database tables summary and references
- `04-db_optimizations.md` — charset, indexes, foreign keys recommendations
- `05-security_and_secrets.md` — secrets vaulting and SafeStorage guidance
- `06-margin_guardrails.md` — pricing formula and UI notes
- `07-backups_and_probe.md` — backups awareness and cron probe
- `08-health_and_sla.md` — health checks, thresholds and alerts
- `09-wp_connection.md` — WordPress Connection feature
- `10-crons_and_provisioning.md` — cron jobs and provisioning functions
- `11-admin_ui_and_acl.md` — admin pages and ACL permissions
- `12-qa_acceptance_and_timeline.md` — QA criteria, status and timeline

If you'd like a different split or extra files (templates, migration plans, API contract), say which sections to extract next.

Roadmap and scope update:

- Parent addon now covers multiple LogicBoxes-backed services with a shared foundation (catalog, health, licensing). WordPress Hosting is implemented; Dedicated Servers, Cloud VPS, and Domain Registration are on the roadmap.
- See `features/catalog/README.md` for dynamic plan selection, and `features/licensing/README.md` for per-service IP-based licensing.
