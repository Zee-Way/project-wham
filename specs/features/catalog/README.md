# Service Catalog & Plan Selection

Admin-facing catalog of LogicBoxes services and plans with dynamic selection of sellable items in WHMCS. Read-only plan attributes are shown in product module settings; changes occur on LogicBoxes directly.

## Purpose

- Discover all available services (WordPress Hosting, Dedicated Servers, Cloud VPS, Domain Registration) and their plans for connected reseller accounts.
- Allow admins to choose which services/plans are offered via WHMCS.
- Power dynamic plan dropdowns and read-only attributes in Product Module configuration.

## Scope

- Catalog sync job to fetch per-service plans and costs; cache in DB.
- Admin UI to enable/disable services and plans for sale.
- Product Module UI integration: service type selector (sub-module) and plan selector populated from catalog; plan attributes displayed read‑only. Show all meaningful attributes when available (e.g., WP: disk, sites, bandwidth; VPS: vCPU/RAM/Disk/BW; Dedicated: CPU/RAM/Drives/Port; Domains: IDN/Privacy/Transfer lock/etc.).
- White‑label presentation using WHMCS Company Name; no provider branding.

## Data Model (additions)

- `mod_zw_service_catalog` — cached list of services and plans
  - id, service_type (enum: wp, dedicated, vps, domain), plan_code, name, attributes (json), costs (json), is_enabled (tinyint), updated_at
- `mod_zw_catalog_accounts` — association of catalog entries to LB accounts (for multi-account setups)
  - id, catalog_id (FK), account_id (FK), availability (json), updated_at

## Behaviors

- Catalog sync runs on schedule and on-demand from Admin UI; diff-based updates to minimize DB churn.
- Product Module settings read from catalog cache; when a plan is disabled, warn on affected products.
- Attributes (disk, RAM, bandwidth, etc.) are displayed read‑only; service changes occur on LogicBoxes.

## UI

- Admin: Catalog page with filters (service type, account), enable/disable toggles, last sync time, and cost previews.
- Product Module: dropdowns for service type and plan; attribute panel shows read‑only details; link to Catalog page for management.

## Cron

- `catalog_sync` every 6 hours by default; manual sync allowed; enforce a minimum interval of 5 minutes between runs; retries with backoff; alerts on persistent failures.

## Permissions

- `zeeway.manageCatalog` — Enable/disable sellable services/plans; run sync.
- `zeeway.viewCatalog` — View catalog and plan attributes.

## Acceptance Criteria

- Admin can enable/disable plans; disabled plans are not selectable in products.
- Product Module displays dynamic plan list and read‑only attributes.
- Catalog sync logs actions and errors; last sync status visible.
