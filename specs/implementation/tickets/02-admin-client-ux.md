# Phase 2: Parent Admin & Client UX — Implementation Tickets

## T2.1: Admin Dashboard & Navigation

**Priority**: High  
**Estimate**: 4-5 days  
**Dependencies**: T1.3

### T2.1 Description

Create the main admin dashboard for the parent module with health rollup, navigation, and quick actions.

### T2.1 Tasks

- [ ] Design and implement main dashboard layout
- [ ] Add health status rollup from all services
- [ ] Create navigation menu with proper ACL integration
- [ ] Add quick action buttons for common tasks
- [ ] Implement recent incidents/alerts display
- [ ] Add contextual help and documentation links

### T2.1 Acceptance Criteria

- [ ] Dashboard loads within 2 seconds with cached data
- [ ] Health rollup accurately reflects all service statuses
- [ ] Navigation respects user permissions
- [ ] Quick actions are properly secured and functional
- [ ] Responsive design works on tablets and desktops
- [ ] Accessibility standards (WCAG 2.1 AA) are met

### T2.1 Files to Create/Modify

- `addons/zeeway/admin/dashboard.php`
- `addons/zeeway/lib/Controllers/Admin/DashboardController.php`
- `addons/zeeway/templates/admin/dashboard/index.tpl`
- `addons/zeeway/assets/css/admin-dashboard.css`
- `addons/zeeway/assets/js/admin-dashboard.js`

---

## T2.2: Catalog Management Interface

**Priority**: Critical  
**Estimate**: 5-6 days  
**Dependencies**: T1.1, T1.2

### T2.2 Description

Build the admin interface for managing service catalogs, enabling/disabling plans, and manual refresh functionality.

### T2.2 Tasks

- [ ] Create catalog listing page with service type filtering
- [ ] Implement plan enable/disable toggles with bulk actions
- [ ] Add manual refresh with 5-minute minimum interval enforcement
- [ ] Display rich plan attributes in expandable rows
- [ ] Add search and sorting functionality
- [ ] Implement catalog sync status and progress indicators

### T2.2 Acceptance Criteria

- [ ] Catalog displays all services with accurate plan details
- [ ] Enable/disable actions update immediately with optimistic UI
- [ ] Manual refresh is blocked when <5 minutes since last sync
- [ ] Plan attributes display correctly for all service types
- [ ] Bulk operations handle large catalogs efficiently
- [ ] Sync progress is visible and accurate

### T2.2 Files to Create/Modify

- `addons/zeeway/admin/catalog.php`
- `addons/zeeway/lib/Controllers/Admin/CatalogController.php`
- `addons/zeeway/templates/admin/catalog/index.tpl`
- `addons/zeeway/templates/admin/catalog/plan-details.tpl`
- `addons/zeeway/assets/css/admin-catalog.css`
- `addons/zeeway/assets/js/admin-catalog.js`

---

## T2.3: Licensing Management Interface

**Priority**: Critical  
**Estimate**: 4-5 days  
**Dependencies**: T1.2, T1.3

### T2.3 Description

Create admin interface for managing per-service licenses with IP binding, validation, and grace period tracking.

### T2.3 Tasks

- [ ] Build license management page with per-service sections
- [ ] Implement license key entry with encryption
- [ ] Add manual validation with visual feedback
- [ ] Display bound IP address and last validation status
- [ ] Show grace period countdown for expired licenses
- [ ] Add bulk license operations for multiple services

### T2.3 Acceptance Criteria

- [ ] License keys are encrypted before storage
- [ ] Manual validation provides immediate feedback
- [ ] Grace period status is clearly visible and accurate
- [ ] IP binding information is displayed correctly
- [ ] Bulk operations handle multiple services efficiently
- [ ] Validation errors provide actionable guidance

### T2.3 Files to Create/Modify

- `addons/zeeway/admin/licensing.php`
- `addons/zeeway/lib/Controllers/Admin/LicensingController.php`
- `addons/zeeway/templates/admin/licensing/index.tpl`
- `addons/zeeway/templates/admin/licensing/license-form.tpl`
- `addons/zeeway/assets/css/admin-licensing.css`
- `addons/zeeway/assets/js/admin-licensing.js`

