# Pricing - API

Exposes the following operations (conceptual API):

- `GET /pricing/simulate` — run simulation for selected accounts/products, returns a diff report with original and candidate prices.
- `POST /pricing/apply` — apply computed prices to WHMCS `tblpricing` for selected targets; requires confirmation and operator identity.
- `GET /pricing/rules` — list margin rules by scope (global, account, product)
- `POST /pricing/rules` — create or update a rule (target_margin_pct, floor_price, ceil_price, rounding)
- Webhooks/events: `pricing.updated` — emitted when apply completes; includes audit ID and counts.

Inputs/Outputs:

- Input: cost, product_id, account_id, selected rule id, mode (simulate/apply)
- Output: list of price changes {product_id, old_price, candidate_price, reason}

Security/permissions:

- Restrict apply operations to admin roles; simulation allowed for viewers with reporting privileges.
