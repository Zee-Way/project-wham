# Backups Awareness

Awareness about site backups helps increase customer safety and drives cross-sell opportunities.

## Purpose

* Inform clients about their current backup protection status.
* Encourage adoption of backups where missing via clear CTAs.

## Scope

* Detect whether a service has an active backup product (CodeGuard or native provider backups).
* Surface backup status in the client dashboard with a clear CTA to enable protection when absent.
* Keep a cached status for each service to avoid costly probes and support reporting decisions.

## Behaviors

* Weekly probe (cron) updates cached status: provider, last_snapshot_at, last_checked_at.
* Cross-sell CTA appears only when status indicates no protection.
* Admin service view shows provider and last snapshot details when available.

## Dependencies

* Client Area Dashboard for display.
* Provider APIs or internal flags indicating backup subscription state (initially CodeGuard, using reseller credentials).

## Decisions

* Providers: Focus on CodeGuard initially.
* Auth model: Reuse reseller credentials.
* Probe schedule: After purchase/upgrade, wait 1 hour before first probe; then probe every 2 hours.
