# SLA / Health Pings — User Stories

1. As an operations engineer, I want hourly health checks for LB API and panel SSO so outages are detected quickly.
   - Acceptance: `zeeway_health_check` cron runs and writes to `mod_zw_health_checks` with status and latency.

2. As an admin, I want configurable thresholds (ok/warn/fail) so alerting can be tuned to reduce noise.
   - Acceptance: Threshold values are editable and used by the alerting logic.

3. As a product manager, I want the system to create tickets or webhooks on repeated failures so incidents surface to the team.
   - Acceptance: Repeated fails generate a ticket and optional webhook notifications.

Additional acceptance criteria (aligned to decisions):

- Escalation policy configurable: tests must show that N consecutive fails within M minutes triggers the alert pipeline.
- Maintenance windows: when a maintenance window is active, alerts are suppressed and no tickets are opened; the system auto-expires the window after the configured duration.
- Probe frequency: initial HTTP probes run hourly by default; additional logic respects maintenance windows and backoff on failures.

4. As a stakeholder, I want a 14-day sparkline in the admin dashboard to visually monitor service stability.
   - Acceptance: Sparkline renders from recent `mod_zw_health_checks` data.
