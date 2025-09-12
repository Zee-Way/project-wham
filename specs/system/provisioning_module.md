# WHMCS Provisioning Modules (Parent + Sub-modules)

Summary

Zee‑Way WHAM acts as the parent addon. Each LogicBoxes service is implemented as a service sub-module with the prefix “ZWWAM”. The WordPress Hosting adapter exists at `./servers/zeewaywordpress` and is the first implemented child. Future children will cover Dedicated Servers, Cloud VPS, and Domain Registration.

This document defines the shared contract for provisioning and the per-service adapter responsibilities.

Why

- Provisioning is the critical path for turning a WHMCS order into a live LogicBoxes service instance. It needs to be idempotent, auditable, and integrate with the addon’s domain of data (accounts, pricing, health, backups, WP connection where applicable).

Location & deployment

- Implementation: service adapters live under `./servers/` (e.g., `./servers/zeewaywordpress/`). The WHMCS addon/stubs live in `addons/zeeway/` and call the service adapter during provisioning hooks.
- Deployment note: parent and children are packaged/deployed together; service adapters focus on provisioning (CreateAccount, Suspend, Unsuspend, Terminate, ChangePackage, ChangePassword). The parent addon owns admin UI, client area pages, cron scheduling, catalog/pricing sync, and orchestration.

This separation keeps the provisioning surface small and testable while the addon handles user-facing features and coordination.

Core responsibilities (contract)

- Implement WHMCS module provisioning hooks: CreateAccount, SuspendAccount, UnsuspendAccount, TerminateAccount, ChangePackage, ChangePassword. Each hook must:
  - Accept the standard WHMCS hook inputs (params array) and return WHMCS-expected success/failure arrays.
  - Be idempotent: repeated CreateAccount calls for the same order must not create duplicate LogicBoxes resources.
  - Persist provisioning state in `mod_zw_lb_accounts` (or another authoritative table) with external provider id, status, and timestamps.

- Map WHMCS product to LogicBoxes service type and plan/package id via the parent’s dynamic catalog. Mapping is selected by admins in Product Module settings; attributes (disk, RAM, bandwidth, etc.) are displayed read‑only.

- Perform synchronous best-effort provisioning where feasible and fall back to queued async provisioning with retries for longer-running operations.

LogicBoxes API interactions

- Authenticate using credentials stored in WHMCS SafeStorage (or module settings) — never store plaintext credentials in code.
- Use a thin HTTP client wrapper with retry/backoff and idempotency keys where the API supports it.
- For CreateAccount: call the provider endpoint to create the service, capture provider-generated IDs, and write them to the authoritative service table(s).

Error handling and retries

- Transient errors: implement retry with exponential backoff and bounded attempts. Surface a helpful admin-facing error and create an audit log entry if retries are exhausted.
- Permanent errors: mark the order as failed and include human-friendly diagnostics with provider response codes and suggested actions.
- Partial success: if provider returns a resource but some post-creation steps fail (DNS, initial setup), mark a `needs_attention` state and enqueue a follow-up job.

Idempotency and audit

- Store a provisioning transaction id per order in the DB and include it in provider calls when supported.
- Always write audit rows to `mod_zw_price_audit` or a dedicated `mod_zw_provision_audit` table recording request/response payload, user/admin who initiated, and timestamps.

Async background processing

- Long-running provisioning steps (site bootstrapping, backups enablement, plugin deploy) should be executed by background workers/crons and reconciled with the provisioning table.
- Expose a webhook or polling endpoint for the server adapter to receive provider asynchronous notifications and reconcile state.

Security

- Provider credentials and API keys must live in WHMCS SafeStorage or an external vault referenced from module settings. Access to reveal secrets must be restricted by ACL.
- All outbound API calls should use TLS and validate provider certificates.

Monitoring and observability

- Emit structured logs for each provisioning transaction (request id, provider id, status). Integrate with `zeeway_health_check` and create tickets on repeated failures.
- Provide admin UI to re-run failed provisioning transactions and to view provisioning history.

Admin UX and edge cases

- Admin can select whether provisioning runs synchronously during order creation (blocking) or is queued (non-blocking). The default should prefer async for reliability.
- In Product Module settings, the service type (sub-module) and plan are chosen from a dynamic list fetched from the parent catalog. Attributes are shown read‑only. Changes to service configuration are performed directly on LogicBoxes (not in WHMCS).
- Support partial rollbacks or compensating actions (if provisioning creates a provider resource but WHMCS order is cancelled, optionally call provider delete).

Tests and acceptance criteria

- Unit tests for mapping logic and idempotency checks.
- Integration tests that mock LogicBoxes API and exercise CreateAccount and Suspend/Unsuspend flows.
- End-to-end smoke test where a sample WHMCS order triggers provisioning and final resource is visible via provider API.

Files & API surface (suggested)

- `./servers/zeewaywordpress/provisioner.php` - WordPress Hosting adapter exposing functions used by parent hooks
- `./servers/zeewaywordpress/http_client.php` - thin HTTP client with retry/backoff
- `./servers/zeewaywordpress/reconciler.php` - background job for long-running steps
- `./addons/zeeway/hooks.php` - call into the appropriate service adapter for provisioning hooks

Next steps

- Add a short README in `./servers/zeewaywordpress/` pointing back to this spec.
- Implement audit table `mod_zw_provision_audit` if not present and wire audit logging for all provisioning transactions.
