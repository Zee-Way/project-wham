# Crons & Provisioning

Cron jobs (recommended schedule):

`zeeway_price_sync` — nightly 02:00
`zeeway_backups_probe` — weekly Sun 03:00
`zeeway_health_check` — hourly (staggered)
`zeeway_secret_rotation_reminder` — daily 09:00
`zeeway_wp_probe` — hourly/daily site polling
`zeeway_catalog_sync` — every 6 hours (service plans and costs); manual sync allowed; minimum interval 5 minutes

Provisioning functions:

CreateAccount, SuspendAccount, UnsuspendAccount, TerminateAccount, ChangePackage, ChangePassword
Import existing orders, upgrade/downgrade flows, multi-account routing

Related: see `specs/system/provisioning_module.md` for the WHMCS provisioning module contract (parent + service adapters under `./servers/*`).
