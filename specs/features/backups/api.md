# Backups - API

Conceptual endpoints:


Acceptance and behavior:

* `GET /backups/status/{service_id}` returns cached status; if the record is stale and an admin requests refresh, the endpoint may trigger a background probe and return current cached state.
* `POST /backups/refresh` is admin-only and will schedule an immediate probe (subject to backoff rate-limiting). Responses include probe job id and expected completion ETA.
