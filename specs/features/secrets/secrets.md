# Secrets Vaulting

Store service-level secrets (SFTP password, WP admin password, database password, API tokens) in WHMCS's encrypted storage or an external vault. Access must be limited to authorized admin roles and audited.

High-level requirements:

* Secrets are stored encrypted at rest.
* Access is logged and requires explicit permission.
* Rotation: provide UI and automation hooks for rotating stored credentials.

## Purpose

* Prevent plaintext secrets from being persisted or exposed inadvertently.
* Provide operational workflows for rotation and least-privilege access.

## Scope

* Secret CRUD: create, reference by id, rotate, deactivate.
* Reveal-once masked display with audit logging.
* Rotation reminders and metadata (last_rotated_at, rotation_interval_days).

## Behaviors

* Access to reveal or fetch a secret requires specific permission and is logged (admin id, timestamp, reason).
* References from linked records (e.g., LB accounts) use secret ids; code fetches decrypted value only when authorized.
* Rotation hooks allow updating dependent systems and recording new versions.

## Dependencies

* ACL for “Manage secrets” and “Reveal secret” permissions.
* WHMCS SafeStorage (initial and only backend in v1).
* PHP `sodium` (libsodium) extension — required on the host for optional binary protection features: this extension will be used to protect final source code bundles and to provide license-specific encrypted artifacts. It is not a substitute for WHMCS SafeStorage; secrets remain stored in WHMCS SafeStorage and access is audited.

## Decisions

* Backend: WHMCS SafeStorage only in v1.
* Rotation: default intervals (30/60/90 days) with no per-secret overrides.
* Export: encrypted backup/restore path; no plaintext exports.
