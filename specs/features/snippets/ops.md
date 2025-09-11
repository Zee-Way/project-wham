# Snippets - Operations

Storage and backups:

- Snippets are stored in `mod_zw_snippets`. Backups of snippet templates are handled by the site's regular DB backups.

Permissions and auditing:

- Editing snippets requires `zeeway.editSnippets`. Use audit logging for snippet changes (who edited, what changed, when).

Performance:

- Snippet fetch endpoints should be cached for admin sessions to avoid DB load during ticket handling. Cache invalidation occurs on snippet edit.
