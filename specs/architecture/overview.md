# Architecture Overview

This project is the parent WHMCS addon “Zee-Way Web Host Addon Management” (Zee‑Way WHAM). It integrates with LogicBoxes to power multiple services under a single, white‑label umbrella. Current implementation targets WordPress Hosting; roadmap services include Dedicated Servers, Cloud VPS, and Domain Registration.

Components

- Parent Addon (PHP): admin UI, client UI, cron workers, hooks, shared health dashboard, licensing, catalog sync, and orchestration.
- Service Sub-modules (prefixed “ZWWAM”): provisioning adapters and service-specific UI (e.g., `servers/zeewaywordpress`).
- LogicBoxes API Client: pricing, catalog, provisioning, and account management.
- WordPress Connector (optional): Connector Plugin or Application Password path for WP REST API metrics.
- Background workers/crons: pricing & catalog sync, backups probe, health checks, secret rotation reminders, WP probes.
- Database: `mod_zw_*` tables for accounts, pricing rules, audits, backups status, health checks, snippets, ACLs, secrets, licensing, service catalog cache, and WP connections/metrics.

Data Flows

- Provisioning: WHMCS → parent addon → service sub-module → LogicBoxes API → update `tblhosting` and `mod_zw_*` tables.
- Catalog & Plans: scheduled sync pulls per-service plans/attributes; admin chooses sellable items; dynamic plan dropdowns in product module forms use cached data.
- Pricing: `zeeway_price_sync` fetches costs, computes candidate prices, writes to cache and optionally applies changes to `tblpricing` with audit rows.
- WP Metrics: `zeeway_wp_probe` polls connected sites and stores metrics in `mod_zw_wp_metrics` and events in `mod_zw_wp_events`.

Branding & Naming

- Always white‑label: do not expose LogicBoxes brand. Use WHMCS Company Name in UI text where needed.
- Parent: “Zee‑Way Web Host Addon Management” (Zee‑Way WHAM).
- Sub-modules: prefix with “ZWWAM” (e.g., “ZWWAM WordPress Hosting”).

Security

- All tokens/secrets stored encrypted via WHMCS SafeStorage (or `mod_zw_secrets` with encryption) and never stored in plaintext.
- Audit log for reveal-once and admin actions.
