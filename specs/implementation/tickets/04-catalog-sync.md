# Phase 4: Catalog & Pricing Sync — Implementation Tickets

## T4.1: CatalogService & API Integration

**Priority**: Critical  
**Estimate**: 3-4 days  
**Dependencies**: T1.1, T1.2

### T4.1 Description

Create `CatalogService` leveraging existing `LogicBoxes` API client to fetch and cache service catalogs and pricing.

### T4.1 Tasks

- [ ] Implement fetch for service catalogs by service type
- [ ] Parse and normalize attributes and pricing
- [ ] Cache to `mod_zw_service_catalog` with per-account uniqueness
- [ ] Respect rate limiting via existing client

### T4.1 Acceptance Criteria

- [ ] Catalog cache reflects provider data accurately
- [ ] Attributes and pricing normalized per service type
- [ ] API calls respect rate limits and error handling patterns

---

## T4.2: Cron & Manual Refresh

**Priority**: High  
**Estimate**: 1-2 days  
**Dependencies**: T4.1

### T4.2 Description

Add `zeeway_catalog_sync` cron (default every 6h) and admin manual refresh with server-side 5-minute guard.

### T4.2 Tasks

- [ ] Add cron entry and scheduling
- [ ] Implement last-sync tracking and guard enforcement
- [ ] Add admin “Refresh Catalog” action with progress/status

### T4.2 Acceptance Criteria

- [ ] Cron runs on schedule and updates cache
- [ ] Manual refresh is blocked if <5 minutes since last sync
- [ ] Admin sees last sync time and status
