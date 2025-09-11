# Architecture Overview

This project is a WHMCS addon that integrates with LogicBoxes/ResellerClub to provide WordPress hosting provisioning, monitoring, and a tight WordPress connection feature for optional deep insights.

Components

- WHMCS Module (PHP): admin UI, client UI, cron workers, hooks and provisioning functions.
- LogicBoxes API Client: handles pricing, provisioning and account management.
- WordPress Connector: optional client-side Connector Plugin or Application Password path for WP REST API metrics.
- Background workers/crons: pricing sync, backups probe, health checks, secret rotation reminders, WP probes.
- Database: `mod_zw_*` tables for accounts, pricing rules, audits, backups status, health checks, snippets, ACLs, secrets and WP connections/metrics.

Data Flows

- Provisioning: WHMCS → module → LogicBoxes via API → update `tblhosting` and `mod_zw_*` tables.
- Pricing: nightly `zeeway_price_sync` fetches costs, computes candidate prices, writes to cache and optionally applies changes to `tblpricing` with audit rows.
- WP Metrics: `zeeway_wp_probe` polls connected sites and stores metrics in `mod_zw_wp_metrics` and events in `mod_zw_wp_events`.

Security

- All tokens/secrets stored encrypted via WHMCS SafeStorage (or `mod_zw_secrets` with encryption) and never stored in plaintext.
- Audit log for reveal-once and admin actions.
