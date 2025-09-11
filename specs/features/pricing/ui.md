# Pricing - UI

UI Components:

- Pricing admin panel (module area)
  - Rules list and editor (create/edit target_margin_pct, rounding, floor/ceil)
  - Simulation controls: select scope, run simulation, view diff report (tabular)
  - Apply controls: select changes to apply, confirm dialog, display audit ID after apply

UX notes:

- Diff report should highlight percent delta and provide filters (by account, product, magnitude).
- Keep simulation and apply actions separate and clearly signposted.

Integration notes:

- Use existing WHMCS admin styling; add small JS to present modal previews and handle bulk selection.
