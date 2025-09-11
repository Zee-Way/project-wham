# Health - Overview

System health and SLA monitoring via periodic probes. Types include API, panel SSO and optional WordPress probes when integrated.

Purpose: surface latency, failure rates and trends and trigger alerts or incidents on repeated failures.

Decisions:

- Escalation policy is configurable (N fails in M minutes).
- Maintenance windows supported (start + duration), auto-expire after duration.
- Initial probe type: HTTP; additional probes can be added later.

Acceptance criteria (summary):

- During an active maintenance window, alerts are suppressed.
- When failures exceed the configured threshold, a ticket/webhook alert is generated.
