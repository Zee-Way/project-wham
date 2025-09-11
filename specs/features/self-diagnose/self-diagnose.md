# Self-Diagnose Button

Client area button "Run Quick Health Check"

Checks: DNS (A/AAAA, NS, TTL), HTTP status, TLS expiry, plan quotas, expiry date, invoices, backups

Output report JSON + rendered card

"Share with support" → ticket pre-filled with report

## Purpose

* Empower clients to self-check common issues and reduce support tickets.

## Scope

* On-demand check from client area; returns JSON and renders a summary card.
* Includes a “Share with support” flow to prefill a support ticket with the report attached.

## Behaviors

* Rate-limit per service to avoid abuse; cache last check and show timestamp.
* Highlight critical/warn findings with guidance or links to actions (renew, enable backups, connect WP).
* Respect feature flags (e.g., WP checks only when connected).
* Persist only state changes (success ↔ fail) to a module log table for support visibility.

## Dependencies

* Client Area Dashboard for trigger and display.
* Backups and WP Connection integrations for relevant checks.

## Open questions (please confirm)

## Recommendations (for review)

* SLA/Timeouts: Aim for end-to-end < 3s p95; per-probe timeouts 1.0s DNS, 1.5s HTTP/TLS, 1.5s WP checks; short-circuit on timeouts and report partial results.
