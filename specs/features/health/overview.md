# Health - Overview

System health and SLA monitoring via periodic probes across all supported services. Types include API, panel SSO, compute reachability for Dedicated/VPS, domain status checks, and optional WordPress probes when integrated.

Purpose: surface latency, failure rates and trends and trigger alerts or incidents on repeated failures. Health is visible in both the admin dashboard (aggregate with filters) and client area (per-service card).

Decisions:

- Escalation policy is configurable (N fails in M minutes).
- Maintenance windows supported (start + duration), auto-expire after duration.
- Initial probe type: HTTP; additional probes can be added later (compute power/reachability, domain expiry/DNS, WP metrics).

Acceptance criteria (summary):

- During an active maintenance window, alerts are suppressed.
- When failures exceed the configured threshold, a ticket/webhook alert is generated.
