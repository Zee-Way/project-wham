# Secrets Vaulting — User Stories

1. As an admin, I want to store API keys and tokens in encrypted storage so plaintext secrets are never persisted.
   - Acceptance: Secrets are stored via WHMCS SafeStorage or `mod_zw_secrets` encrypted field.

2. As an admin, I want rotation reminders and rotation metadata so I can enforce credential hygiene.
   - Acceptance: Cron `zeeway_secret_rotation_reminder` flags secrets nearing rotation and `last_rotated_at` is recorded.

3. As an admin, I want reveal-once masked secret display with audit logging so access to secrets is auditable.
   - Acceptance: Reveal UI requires permission and logs the viewing admin and timestamp.

4. As an integrator, I want to reference secrets by id from account records so the code never needs raw secret values.
   - Acceptance: `mod_zw_lb_accounts.api_key_secret_id` points to a secret record; code fetches decrypted value when authorized.

Decisions and acceptance criteria:

- Backend: WHMCS SafeStorage only for v1. Acceptance: secrets persist encrypted in WHMCS storage and are retrievable via authorized module calls.
- Export: encrypted backup/restore path only; Acceptance: attempts to export secrets in plaintext are blocked and audit-logged.
