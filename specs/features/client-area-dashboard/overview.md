# Client Area Dashboard - Overview

Short: Client-facing dashboard cards and SSO entry points for LogicBoxes-backed services (white‑label).

When WordPress Connection is enabled, surface a compact WP health summary (core version, TLS expiry, backups status, updates). For compute and domain services, show context-appropriate health/actions (e.g., power/reboot, reachability, domain expiry/DNS) and an SSO link where applicable.

The dashboard should prioritize clear CTAs for connect, renew, and upgrade flows.

Decisions:

- Service-focused only (no billing metrics in v1).
- Only WordPress connections allowed; verify site is WordPress before connecting.
- Failed SSO attempts open a support ticket automatically.
- UI must remain fully white‑label; use WHMCS Company Name for branding.

Acceptance criteria (summary):

- Non-WP sites are not connectable to WP features; a validation error is shown.
- Failed SSO attempt results in a support ticket with context of the service and error.
- For supported non-WP services, client can perform common actions (reboot, power, renew, DNS) directly from the dashboard.
