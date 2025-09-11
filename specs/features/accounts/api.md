# Accounts - API

Admin operations:

- `GET /accounts` — list accounts
- `POST /accounts` — create/update account (references secret id)
- `POST /accounts/{id}/test` — test connectivity

Acceptance and behavior:

- Accounts are scoped by product group/brand; `GET /accounts` supports a `scope` filter.
- `POST /accounts/{id}/test` writes test results to WHMCS Log Manager and returns last_check timestamp and egress_ip.
- Backoff: connectivity probes respect per-account backoff state and do not probe while in backoff; test endpoints may force a test but must still respect global rate limits.
