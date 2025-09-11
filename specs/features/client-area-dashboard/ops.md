# Client Area Dashboard - Operations

Operational notes:

- Health data is produced by `zeeway_wp_probe` cron; ensure caching to avoid expensive per-page probes.
- Retry/backoff: connection probes should be rate-limited and respect site timeouts.
