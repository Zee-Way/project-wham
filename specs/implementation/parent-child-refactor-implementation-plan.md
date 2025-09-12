# Zee‑Way WHAM: Parent → Sub‑module Refactor & New Features — Implementation Plan

This plan operationalizes the multi‑service parent module (Zee‑Way WHAM) while keeping current WordPress Hosting functionality intact and layering in new features. It covers file structure, admin/client redesigns, data, APIs, jobs, and rollout. All decision points not explicitly confirmed are listed as Clarifications Required.

## Goals & Constraints

- Preserve existing WordPress Hosting capabilities (no regressions), rehomed under parent→child model.
- Add shared foundation for: Catalog & Plan Selection, Licensing (IP‑based), Health Dashboard, Multi‑Account routing per sub‑module, White‑label enforcement.
- Prepare placeholders (v1.5) for compute (Dedicated/VPS) and Domain Registrar controls without enabling flows yet.
- Use cached catalog with manual refresh; enforce minimum 5‑minute re‑sync window.
- Licenses bind to WHMCS egress IP; 72‑hour grace; per‑service enforcement; validation endpoint stubbed.

## High‑level Phases

1) Foundations & Data
2) Parent Admin & Client UX
3) Sub‑module Integration (WordPress existing; compute/domain placeholders)
4) Catalog & Pricing Sync
5) Licensing Enforcement
6) Hooks/Provisioning Harmonization
7) QA, Migration, and Rollout

---

## 1) Foundations & Data

Deliverables

- New tables: `mod_zw_licenses`, `mod_zw_service_catalog`, `mod_zw_catalog_accounts` (per specs/03-database_schema.md)
- Migrations with idempotency, rollback notes, and sample seed data
- Secrets/ACL wiring for any new admin pages

Tasks

- Create DB migrations and seeders aligned to `zeeway_whmcs.sql` structure
- Add DAL/Models for the new tables
- Add audit logging hooks for writes (who, when, what)

Clarifications Required

- Confirm migration path: run module upgrade script vs. WHMCS addon activation hook
- Confirm retention policies for catalog cache (default currently 24h plan info, 6h price cache)

Acceptance

- Tables exist and are queryable
- DAL unit tests green

---

## 2) Parent Admin & Client UX

Admin (Parent) — Pages

- Dashboard: health rollup, recent incidents, quick links
- Catalog: list services/plans (enable/disable), manual Refresh (5‑min min interval), last sync status
- Licensing: per‑service keys, bound IP, status, last/next check, manual validate
- Accounts: CRUD; default per sub‑module; connectivity test; egress IP display
- Settings: tabs expanded to include Catalog, Licensing; existing settings preserved
- Placeholders (v1.5): Compute Actions, Domains Management — “Coming Soon”

Client Area (Parent)

- Health view integration for per‑service cards
- No provider branding; use WHMCS Company Name

Tasks

- Add routes, controllers, views for the new pages under the parent addon
- Wire per‑sub‑module default account selection UI
- Implement manual catalog refresh with server‑side min‑interval guard
- Implement license form with encrypt‑at‑rest and validate‑now action

Clarifications Required

- Approve copy/labels for “Coming Soon” blocks in Admin
- Confirm admin ACL keys for new pages (`zeeway.manageCatalog`, `zeeway.manageLicenses`, etc.)

Acceptance

- Admin can enable/disable plans; see attributes; refresh catalog
- Admin can set default account per sub‑module and override at product level
- Admin can add licenses and see status; blocked actions contain clear messages

---

## 3) Sub‑module Integration

WordPress Hosting (ZWWAM WordPress Hosting)

- Keep current functionality; rewire to read selected plan from Catalog cache; attributes read‑only in Product Module
- Ensure Create/Suspend/Unsuspend/Terminate/Change map through parent to WP adapter

Dedicated Servers & Cloud VPS (Placeholders v1; target v1.5)

- Install sub‑module shells; show admin UI panels with “Coming Soon”
- No customer‑visible actions live yet; ensure no breakage if enabled

Domain Registration (Placeholders v1; target v1.5)

- Create Registrar semantics plan (per specs); show admin UI “Coming Soon”

Tasks

- Introduce sub‑module registry (service types: `wp`, `dedicated`, `vps`, `domain`)
- Migrate Product Module config to select service type + plan from Catalog
- Keep old WP config keys readable for backward compatibility; log deprecation notice when not using Catalog mapping

Clarifications Required

- Confirm existing WP product configs migration UX (auto map if plan code matches? or prompt admin?)

Acceptance

- Existing WP products continue to provision/manage correctly
- New WP products can be configured via Catalog mapping

---

## 4) Catalog & Pricing Sync

Deliverables

- Cron: `zeeway_catalog_sync` (default every 6h; manual; ≥5‑min guard)
- Catalog UI with attributes and costs; enable/disable flags
- Product Module dynamic selectors sourcing Catalog cache

Tasks

