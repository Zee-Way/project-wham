# Backups Awareness — User Stories

1. As a client, I want the dashboard to show if backups are enabled for my site so I can decide whether to purchase protection.
   - Acceptance: Backup status shows provider (CodeGuard/native) and a CTA to enable backups if missing.

2. As an admin, I want automated weekly probes that update backup status so the UI reflects the provider's actual state.
   - Acceptance: `mod_zw_backups_status` entries are updated weekly with last_checked_at and provider.

3. As a sales agent, I want cross-sell prompts for services without backups so I can convert users to paid protection.
   - Acceptance: Client-area CTA surfaces a purchase path and tracks clicks for analytics.

4. As a support agent, I want to view backup details (last snapshot, provider) in the service view so I can advise customers.
   - Acceptance: Service detail page surfaces provider, last_snapshot_at, and details.

Decisions and acceptance criteria (aligned to choices):

- Provider: CodeGuard is the initial supported provider.
- Auth model: reuse reseller credentials; tests assert that probes succeed when reseller creds are valid and fail otherwise.
- Probe schedule: after purchase/upgrade, wait 1 hour before first probe; subsequent probes run every 2 hours. Acceptance: probe scheduler respects the 1-hour delay and 2-hour cadence.
