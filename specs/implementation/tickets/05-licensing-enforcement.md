# Phase 5: Licensing Enforcement — Implementation Tickets

## T5.1: Licensing Model & Storage

**Priority**: Critical  
**Estimate**: 2 days  
**Dependencies**: T1.1

### T5.1 Description

Add `License` model and storage (`mod_zw_licenses`) to track expected license codes per service, bound IP, status, and validation timestamps. This table records results of Zee‑Way's IP-based license check rather than storing admin-entered license keys.

### T5.1 Acceptance Criteria

- [ ] Records track expected `license_code` per service, bound IP, last/next validation timestamps, grace expiry, and failure counts
- [ ] No workflow exists for entering third-party license keys; system validates entitlement by querying Zee‑Way

---

## T5.2: LicensingService Extensions

**Priority**: Critical  
**Estimate**: 2-3 days  
**Dependencies**: T5.1

### T5.2 Description

Extend `LicensingService` to enforce per-service IP-bound licensing with 72h grace and manual validation.

### T5.2 Tasks

- [ ] Implement `assert(serviceType)` returning allowed/grace/blocked
- [ ] Add scheduled background validation (24h for valid, 1h for grace/invalid) and admin manual "Check Now" action
- [ ] Store validation response, compute next check and grace expiry, and log responses for debugging

### T5.2 Acceptance Criteria

- [ ] Unlicensed services cannot provision/execute sensitive actions (admin-visible errors)
- [ ] Grace behavior matches 72h rule and is visible in the admin UI
- [ ] Admin UI shows clear status, last validation response, next steps, and a "Check Now" action
