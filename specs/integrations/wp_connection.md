# WordPress Connection Integration

Clients can connect their WordPress sites via Application Password or a Connector Plugin. The addon will surface metrics in both client and admin areas.

Key behaviors:

- No plaintext passwords stored; tokens encrypted in SafeStorage
- Probe cron `zeeway_wp_probe` polls connected sites and updates `mod_zw_wp_metrics`
- Revocation: 401s mark status `needs_auth` or `revoked`
- Self-diagnose includes WP metrics when available
