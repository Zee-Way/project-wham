# Pricing - Data

Tables and fields referenced:

- `mod_zw_price_rules` — rule definitions (target_margin_pct, floor_price, ceil_price, rounding rules)
- `mod_zw_price_cache` — cached computed prices per account/product
- `mod_zw_price_audit` — audit log for price changes
- WHMCS `tblpricing` — target table to update when applying changes

Formula (high level):

candidate = cost * (1 + target_margin_pct/100)
candidate = apply_rounding(candidate)
candidate = clamp(candidate, floor_price, ceil_price)

Edge cases:

- Missing cost or invalid values → skip and record in report.
- Conflicting rules per account/product → resolve via rule priority.
