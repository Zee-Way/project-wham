# Margin Guardrails

**Formula:**

candidate = cost * (1 + target_margin_pct/100)
candidate = apply_rounding(candidate)
candidate = clamp(candidate, floor_price, ceil_price)

* Validate margin within min/max
* Simulation mode → diff report
* Apply mode → update `tblpricing`, log to audit
* UI: "Pricing" panel with rules, simulate/apply buttons

## Purpose

* Enforce consistent margins across products derived from cost while respecting rounding and price floors/ceilings.
* Allow safe review via simulation before applying any changes.

## Scope

* Global configuration for target margin %, rounding rules, floor/ceiling prices.
* Simulation mode producing a diff report and optional CSV export.
* Apply mode updating `tblpricing` with per-row audit entries.

## Behaviors

* Simulation lists items with old price, candidate price, rounding/clamp reasons, and margin deltas.
* Apply mode is idempotent and writes audit rows including actor and timestamp.
* Guard against applying if resulting margin falls outside min/max; flag items requiring manual review.

## Dependencies

* ACL: restrict simulate/apply to authorized admins.
* Audit logging facility for pricing changes.

## Open questions (please confirm)

## Decisions

* Rules are global in v1.
* Tax handling: LogicBoxes applies taxes upstream; values received include taxes.
* Rollback/versioning: not in initial scope.
