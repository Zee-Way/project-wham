# Features

This file indexes feature-level spec pages. Each feature's canonical starting file is `./specs/features/{feature}/README.md`.

Features (canonical README files):

- `features/client-area-dashboard/README.md` — Client dashboard, SSO, backup status, upgrade flows
- `features/self-diagnose/README.md` — Client self-diagnose flow and report
- `features/accounts/README.md` — Admin LB account management
- `features/pricing/README.md` — Margin guardrails, simulation, application
- `features/backups/README.md` — Backups detection & cross-sell
- `features/health/README.md` — Health checks and SLA monitoring
- `features/snippets/README.md` — Smart snippets templates and insertion
- `features/secrets/README.md` — Secrets vaulting and rotation
- `features/settings/README.md` — Global settings and flags
- `features/acl/README.md` — Admin ACL keys and roles
- `features/catalog/README.md` — Service catalog sync and dynamic plan selection
- `features/licensing/README.md` — IP-based per-service licensing

Third-party integrations are stored under `./specs/integrations` (e.g., `integrations/wp_connection.md`). LogicBoxes integration now spans multiple services (WordPress Hosting implemented; Dedicated, VPS, Domains on roadmap).

Placeholders (v1.5 targets):

- Compute (Dedicated/VPS) client/admin actions: reboot, power on/off, console, resize, rescue, reinstall — placeholders in admin UI (“Coming Soon”).
- Domains management: prefer WHMCS Registrar semantics; native actions via WHMCS UI with white‑label surfaces — placeholders in admin UI (“Coming Soon”).

If you add a new feature folder, add its `README.md` here so it's discoverable.
