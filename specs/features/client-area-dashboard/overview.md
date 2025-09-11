# Client Area Dashboard - Overview

Short: Client-facing dashboard card and SSO entry points for WordPress hosting services.

When WordPress Connection is enabled, surface a compact health summary (core version, TLS expiry, backups status, updates) and an SSO link to the control panel.

The dashboard should prioritize clear CTAs for connect, renew, and upgrade flows.

Decisions:

- Service-focused only (no billing metrics in v1).
- Only WordPress connections allowed; verify site is WordPress before connecting.
- Failed SSO attempts open a support ticket automatically.

Acceptance criteria (summary):

- Non-WP sites are not connectable to WP features; a validation error is shown.
- Failed SSO attempt results in a support ticket with context of the service and error.
