# Overview

Zee-Way Web Host Addon Management (Zee-Way WHAM) is the parent WHMCS addon that powers multiple LogicBoxes-backed services under a single, white‑label experience.

Initial service: WordPress Hosting (already implemented). Roadmap services: Dedicated Servers, Cloud VPS, and Domain Registration. All services share a common foundation for catalog/plan sync, provisioning, health monitoring, client-area controls, and licensing.

Guiding principles

- White-label at all times. Never disclose LogicBoxes brand in client- or admin-facing copy. Use the Company Name from WHMCS General Settings where branding is needed.
- Parent/child model. Parent addon (Zee-Way WHAM) hosts shared UI and features; each service is a sub-module prefixed with “ZWWAM” (e.g., ZWWAM WordPress Hosting).
- Admin control. Pull the LogicBoxes product catalog and allow admins to choose which services/plans are sellable in WHMCS.
- Native client controls. Expose service management actions directly inside WHMCS (no mandatory redirects). SSO may exist as an optional, white‑label convenience.
- Lifecycle parity. Create/Suspend/Unsuspend/Terminate/Change actions in WHMCS must execute against LogicBoxes.

High-level capabilities (parent):

- Service catalog & plan synchronization (multi-service)
- Dynamic plan selector in WHMCS Product Module settings (read-only attributes displayed)
- Health dashboard across all services with drill-down by client and service instance
- Pricing guardrails and cost cache per plan
- Secrets, ACLs, diagnostics, and backups awareness
- Per-service IP-based licensing enforcement

WordPress Hosting (current):

- Provisioning and lifecycle management
- Client area dashboard with optional WordPress Connection metrics
- Import existing orders, price sync, and multi-account support

Roadmap services (spec scaffolding included): Dedicated Servers, Cloud VPS, Domain Registration.
