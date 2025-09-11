# QA / Acceptance Criteria & Timeline

Acceptance criteria:

- Margin updates keep actual margin within guardrails
- Backups cross-sell visible when missing, hidden when enabled
- Health pings trigger alerts on repeat failures
- Self-diagnose outputs correct DNS/TLS/expiry data
- Snippets insert correctly resolved text into tickets
- Secrets rotation reminders fire; plaintext never stored
- WP connection flows (Application Password + Connector plugin) work
- Metrics updated and visible in admin/client UI

Implementation timeline (summary):

- Phase 1 (1-2 weeks): Security & Data Integrity
- Phase 2 (2-3 weeks): API Integration
- Phase 3 (2-3 weeks): Core Features
- Phase 4 (1-2 weeks): Optimization & Polish

Priority tasks and risks are listed in the main `TECHNICAL_SPEC.md` and reflected in these split files.
