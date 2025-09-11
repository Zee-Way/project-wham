# Client Area Dashboard - API

Endpoints (conceptual):

- `GET /client/dashboard/{service_id}` — returns dashboard card data including connection state and metrics.
- `POST /client/connect` — start connect flow (issue connector key or record app-pass info).

The API surface is internal to WHMCS module routes and permissioned by client session.
