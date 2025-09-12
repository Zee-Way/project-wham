# Settings & Admin UI

Expose settings for API credentials, webhook endpoints, cron toggles and feature flags in a WHMCS module admin area. Settings are stored in the module configuration and should be validated.

UI considerations:

* Group related settings (API, backups, probes) on separate tabs.
* Provide test buttons for API connectivity.

## Purpose

* Centralize configuration for all module features with validation and safe defaults.

## Scope

* Settings groups: API, backups, health/probes, webhooks/notifications, pricing, catalog, licensing, feature flags.
* Validation for required fields; inline tests (e.g., API connectivity).
* Import/export of settings (redacting secrets) for environment parity.

## Behaviors

* Changes are audited with admin id and timestamp.
* Feature flags toggle related UI and cron behaviors.
* Invalid configs surface descriptive error messages and block dangerous actions.
* Staged changes: allow draft → apply workflow for risky settings (e.g., pricing rules) with confirmation.

## Dependencies

* ACL: Manage settings permission.
* Secrets: references for sensitive tokens.

## Decisions

* Settings are global for initial release.
* Staged changes supported.
* No external settings API in v1.
