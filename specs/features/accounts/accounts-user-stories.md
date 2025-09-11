# Accounts (LB Accounts) — User Stories

1. As an admin, I want to add and manage LogicBoxes reseller accounts so that the module can use different API credentials for provisioning.
   - Acceptance: Admin can create/edit/delete LB accounts and test API connectivity.

2. As an admin, I want to mark one account as the default so that provisioning uses the correct account when none is specified.
   - Acceptance: Default account flag persists and is used in provisioning flows.

3. As an admin, I want the system to record each account's egress IP and last IP check so I can maintain allowlists and debug connectivity.
   - Acceptance: Egress IP and last check timestamp are viewable on account details.

4. As a developer, I want API key references stored securely via `mod_zw_secrets` so that raw keys are not exposed in the database.
   - Acceptance: The account model references a secret id; no plaintext keys in the accounts table.

Decisions and acceptance criteria:

- Logging: connectivity test results go to WHMCS Log Manager; acceptance: logs include account id, admin id (if triggered manually), outcome, timestamp.
- Backoff: acceptance: when an account enters backoff, automated probes pause per the exponential backoff with jitter; manual force-tests still require rate-limit checks.
- Label format: labels should follow `Brand/Group - ResellerID (last4)` in the UI to make selection clear.
