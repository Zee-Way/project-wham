# Pricing - Decisions

Design decisions and trade-offs:

- Store computed candidate prices in `mod_zw_price_cache` to avoid re-fetching costs during simulation runs.
- Use audit-first apply: write audit rows before updating `tblpricing` so changes can be traced and rolled back.
- Default to non-destructive simulations; requires explicit operator confirmation to apply changes.

Open questions:

- Whether to allow per-product overrides in the UI or only rule-scoped exceptions.
- How to surface pricing changes to clients (immediate change vs scheduled change windows).
