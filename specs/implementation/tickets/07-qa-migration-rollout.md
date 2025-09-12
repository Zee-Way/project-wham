# Phase 7: QA, Migration, and Rollout — Implementation Tickets

## T7.1: Unit & Integration Tests

**Priority**: High  
**Estimate**: 3-4 days  
**Dependencies**: T1.1–T6.2

### T7.1 Description

Add unit tests for DAL/services and integration tests for WP lifecycle routing via parent.

### T7.1 Acceptance Criteria

- [ ] DAL unit tests cover models and repositories
- [ ] Integration tests validate Create/Suspend/Unsuspend/Terminate for WP

---

## T7.2: Migrations & Upgrade

**Priority**: High  
**Estimate**: 1-2 days  
**Dependencies**: T1.1

### T7.2 Description

Validate migrations/rollbacks, backups, and product mapping tool; ensure zero regression for existing WP products.

### T7.2 Acceptance Criteria

- [ ] Migrations are idempotent and reversible
- [ ] Existing WP products unaffected after upgrade
- [ ] Legacy mapping tool behaves as documented

---

## T7.3: Feature Flags & Docs

**Priority**: Medium  
**Estimate**: 1 day  
**Dependencies**: T2–T6

### T7.3 Description

Add feature flags for catalog mapping; write operator docs and admin training materials.

### T7.3 Acceptance Criteria

- [ ] Feature flag toggles catalog mapping for new products
- [ ] Admin docs and runbooks published
