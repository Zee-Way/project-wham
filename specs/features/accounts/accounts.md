# Accounts (LB Accounts)

Manage one or more LogicBoxes (LB) reseller accounts used by the module for provisioning and management operations. Supports selecting a default account, secure storage of API credentials via Secrets, and tracking of egress IP checks for allowlisting.

## Purpose

- Allow multiple LB reseller credentials to coexist (e.g., by market or brand) and be selectable in provisioning flows.
- Centralize secure handling of API credentials via secret references instead of plaintext.
- Provide ops-friendly metadata (egress IP, last IP check) to support provider allowlists.

## Scope

- CRUD for LB accounts in the admin UI.
- Accounts are scoped by service sub-module and product group/brand; selectable in the provisioning module per order/service.
- Mark exactly one default account per sub-module (e.g., WP, Dedicated, VPS, Domains); used when a specific account isn’t provided.
- Product Module can override the default account for that product.
- Test connectivity to LB API for a given account (auth + simple probe).
- Record and surface egress IP and last validation time.

## Data Model: `mod_zw_lb_accounts`

- id (PK)
- label (varchar)
- reseller_id (varchar)
- api_key_secret_id (FK → secrets)
- egress_ip (varchar)
- last_ip_check_at (datetime)
- is_default (tinyint)
- timestamps

## Behaviors

- Enforce single-default invariant (setting a new default unsets the prior one).
- Connectivity test action writes pass/fail, latency, and updates `last_ip_check_at` and `egress_ip` if applicable.
- Deleting an account is blocked if it is referenced by pending operations; a safe-guard should be in place.
- Connectivity test logs are written to WHMCS's Log Manager; retention/visibility is handled by WHMCS.

## Permissions & Security

- Viewing secrets requires the “Manage secrets” permission; accounts only hold `api_key_secret_id` (no plaintext).
- Actions that reveal or use decrypted secrets are audited (admin id, timestamp, account id, action).

## Dependencies

- Secrets Vaulting (`mod_zw_secrets`) for storing the API key/token.
- Health/Diagnostics (optional) for connectivity probe hooks.

## Decisions

- Scoping: Accounts are scoped by product group/brand and selectable in the provisioning module.
- Logging: Connectivity test logs are recorded via WHMCS's Log Manager; retention/visibility is managed by WHMCS.

## Recommendations (for review)

- Backoff/Rate limiting: On consecutive failures per account, back off using exponential strategy with jitter, e.g., 1m, 2m, 5m, 10m, 20m (cap 30m), reset on success; record backoff state in-memory and last-failure timestamps in DB for multi-node consistency.
- Label naming convention: Display as "Brand/Group – ResellerID (last 4)" to aid selection (e.g., "US-Shared – 12345 (7A9C)").

## Non-goals

- Managing non-LogicBoxes providers (out of scope unless explicitly extended).
- Storing plaintext API credentials.

## Open questions (please confirm)

1. Backoff plan: approve the proposed exponential backoff with jitter and 30m cap?
2. Label convention: approve the proposed "Brand/Group – ResellerID (last 4)" format?
