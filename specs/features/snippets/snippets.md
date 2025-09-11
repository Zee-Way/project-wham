# Smart Snippets

* Admin-managed templates with tokens:

  * `{client_name}`, `{service_id}`, `{plan_name}`, `{plan_limits}`, `{renewal_date}`, `{domain}`, `{nameservers}`, `{panel_login_link}`, `{backup_status}`, `{core_version}`, `{updates_plugins}`, `{php_version}`, `{vuln_summary}`
* Ticket reply toolbar injection
* Modal preview & insert

## Purpose

* Speed up consistent, accurate support responses with dynamic, data-driven snippets.

## Scope

* CRUD for snippets and categories; tokenized content with preview.
* Insert into ticket replies via toolbar; keyboard search.
* Token dictionary documented per feature (service, billing, WP, health).

## Behaviors

* Tokens resolve against the active client/service context; unresolved tokens are highlighted before insert.
* Role-based visibility: certain snippets can be restricted to roles.
* Change history for snippets (who edited, when), with optional restore.

## Dependencies

* ACL: Manage snippets permission.
* Data providers for token values (service, pricing, health, WP).

## Decisions

* v1 scope: token replacement only, no conditional logic.
* Localization/per-language variants: not in initial scope.

## Recommendations (for review)

* Max expansion length: cap to 5,000 characters on insert; show a warning and allow copy-to-clipboard if longer.
