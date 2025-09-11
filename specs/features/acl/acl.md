# Admin UI & ACL

Define fine-grained admin permissions for module features. At minimum expose permissions for:

Representative permission keys (examples):

* Manage settings
* View diagnostics
* Run backups
* Manage snippets & templates
* Manage secrets
* Manage WP connections

The module should register an `mod_zw` permission group with granular ACL keys to integrate with WHMCS's admin role system.

## Purpose

* Allow administrators to control which roles can access sensitive or operational capabilities (e.g., pricing, secrets, backups).
* Ensure UI and API actions respect assigned permissions consistently across the module.

## Scope

* Register an `mod_zw` permission group with granular ACL keys.
* Provide sensible defaults on installation (documented) and allow role-based enable/disable per key.
* Ensure all admin UI elements and backend endpoints check the relevant permission before executing.
* Audit permission changes (who, when, from → to).

## Representative permission keys (examples)

* Manage settings
* View diagnostics
* Run backups
* Manage snippets & templates
* Manage secrets
* Manage WP connections
* Manage pricing rules

## Behaviors

* Installation seeds default keys and recommended defaults.
* Role editing in WHMCS updates and persists ACL assignments.
* UI components hide or disable actions the current admin lacks permission for.
* Sensitive actions (secrets reveal, pricing apply) require explicit permission checks server-side, not just in UI.

## Security

* Centralize permission checks via helpers to avoid drift across controllers.
* Log sensitive permission-gated operations (actor, timestamp, action, target id) using WHMCS's native logging where possible.

## Dependencies

* WHMCS admin roles/permissions system.
* Module logging/auditing facility.

## Open questions (please confirm)

1. Confirm default mapping: Admins and Support Staff have access by default; others disabled.
2. Any additional audit sinks besides WHMCS native logging?
3. Confirm no need for time-bounded permissions in v1.
