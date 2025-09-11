# Admin UI & ACL — User Stories

1. As an admin, I want to register `mod_zw` ACL keys during installation so WHMCS roles can be configured immediately.
   - Acceptance: ACL keys are present in the WHMCS permissions list after installation.

2. As an administrator, I want to assign/revoke permissions per-role so I can limit access to sensitive features (pricing, secrets, backups).
   - Acceptance: Role edits persist and UI elements respect assigned permissions.

3. As an installer, I want sensible default enabled permissions for common roles so setup works out-of-the-box.
   - Acceptance: Default-enabled keys are applied and documented in the admin guide.

4. As an auditor, I want changes to ACL assignments to be recorded so I can review who changed permissions and when.
   - Acceptance: ACL assignment changes are logged with admin id and timestamp.
