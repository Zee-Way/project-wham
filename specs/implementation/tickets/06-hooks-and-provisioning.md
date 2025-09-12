# Phase 6: Hooks & Provisioning Harmonization — Implementation Tickets

## T6.1: Hook Routing via Parent → Adapter

**Priority**: High  
**Estimate**: 2 days  
**Dependencies**: T3.1

### T6.1 Description

Update hooks to route based on product service type through the parent to the correct adapter with consistent method contracts.

### T6.1 Tasks

- [ ] Read service type from product config
- [ ] Route Create/Suspend/Unsuspend/Terminate/ChangePackage/ChangePassword
- [ ] Normalize error handling (white-label to client; diagnostics to logs)

### T6.1 Acceptance Criteria

- [ ] WP lifecycle operates identically via new routing
- [ ] Errors are white-labeled for clients
- [ ] Admin/logs contain actionable diagnostics

---

## T6.2: Idempotency & Auditing

**Priority**: Medium  
**Estimate**: 1-2 days  
**Dependencies**: T6.1

### T6.2 Description

Ensure all lifecycle handlers are idempotent and audit important transitions.

### T6.2 Acceptance Criteria

- [ ] Re-entrant calls do not duplicate actions
- [ ] Audit includes who/when/what with relevant IDs
