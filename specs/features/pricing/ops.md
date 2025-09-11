# Pricing - Operations

Crons and operational notes:

- zeeway_price_sync — nightly (recommended) job to fetch costs, run simulations, and optionally apply approved price changes.
- Idempotency: sync jobs must be safe to run repeatedly; use transactions when writing `tblpricing` and `mod_zw_price_audit`.
- Retention: price audit retained for 90 days by default; older audit rows may be archived or deleted by housekeeping cron.

Rollback and safety:

- Apply actions must require an audit record and operator identity. If an apply step fails part-way, provide an automated rollback path using the last known pricing snapshot.
- Apply operations should be rate-limited and chunked to avoid overwhelming the DB (e.g. batches of 200 products).

Monitoring:

- Emit an event `pricing.apply.completed` with audit id and counts for observability.
- Log failures with context (rule id, product id, error) to allow post-mortem.

Operational acceptance criteria:

- Idempotent sync: repeated `zeeway_price_sync` runs must not create duplicate audit entries for the same apply id.
- Audit retention: audit rows are retained for 90 days; housekeeping job archives older entries.
- Emit `pricing.apply.completed` with audit id and counts on successful apply; failures emit `pricing.apply.failed` with error context.
