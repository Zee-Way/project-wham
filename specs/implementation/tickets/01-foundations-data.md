# Phase 1: Foundations & Data — DEPRECATED

This ticket has been superseded by the revised plan that extends existing LogicBoxes infrastructure instead of recreating it.

Please use: `specs/implementation/tickets/01-foundations-data-REVISED.md`

- Keeps: new tables `mod_zw_licenses`, `mod_zw_service_catalog`
- Extends: existing `mod_zw_lb_accounts` (adds `service_types` JSON)
- Adds: `mod_zw_service_defaults` mapping table
- Migrates: existing default account to WordPress service type
