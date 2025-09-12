# Licensing (IP-based)

Per-service licensing for Zee‑Way WHAM sub-modules. Each service (WordPress Hosting, Dedicated Servers, Cloud VPS, Domain Registration) requires a valid license bound to the WHMCS server's public egress IP. The parent module name is “Zee‑Way Web Host Addon Management”; child modules use the prefix “ZWWAM”.

## Purpose

- Enforce commercial licensing per service to enable/disable features based on entitlement.
- Bind licenses to IP(s) to deter unauthorized use.
- Provide transparent admin UX for license status and remediation.

## Scope

- Licensing check service in parent addon; child modules query parent for entitlement per service type.
- IP binding: WHMCS server public egress IP; licenses are per service and per IP (each host IP must have licenses for the enabled services).
- Grace window: 72 hours on validation failures; local cached validation results with periodic revalidation.
- Admin UI: view per-service license status, bound IP, last/next check and a manual "Check Now" action that triggers a validation request to Zee‑Way.
- Hooks: licensing enforcement prevents provision/management actions for unlicensed services (admin-visible errors). Client area displays graceful messaging and support contact guidance when features are unavailable.

## Data Model

- `mod_zw_licenses`
  - id, service_type (enum: wp, dedicated, vps, domain, shared), license_code (string, expected code for the service, e.g. `ZW-WHAM`, `ZW-WORDPRESS`), bound_ip (string), status (valid, grace, invalid),
    last_validated_at (datetime), next_check_at (datetime), grace_expires_at (datetime), validation_failures (int), last_validation_response (text)

Note: the system does **not** store or accept third-party license keys. Instead, it validates entitlement by querying Zee‑Way's licensing endpoint and checking for presence of expected license codes in the response for the server's IP.

## Behaviors

- On admin "Check Now", or during scheduled validation, query Zee‑Way's licensing endpoint using the server's egress IP. Store the returned response and compute `next_check_at` / `grace_expires_at` accordingly.
- Background validator runs on the schedule in the cron (valid license checks every 24h; grace/invalid rechecks every hour); enters grace mode (72h) on transient failures; invalidates on explicit revocation.
- Child modules call `Licensing::assert(service_type)` before sensitive operations; throw admin-visible error if unlicensed. Client area actions should remain graceful: surface a friendly notice and a "Contact support" CTA rather than raw errors.
- White‑label: license messages use Zee‑Way branding only; never mention LogicBoxes.

## Validation Endpoint

- `POST https://www.zee-way.com/licensecheck.php`
  - Request: `ip=<server-ip>` (form-encoded) or JSON payload containing the server's public IP and optional diagnostics fields.
  - Response: JSON object that includes a `licenses` array listing license codes valid for the requester's IP. Example:

```json
{
  "licenses": ["ZW-WHAM","ZW-WORDPRESS"],
  "ip": "203.0.113.1",
  "status": "ok"
}
```

The system checks for presence of expected license codes (for example: `ZW-WHAM`, `ZW-WORDPRESS`, `ZW-DEDICATED`, `ZW-VPS`, `ZW-SHARED`, `ZW-DOMAIN`) and updates local status accordingly.

## UI

- Licensing tab under parent addon: per-service status cards showing expected license code, bound IP, last validation time, next scheduled check, grace countdown (if applicable), last validation response, and a "Check Now" button to force immediate validation.
- Inline warnings in Product Module settings when a service is unlicensed; client area shows friendly remediation text and a "Contact support" action.

## Permissions

- `zeeway.manageLicenses` — trigger manual validation, run tests, and resolve license issues
- `zeeway.viewLicenses` — view status and validation history

## Acceptance Criteria

- Each service requires a valid license (as reported by Zee‑Way for the server IP) to provision or execute sensitive management actions.
- Licensing is IP-based; admin UI shows bound IP, last validation response, and validation timestamps.
- Validation uses Zee‑Way's endpoint which returns license codes for the requester's IP; the system does not accept raw license keys entered by admins.
- Unlicensed state blocks provisioning/management actions with clear, white‑label remediation messaging and admin guidance.
