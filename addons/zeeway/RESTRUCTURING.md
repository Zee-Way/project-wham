# ZeeWay Module Restructuring Plan

## Current Status

### Critical Issues
1. File `zeeway.php` has unmatched braces and orphaned code blocks
2. Mixing of legacy and new MVC code causing structural issues
3. Template rendering inconsistencies

### Priority Tasks
1. Fix syntax errors in `zeeway.php`
2. Complete implementation of MVC structure
3. Clean up template rendering

## Phase 1: Core Restructuring Progress

### Completed:
- Created basic directory structure
- Created AdminController and ClientController base classes
- Created AccountService class
- Set up database migrations directory

### Next Steps:
1. Move direct request handling code to controllers
   - Move account management from zeeway.php to AdminController
   - Move settings management to dedicated SettingsController
   - Create proper routing in zeeway_output()

2. Clean up template structure
   - Move HTML from zeeway.php to template files
   - Implement proper template inheritance
   - Create separate admin and client template directories

3. Database Layer
   - Complete AbstractModel implementation
   - Create model classes for each entity
   - Move all Capsule queries to models

4. Service Layer
   - Complete AccountService implementation
   - Create SecretService
   - Create WordPressService
   - Create HealthMonitorService

## Issues Found:
1. Syntax errors in zeeway.php
   - Unmatched braces in settings section
   - Orphaned HTML output
   - Mixed rendering methods

2. Code Organization
   - Direct HTML output mixed with logic
   - Duplicate settings functions
   - Legacy code not properly removed

3. Security Concerns
   - CSRF protection inconsistent
   - Direct database queries
   - Missing input validation

## Immediate Action Items:
1. Fix syntax errors in zeeway.php
2. Move HTML to templates
3. Implement proper routing
4. Clean up legacy functions

## Migration Strategy:
1. Create new files alongside existing ones
2. Gradually move functionality
3. Test each component
4. Remove old code once tested

## Next Files to Create:
1. templates/admin/settings.tpl
2. templates/admin/accounts.tpl
3. lib/Controllers/SettingsController.php
4. lib/Services/SecurityService.php
