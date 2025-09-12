# Client Area Dashboard

Client-facing dashboard for LogicBoxes-backed services with SSO to the control panel, key service details (DNS, renewals), and upgrade flows. When WordPress Connection is enabled, the dashboard surfaces WP health info and connection state. The dashboard is white‑label and never references LogicBoxes.

## Purpose

* Provide a concise, actionable overview for clients to manage their service.
* Reduce support load by surfacing health signals and direct CTAs (connect, renew, upgrade). Keep the dashboard service-focused (no billing metrics).

## Scope

* SSO to the hosting/control panel for the active service (where applicable).
* Renewal and upgrade CTAs with current renewal date.
* DNS or service essentials (domain, nameservers) where applicable.
* Optional WordPress Connection section when enabled (WordPress Hosting only).

## WordPress Connection (optional)

* WordPress Connection card (Connected / Not Connected).
* Connect flow: client provides Application Password or installs Connector Plugin with one-time key.
* Health summary card shows core version, updates pending, backups status, TLS expiry, uptime.
* Integrated with Self-diagnose → adds WP metrics into report.

## Behaviors

* Hide or disable WordPress-related UI when the feature flag is off or the service is non-WP. Only allow adding WordPress sites; implement a check to verify the site is WordPress before connecting.
* For non-WP services (Dedicated, VPS, Domains), surface service-appropriate actions (e.g., reboot/power for compute; DNS/renewals for domains) directly in WHMCS; no mandatory redirect to provider. For v1, display placeholders with "Coming Soon" for compute and domain actions; target implementation in v1.5.
* SSO link is context-aware and targets the correct service instance.
* Health summary reflects the most recent cached data and shows last-checked timestamp.
* On failed SSO attempts, automatically open a support ticket.

## Dependencies

* Panel SSO capability from provisioning module.
* WordPress Connection integration (if enabled).
* Backups Awareness for backup status display.
* Self-Diagnose for on-demand check.

## Decisions

* Service-focused dashboard; no billing metrics.
* Restrict to WordPress connections and validate target is WordPress.
* Failed SSO attempts open a support ticket automatically.
