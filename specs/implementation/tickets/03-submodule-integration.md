# Phase 3: Sub-module Integration — Implementation Tickets

## T3.1: Service Type Registry & Routing

**Priority**: High  
**Estimate**: 2 days  
**Dependencies**: T1.2

### T3.1 Description

Introduce a lightweight service type registry and route lifecycle calls (Create/Suspend/Unsuspend/Terminate/Change) through the parent to the correct adapter.

### T3.1 Tasks

- [ ] Define service types: `wp`, `dedicated`, `vps`, `domain`
- [ ] Add registry lookup (service type → adapter class)
- [ ] Update hooks to read product config and route via registry
- [ ] Ensure idempotent and white-label error handling

### T3.1 Acceptance Criteria

- [ ] All lifecycle hooks route via parent → adapter
- [ ] Existing WP flows remain fully functional
- [ ] Errors to clients are white-labeled; admins get diagnostics

---

## T3.2: Product Module Config — Catalog Mapping

**Priority**: High  
**Estimate**: 2-3 days  
**Dependencies**: T1.1, T1.2

### T3.2 Description

Move Product Module config to select service type + catalog plan (read-only attributes), preserving legacy WP configs.

### T3.2 Tasks

- [ ] Update product config UI to select service type + plan from catalog
- [ ] Display read-only attributes from cached catalog
- [ ] Preserve legacy WP fields; add deprecation notice when used
- [ ] Add product-level account override using existing accounts

### T3.2 Acceptance Criteria

- [ ] New products can be configured via catalog mapping
- [ ] Legacy WP products still work; admins are informed of new flow
- [ ] Account override uses existing `mod_zw_lb_accounts`

---

## T3.3: Placeholders for Dedicated/VPS/Domain (v1.5)

**Priority**: Medium  
**Estimate**: 1 day  
**Dependencies**: T3.1

### T3.3 Description

Add admin UI placeholders (“Coming Soon”) for Dedicated, VPS, Domain actions without enabling flows.

### T3.3 Acceptance Criteria

- [ ] Placeholders visible in admin with correct copy
- [ ] No customer-visible changes or enabled flows
