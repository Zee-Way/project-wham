# WHMCS Provisioning Module (servers/zeewaywordpress)

Summary

This project includes two cooperating WHMCS-facing modules:

- `./addons/zeeway` — the primary WHMCS addon that implements the admin & client UI, feature hooks, cron wiring, and calls into provisioning logic.
- `./servers/zeewaywordpress` — a small provisioning adapter/service used only to perform provider provisioning when a WHMCS plan is purchased. It is invoked by `./addons/zeeway` for CreateAccount and related hooks.

The repository must include the `./servers/zeewaywordpress` provisioning adapter which implements the WHMCS module provisioning hooks and translates WHMCS product purchases into LogicBoxes provisioning API calls. This document describes the contract, error modes, data mappings, and test cases for that adapter.

Why

- Provisioning is the critical path for turning a WHMCS order into a live LogicBoxes WordPress Hosting instance. It needs to be idempotent, auditable, and integrate with the addon’s domain of data (accounts, pricing, health, backups, WP connection).

Location & deployment

- Implementation: `./servers/zeewaywordpress/` (server-facing provisioning adapter). The WHMCS addon/stubs live in `addons/zeeway/` and call the server adapter during provisioning hooks.
- Deployment note: both modules are packaged/deployed together for the WordPress/WHMCS environment; however, `./servers/zeewaywordpress` is only responsible for provisioning (CreateAccount, Suspend, Unsuspend, Terminate, ChangePackage, ChangePassword) and should remain focused and minimal. The `./addons/zeeway` code owns admin UI, client area pages, cron scheduling, and higher-level orchestration.

This separation keeps the provisioning surface small and testable while the addon handles user-facing features and coordination.

Core responsibilities (contract)

- Implement WHMCS module provisioning hooks: CreateAccount, SuspendAccount, UnsuspendAccount, TerminateAccount, ChangePackage, ChangePassword. Each hook must:
  - Accept the standard WHMCS hook inputs (params array) and return WHMCS-expected success/failure arrays.
  - Be idempotent: repeated CreateAccount calls for the same order must not create duplicate LogicBoxes resources.
  - Persist provisioning state in `mod_zw_lb_accounts` (or another authoritative table) with external provider id, status, and timestamps.

- Map WHMCS product to LogicBoxes product/package id and pricing rule set. Mapping must be configurable (admin UI / settings file).

- Perform synchronous best-effort provisioning where feasible and fall back to queued async provisioning with retries for longer-running operations.

LogicBoxes API interactions

- Authenticate using credentials stored in WHMCS SafeStorage (or module settings) — never store plaintext credentials in code.
- Use a thin HTTP client wrapper with retry/backoff and idempotency keys where the API supports it.
- For CreateAccount: call the provider endpoint to create the hosting account, capture provider-generated IDs, and write them to `mod_zw_lb_accounts`.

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
- Support partial rollbacks or compensating actions (if provisioning creates a provider resource but WHMCS order is cancelled, optionally call provider delete).

Tests and acceptance criteria

- Unit tests for mapping logic and idempotency checks.
- Integration tests that mock LogicBoxes API and exercise CreateAccount and Suspend/Unsuspend flows.
- End-to-end smoke test where a sample WHMCS order triggers provisioning and final resource is visible via provider API.

Files & API surface (suggested)

- `./servers/zeewaywordpress/provisioner.php` - main adapter exposing functions used by addon hooks
- `./servers/zeewaywordpress/http_client.php` - thin HTTP client with retry/backoff
- `./servers/zeewaywordpress/reconciler.php` - background job for long-running steps
- `./addons/zeeway/hooks.php` - call into the server adapter for provisioning hooks

Next steps

- Add a short README in `./servers/zeewaywordpress/` pointing back to this spec.
- Implement audit table `mod_zw_provision_audit` if not present and wire audit logging for all provisioning transactions.