- Implement LogicBoxes API calls for service catalogs and plan costs
- Cache to `mod_zw_service_catalog`; associate accounts via `mod_zw_catalog_accounts`
- Add “Refresh” action; enforce min interval server‑side
- Render rich read‑only attributes in Product Module per service type

Clarifications Required

- Confirm full attribute lists per service type as they become available from LB APIs

Acceptance

- Admin sees catalog; can enable plans; products reflect enabled plans

---

## 5) Licensing Enforcement

Deliverables

- Licensing middleware/service with per‑service checks against WHMCS egress IP
- 72‑hour grace; daily background validate; manual validate control
- Clear admin notices when unlicensed; customer UI graceful

Tasks

- Create LicensingService: `assert(serviceType)`; returns allowed/grace/blocked
- Add background task to validate keys; store `next_check_at`
- Implement validation endpoint client (stubbed URL per specs) and pluggable config

Clarifications Required

- Confirm production licensing endpoint hostname and authentication method

Acceptance

- Unlicensed services cannot provision or perform sensitive actions
- Admin can see and resolve license issues from Licensing page

---

## 6) Hooks/Provisioning Harmonization

Deliverables

- Hooks updated to route through parent to the correct sub‑module adapter
- Idempotency and audit preserved
- White‑label messages everywhere

Tasks

- Update `hooks.php` to use service type from product config; route events
- Normalize error handling to show white‑label messages to users and detailed diagnostics to admins/logs
- Ensure Create/Suspend/Unsuspend/Terminate/ChangePassword/ChangePackage map to adapter methods consistently

Clarifications Required

- Confirm exact parameter mapping for each service adapter (beyond WP) when those adapters move from placeholder to active (v1.5)

Acceptance

- WP lifecycle events operate through new routing without regressions

---

## 7) QA, Migration, and Rollout

Tests

- Unit: Catalog parsing, Licensing states, Account selection (default/override)
- Integration: WP Create/Suspend/Unsuspend/Terminate flows via parent routing
- UI: Admin Catalog/ Licensing/ Accounts pages render and act correctly

Migration

- Add upgrade script to create new tables and copy any required settings
- Provide an admin tool to map legacy WP product configs to Catalog plans (optional step)

Rollout

- Feature flag: keep Catalog mapping optional until validated; then set as default for new products
- Monitoring: add logs/health checks on catalog sync and licensing validation

Acceptance

- All tests green; smoke provisioning passes
- No regressions in existing WP deployments

---

## File/Module Structure Updates (non‑breaking)

- Parent addon (`addons/zeeway`) remains the home for shared UI and services
- Service adapters under `servers/`:
  - `servers/zeewaywordpress/` (existing; unchanged surface, wired through parent)
  - `servers/zeewaydedicated/` (placeholder)
  - `servers/zeewayvps/` (placeholder)
  - Registrar module planning for domains (v1.5), not enabled in v1

- New admin pages under parent:
  - `/admin/catalog`, `/admin/licensing`, `/admin/accounts` (per‑sub‑module defaults), `/admin/settings`, `/admin/dashboard`

Clarifications Required

- Confirm folder naming for future service adapters
- Confirm menu placement and labels for new admin pages

---

## Security, Performance, and Observability

Security

- Secrets via SafeStorage; license keys encrypted at rest
- Audit all admin writes; rate‑limit manual syncs and validations

Performance

- Cache catalogs/costs; debounce manual refresh; backoff on API limits

Observability

- Structured logs for catalog sync, provisioning, licensing validates
- Health dashboard aggregates API latency/error rates

---

## Open Clarifications (Explicit)

- Migrations: approve module upgrade flow and seed strategies
- Legacy WP products: confirm auto‑mapping or guided mapping UX
- Licensing server hostname and auth scheme (API key? mTLS?)
- Admin copy for “Coming Soon” and notices (final text approval)
- Exact attribute lists per service type as LB API details are finalized
- Menu/Navigation placement for new admin pages

---

## Milestones & Exit Criteria

M1 — Data & Services (Foundations)

- DB tables + DAL + seeds
- Licensing service skeleton + endpoint client

M2 — Admin UX (Catalog, Licensing, Accounts)

- Pages functional; ACLs in place; manual catalog refresh with min interval

M3 — Product Module & WP Adapter

- Dynamic plan selection; read‑only attributes; WP lifecycle routed via parent

M4 — QA & Rollout Support

- Tests green; upgrade script; smoke run; documentation

Exit Criteria

- No regressions for existing WP products
- Catalog/ Licensing functional and documented
- White‑label enforced across UI and errors

---

## References

- `specs/01-overview.md`
- `specs/architecture/overview.md`
- `specs/features/catalog/README.md`
- `specs/features/licensing/README.md`
- `specs/features/accounts/accounts.md`
- `specs/integrations/logicboxes-api.md`
- `specs/system/provisioning_module.md`
- `specs/system/crons_and_provisioning.md`