---

## T2.4: Account Management Interface

**Priority**: High  
**Estimate**: 3-4 days  
**Dependencies**: T1.2

### T2.4 Description

Build interface for managing LogicBoxes accounts with per-sub-module defaults and product-level overrides.

### T2.4 Tasks

- [ ] Create account CRUD interface with form validation
- [ ] Implement connectivity testing with real-time feedback
- [ ] Add per-sub-module default account assignment
- [ ] Display current egress IP address
- [ ] Add account usage statistics and health metrics
- [ ] Implement account credential management with encryption

### T2.4 Acceptance Criteria

- [ ] Account credentials are encrypted and secure
- [ ] Connectivity tests provide clear pass/fail results
- [ ] Default assignments are intuitive and properly validated
- [ ] Egress IP display is accurate and updates automatically
- [ ] Usage statistics help with capacity planning
- [ ] Form validation prevents invalid configurations

### T2.4 Files to Create/Modify

- `addons/zeeway/admin/accounts.php`
- `addons/zeeway/lib/Controllers/Admin/AccountsController.php`
- `addons/zeeway/templates/admin/accounts/index.tpl`
- `addons/zeeway/templates/admin/accounts/account-form.tpl`
- `addons/zeeway/assets/css/admin-accounts.css`
- `addons/zeeway/assets/js/admin-accounts.js`

---

## T2.5: Enhanced Settings Interface

**Priority**: Medium  
**Estimate**: 2-3 days  
**Dependencies**: T2.1

### T2.5 Description

Extend existing settings with new tabs for Catalog and Licensing configuration while preserving existing functionality.

### T2.5 Tasks

- [ ] Add Catalog settings tab with sync intervals and options
- [ ] Add Licensing settings tab with validation endpoints
- [ ] Preserve all existing settings and functionality
- [ ] Add configuration validation and testing tools
- [ ] Implement settings export/import for backup purposes
- [ ] Add contextual help for new settings sections

### T2.5 Acceptance Criteria

- [ ] New settings tabs integrate seamlessly with existing UI
- [ ] All existing settings remain functional and unchanged
- [ ] Configuration validation prevents invalid setups
- [ ] Settings changes take effect immediately where appropriate
- [ ] Export/import maintains data integrity
- [ ] Help documentation is comprehensive and accurate

### T2.5 Files to Create/Modify

- `addons/zeeway/admin/settings.php` (extend existing)
- `addons/zeeway/templates/admin/settings/catalog-tab.tpl`
- `addons/zeeway/templates/admin/settings/licensing-tab.tpl`
- `addons/zeeway/assets/css/admin-settings.css` (extend existing)
- `addons/zeeway/assets/js/admin-settings.js` (extend existing)

---

## T2.6: Client Area Health Integration

**Priority**: Medium  
**Estimate**: 3-4 days  
**Dependencies**: T1.1, T1.2

### T2.6 Description

Integrate service health information into client area with white-label presentation and per-service cards.

### T2.6 Tasks

- [ ] Design service health cards with status indicators
- [ ] Implement white-label branding using WHMCS company name
- [ ] Add drill-down functionality for detailed service info
- [ ] Create responsive layout for multiple service types
- [ ] Add real-time status updates without page refresh
- [ ] Implement graceful handling of offline services

### T2.6 Acceptance Criteria

- [ ] Health cards display accurate real-time status
- [ ] White-label branding is consistent throughout
- [ ] Drill-down provides useful detail without technical jargon
- [ ] Layout works well on mobile devices
- [ ] Status updates are smooth and non-disruptive
- [ ] Offline services show appropriate messaging

### T2.6 Files to Create/Modify

- `addons/zeeway/clientarea.php` (extend existing)
- `addons/zeeway/lib/Controllers/Client/HealthController.php`
- `addons/zeeway/templates/client/health/service-cards.tpl`
- `addons/zeeway/assets/css/client-health.css`
- `addons/zeeway/assets/js/client-health.js`
