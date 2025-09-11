# SLA / Health Pings

Monitor critical dependencies and surface availability/latency trends with alerting. Probes include the LB API and the panel SSO, with optional extensions.

## Purpose

* Detect outages and performance degradations quickly.
* Provide an at-a-glance historical trend (sparkline) for stakeholders.
* Trigger actionable alerts via tickets/email/webhooks on repeated failures.

## Scope

* Probes:
  * lb_api: test LB API auth + sample call
  * panel_sso: request/validate SSO token
* Thresholds: ok <800ms, warn 800–2000ms, fail >2000ms or 4xx/5xx
* Alerts: create ticket + email + optional webhook
* Cron: hourly health_check
* UI: sparkline widget of last 14 days

## Behaviors

* Each probe records status (ok/warn/fail), latency, and timestamp into `mod_zw_health_checks`.
* Repeated failures within a configurable window escalate to an alert (ticket/webhook). Escalation policy is configurable (N fails within M minutes).
* Thresholds are configurable in settings and applied uniformly.

## Dependencies

* Settings to configure thresholds and notification channels.
* Ticketing / webhook integration for alerts.
* Maintenance windows: configurable start time and duration; suppress alerts during active window and auto-expire when duration elapses.

## Decisions

* Escalation: policy is configurable.
* Maintenance windows: supported (start time + duration) with auto-expiry.
* Initial probes: HTTP first; add others later.
