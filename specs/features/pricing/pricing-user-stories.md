# Pricing — User Stories

1. As a product manager, I want to simulate applying margin rules across plans so I can review the proposed pricing changes before they go live.
   - Acceptance: Simulation produces a diff report showing old vs candidate prices, rounding applied, and any clamped values.

2. As an admin, I want to apply approved price updates in a single operation so the system updates `tblpricing` and records an audit trail.
   - Acceptance: Apply mode updates `tblpricing`, writes an audit row for each changed price, and returns success/failure per item.

3. As an operator, I want to configure global rounding and floor/ceiling rules so the automated pricing respects business constraints.
   - Acceptance: UI saves rules; simulation and apply honor configured rounding and floors/ceilings.

4. As an auditor, I want to view historical pricing changes so I can investigate who applied changes and when.
   - Acceptance: Audit table rows include actor, timestamp, old_price, new_price, and change_reason.

5. As a finance analyst, I want CSV-export of simulated changes so I can run further analysis in spreadsheets.
   - Acceptance: Simulation includes an export option producing a CSV with old_price, candidate_price, rounding, and reason columns.
