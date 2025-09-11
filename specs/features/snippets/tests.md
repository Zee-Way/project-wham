# Snippets - Tests

Happy path:

- Creating a snippet with tokens and previewing should render expected output for example token values.
- Inserting a snippet into a ticket reply should replace tokens with correct values from the selected service/client.

Edge cases:

- Unknown tokens should remain clearly marked in preview and insertion to avoid sending malformed messages.
- Large snippets (over 10k chars) should be handled gracefully with editor warnings.

Decisions and acceptance criteria:

- v1 supports token replacement only (no conditional logic). Tests should ensure unresolved tokens are highlighted.
- Max expansion: when inserting a snippet, resolved content larger than 5,000 chars shows a warning and allows copy-to-clipboard or truncation per user choice.
