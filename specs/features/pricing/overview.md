# Margin Guardrails - Overview

Short description: Enforce configurable margin guardrails for prices derived from cost. Supports simulation and apply modes to update WHMCS `tblpricing` and audit changes.

Key behaviors:

- Calculate candidate price from cost and target margin percentage.
- Apply rounding rules and clamp to floor/ceiling prices.
- Offer simulation mode with a diff report and an apply mode that updates `tblpricing` and logs changes to an audit table.
- Expose a UI panel for rules, and simulate/apply actions.

Decisions:

- Rules are global in v1.
- Taxes are handled by LogicBoxes upstream; prices received include taxes.

Acceptance criteria (summary):

- Simulation produces a diff without modifying `tblpricing` and flags any items outside min/max margins.
- Apply updates `tblpricing` and writes audit rows with actor, timestamp, old/new price.
