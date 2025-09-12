# Revised Implementation Tickets: Building on Existing Infrastructure

## T1.1: Database Schema Extensions (REVISED)

**Priority**: Critical  
**Estimate**: 2-3 days (reduced from 3-5)  
**Dependencies**: None

### T1.1 Description

Extend existing database with new functionality while preserving current LogicBoxes account management.

### T1.1 Tasks

- [ ] Create `mod_zw_licenses` table for IP-based licensing
- [ ] Create `mod_zw_service_catalog` table for cached plans
- [ ] Add `service_types` JSON column to existing `mod_zw_lb_accounts`
- [ ] Create `mod_zw_service_defaults` table for service → account mapping
- [ ] Migrate existing default account to WordPress service type
- [ ] Add migration versioning/tracking

### T1.1 Acceptance Criteria

- [ ] New tables created without affecting existing account functionality
- [ ] Existing accounts automatically support WordPress service type
- [ ] Migration scripts are idempotent and include rollback
- [ ] All existing secret management and connectivity preserved
- [ ] Default account relationships maintained

### T1.1 Files to Create/Modify

- `addons/zeeway/database/migrations/001_create_licenses_table.php`
- `addons/zeeway/database/migrations/002_create_service_catalog_table.php`
- `addons/zeeway/database/migrations/003_extend_accounts_for_services.php` (REVISED)

---

## T1.2: Models & Services Extensions (SIMPLIFIED)

**Priority**: Critical  
**Estimate**: 2-3 days (reduced from 2-3)  
**Dependencies**: T1.1

### T1.2 Description

Create new models and extend existing services without duplicating account/secret management.

### T1.2 Tasks

- [ ] Create `License` model for IP-based licensing
- [ ] Create `ServiceCatalog` model for cached plans
- [ ] Create `ServiceDefault` model for service → account mapping
- [ ] Extend existing `Account` model with service type methods
- [ ] Extend existing `AccountService` with service type filtering
- [ ] Create new `CatalogService` using existing `LogicBoxes` API client

### T1.2 Acceptance Criteria

- [ ] New models follow existing patterns and naming
- [ ] Existing `Account` and `AccountService` functionality preserved
- [ ] Service type filtering integrates seamlessly
- [ ] Catalog sync leverages existing API rate limiting
- [ ] All secret encryption uses existing `SecretService`

### T1.2 Files to Create/Modify

- `addons/zeeway/lib/Models/License.php` (NEW)
- `addons/zeeway/lib/Models/ServiceCatalog.php` (NEW)
- `addons/zeeway/lib/Models/ServiceDefault.php` (NEW)
- `addons/zeeway/lib/Models/Account.php` (EXTEND)
- `addons/zeeway/lib/Services/AccountService.php` (EXTEND)
- `addons/zeeway/lib/Services/CatalogService.php` (NEW)
- `addons/zeeway/lib/Api/LogicBoxes.php` (EXTEND)

---

## T2.2: Catalog Management Interface (UPDATED)

**Priority**: Critical  
**Estimate**: 4-5 days (unchanged)  
**Dependencies**: T1.1, T1.2

### T2.2 Description

Build catalog management interface using existing account infrastructure and API client.

### T2.2 Tasks

- [ ] Create catalog listing page with existing account selection
- [ ] Implement plan enable/disable using existing database patterns
- [ ] Add manual refresh using existing `LogicBoxes` client
- [ ] Display plan attributes with existing template system
- [ ] Add search/sorting using existing admin UI patterns
- [ ] Implement sync status using existing health monitoring patterns

### T2.2 Acceptance Criteria

- [ ] Account selection dropdown uses existing `AccountService::listAccounts()`
- [ ] API calls use existing `LogicBoxes` client with rate limiting
- [ ] UI follows existing admin page patterns and styling
- [ ] Manual refresh respects 5-minute minimum interval
- [ ] Plan attributes display consistently with existing read-only patterns

### T2.2 Files to Create/Modify

- `addons/zeeway/admin/catalog.php` (NEW)
- `addons/zeeway/lib/Controllers/Admin/CatalogController.php` (NEW)
- `addons/zeeway/templates/admin/catalog/index.tpl` (NEW)

---

## T2.4: Account Management Interface Extensions (SIMPLIFIED)

**Priority**: High  
**Estimate**: 2-3 days (reduced from 3-4)  
**Dependencies**: T1.2

### T2.4 Description

Extend existing account management interface with service type support rather than rebuilding.

### T2.4 Tasks

- [ ] Add service type checkboxes to existing account forms
- [ ] Add per-service default assignment UI to existing admin pages
- [ ] Extend existing connectivity testing with service validation
- [ ] Add service type filtering to existing account listing
- [ ] Update existing account statistics to include service breakdowns
- [ ] Preserve all existing credential management and encryption

### T2.4 Acceptance Criteria

- [ ] Existing account forms extended seamlessly with service types
- [ ] All existing functionality (CRUD, connectivity, secrets) preserved
- [ ] Service defaults integrate with existing default account logic
- [ ] Account listing shows service types without breaking existing views
- [ ] Credential management unchanged and secure

### T2.4 Files to Modify (Not Create)

- `addons/zeeway/admin/accounts.php` (EXTEND existing)
- `addons/zeeway/lib/Controllers/Admin/AccountsController.php` (EXTEND existing)
- `addons/zeeway/templates/admin/accounts/account-form.tpl` (EXTEND existing)

---

## T2.5: Enhanced Settings Interface (PRESERVED)

**Priority**: Medium  
**Estimate**: 2-3 days (unchanged)  
**Dependencies**: T2.1

### T2.5 Description

Add new settings tabs while preserving existing configuration completely.

### T2.5 Tasks

- [ ] Add Catalog settings tab to existing settings page
- [ ] Add Licensing settings tab to existing settings page
- [ ] Ensure zero impact on existing WordPress hosting settings
- [ ] Add validation using existing settings validation patterns
- [ ] Preserve existing settings export/import functionality

### T2.5 Acceptance Criteria

- [ ] New tabs integrate with existing settings UI seamlessly
- [ ] All existing settings remain unchanged and functional
- [ ] Validation follows existing patterns and error handling
- [ ] Settings persistence uses existing mechanisms

### T2.5 Files to Modify (Not Create)

- `addons/zeeway/admin/settings.php` (EXTEND existing)
- `addons/zeeway/templates/admin/settings/catalog-tab.tpl` (NEW)
- `addons/zeeway/templates/admin/settings/licensing-tab.tpl` (NEW)

---

## Benefits of Revised Approach

### Development Efficiency

- **50% reduction** in database migration complexity
- **Reuse existing** account management, API client, and secret handling
- **Preserve existing** admin UI patterns and user familiarity

### Risk Mitigation

- **Zero disruption** to existing WordPress hosting functionality
- **No credential migration** required (extend existing accounts)
- **Familiar patterns** for admin users and developers

### Code Quality

- **Consistent architecture** building on proven foundations
- **No duplicate code** for account/secret/API management
- **Leveraged infrastructure** for rate limiting, encryption, connectivity

This revised approach respects the existing investment in LogicBoxes infrastructure while efficiently adding the parent module capabilities.
