# Settings - API

Settings endpoints and validation helpers (admin-only). Example operations:

- `GET /settings` — fetch module settings
- `POST /settings` — update settings with validation
- `POST /settings/test-connection` — test API credentials

Acceptance and behavior:

- `POST /settings` supports a `mode` flag: `draft` or `apply`. Draft changes are saved but not activated until `apply` is called; applying requires the `Manage settings` permission and writes an audit row.
- Settings are global in v1; per-tenant scoping is out of scope for initial release.
