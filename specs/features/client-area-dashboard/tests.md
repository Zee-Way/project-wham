# Client Area Dashboard - Tests

Happy path:

- Dashboard card shows connected status for services with a valid `mod_zw_wp_connections` record.
- SSO link opens the correct control panel for the service.

Edge cases:

- Revoked tokens should show `needs_auth` and present clear re-connect instructions.

Additional acceptance criteria (aligned to decisions):

- WordPress validation: connect flow must verify the target site is WordPress (e.g., check /wp-json or known WP endpoint) before creating connection records; tests should mock a non-WP response and assert failure.
- Probe schedule: after purchase/upgrade, probes wait 1 hour before probing; tests should confirm the probe job respects this delay.
- Failed SSO: tests must assert a failed SSO attempt causes a support ticket to be created with service context and error details.
