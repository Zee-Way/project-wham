# Snippets - API

Operations (conceptual):

- `GET /snippets` — list snippets with metadata (id, slug, label, enabled)
- `POST /snippets` — create/update snippet (requires edit permission)
- `POST /snippets/preview` — render snippet with provided token values for preview

Integration points:

- Ticket UI: provide an endpoint to fetch snippets for insertion into the reply toolbar.
- Webhook: emit `snippet.used` events when snippets are inserted by agents for analytics.

Security:

- Editing and viewing of snippets must be permission-gated (`zeeway.editSnippets`, `zeeway.useSnippets`).

Acceptance and behavior:

- `POST /snippets/preview` must not persist changes and must validate tokens; unknown tokens are returned in the response as unresolved.
- Insertion actions emit `snippet.used` events for analytics.
- Permission checks are enforced server-side for all snippet operations.
