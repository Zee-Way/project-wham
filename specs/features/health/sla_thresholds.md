# SLA Thresholds - Per-Client Configuration

Status: Draft

## Summary

Enable administrators to configure SLA thresholds per client (account) for health checks. Thresholds control how health check latencies, uptimes, and error rates map to status levels (OK / WARN / FAIL) and drive automated SLA violation recording and alerting.

This feature extends the existing SLA model to be manageable via the Admin Console and programmatically via the existing API.

## Goals

- Allow per-client SLA configuration while maintaining sensible global defaults
- Provide a simple admin UI for listing, creating, editing, and disabling thresholds
- Reuse existing API endpoints where possible and add any missing endpoints required by the UI
- Enforce `zw.health.manage` permission for modification actions
- Provide acceptance tests and example client UI flows for QA

## Data Model

Uses `mod_zw_sla_thresholds` with these fields:
- id (PK)
- account_id (nullable) -- when null threshold is global
- check_type (enum: lb_api, panel_sso, wordpress)
- name, description
- ok_threshold (ms)
- warning_threshold (ms)
- critical_threshold (ms)
- uptime_threshold (percentage)
- metric_unit (milliseconds|percentage|count)
- enabled (boolean)
- created_at, updated_at

## Admin UI

Location: ZeeWay addon → "SLA Thresholds"

Pages:
- List view
  - Filters: `account` (dropdown/autocomplete), `check_type`, `enabled`
  - Columns: id, name, account (empty=global), check_type, ok/warn/critical, uptime_threshold, enabled, actions (edit, disable/delete)
- Create / Edit page (or modal)
  - Fields:
    - Account (optional) — dropdown/autocomplete of WHMCS clients
    - Check type — select
    - Name / Description
    - OK threshold (ms)
    - Warning threshold (ms)
    - Critical threshold (ms)
    - Uptime threshold (%) optional
    - Enabled checkbox
  - Save button (server-side validation)
- Delete / Disable action
  - Soft delete by default (set enabled=false) with optional full delete requiring confirmation

Permissions: Only admins with `zw.health.manage` can create/update/delete thresholds.

## API

Existing controller: `GET /api/sla/thresholds` and `POST /api/sla/thresholds` support these operations.

API contract (for UI):
- GET /api/sla/thresholds?account_id={id}&check_type={type}
  - Response: 200 { data: [ { id, account_id, check_type, name, ok_threshold, warning_threshold, critical_threshold, uptime_threshold, enabled } ] }
- POST /api/sla/thresholds (create or update)
  - Request body: { id?, account_id?, check_type, name, ok_threshold, warning_threshold, critical_threshold, uptime_threshold?, enabled }
  - Response: 200 { data: threshold }
- DELETE /api/sla/thresholds/{id}
  - Soft delete or set enabled=false

Validation
- ok_threshold < warning_threshold < critical_threshold enforced
- uptime_threshold between 0 and 100
- check_type within allowed list

## Acceptance Criteria

1. Admins can view global and per-client thresholds in the ZeeWay admin area.
2. Admins can create a threshold for a specific account and it is stored with `account_id` set.
3. If a per-account threshold exists, `HealthService` uses it for that account instead of the global default.
4. Modifying a threshold immediately affects subsequent health checks and metrics generation.
5. Only users with `zw.health.manage` can modify thresholds. Viewing requires `zw.health.view`.
6. UI validates inputs and shows errors for invalid configurations (e.g., ok >= warn).
7. Soft delete disables the threshold but retains history in DB.

## UI Mockups

- List page: table with filter row and action buttons (edit, disable)
- Edit modal: labeled inputs and helpful inline validation

## Tests

- Unit: `SlaThreshold::getActiveThreshold` returns account-specific threshold when present
- Integration: POST threshold for account_id and run `HealthService::determineSlaAwareHealthStatus` to assert thresholds applied
- UI: E2E test that creates a threshold for an account and verifies the API response and the listing

## Rollout Plan

- Add migration (already present) and seed global defaults
- Implement admin UI and wire to API
- Feature-flag the admin UI behind `zeeway.sla.enabled` setting for staged rollout
- Monitor for incorrect violations during rollout and provide quick rollback by disabling custom thresholds

## Open Questions

- Should per-service or per-product thresholds be supported (e.g., different thresholds for different product SKUs)? Currently we attach thresholds to `account_id` only.
- How should threshold inheritance work if multiple thresholds match (e.g., global + account + product)? Current plan: account-specific overrides global.

## Next Steps

- Implement admin UI templates and controller action to render them
- Wire frontend JS to call the API endpoints in `SlaController`
- Add server-side tests and a smoke test script

