# Pricing - Tests

Happy path:

- Simulation: given a set of products with known cost, running simulation should produce candidate prices within configured margins and not modify `tblpricing`.
- Apply: applying a previously simulated audit should update `tblpricing` and create entries in `mod_zw_price_audit` for each changed product.

Edge cases:

- Missing cost entries → product skipped and recorded in simulation report.
- Conflicting rules → the highest-priority rule applies; tests should assert correct rule resolution.
- Rounding that would violate min/max margins → ensure final applied price respects constraints.

Performance:

- Simulate and apply operations should complete within acceptable windows for 10k products (simulate within 30s, apply chunked over time).

Additional acceptance criteria (aligned to decisions):

- Global rules enforcement: running simulation with global rules produces consistent candidate prices across all accounts/products.
- Chunked apply: apply operations must be chunked (default 200 items) and either fully complete with an audit id or produce a clear rollback plan and error context.
- CSV export: simulation supports CSV export of the diff report including old_price, candidate_price, rounding, and reason.
