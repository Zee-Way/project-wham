# WHMCS Integration & Hooks

Seamless integration with WHMCS core functionality through hooks, UI enhancements, and event handling. Integration is fully white‑label: never expose LogicBoxes brand in admin or client UIs; use WHMCS Company Name where branding is needed.

## Purpose

- Integrate Zee‑Way WHAM parent and ZWWAM sub-modules into existing WHMCS workflows
- Enhance admin and client areas with relevant service information and controls
- Respond to WHMCS events to maintain data consistency and trigger actions
- Provide contextual features within standard WHMCS interfaces

## Scope

- Admin area header and page enhancements
- Client area service page integrations
- Shopping cart enhancements for Zee‑Way products
- Product Module configuration enhancements (dynamic plan selector and read‑only attributes)
- Ticket system integration for support workflows
- Cron job integration for automated tasks
- Event handling for service lifecycle management

## User Stories

### Admin Stories

- As an administrator, I want to see Zee‑Way service information directly in WHMCS so I don't need to switch systems to manage services.
- As an administrator, I want to access Zee‑Way diagnostics and management tools from the service details page to quickly troubleshoot client issues.
- As an administrator, I want a dynamic list of available plans in the Product Module settings so I can select a valid plan for the chosen service type without manually copying IDs. Plan attributes are displayed read‑only.

### Client Stories

- As a hosting client, I want to see service health, backup status, and quick actions on my service page so I can manage my services without leaving WHMCS.
- As a potential customer, I want to see relevant Zee‑Way features and add-ons in the shopping cart so I can make informed purchasing decisions.

### System Stories

- As the system, I want to automatically provision LogicBoxes services when WHMCS orders are placed so customers receive immediate activation.
- As the system, I must enforce white‑labeling so that no LogicBoxes brand names appear in admin or client UIs.

## Integration Points

### Admin Area Enhancements

#### Header Integration

- Quick access to Zee‑Way dashboard
- Global health status indicator
- Alerts for system issues requiring attention

#### Service Management Pages

- Service health indicators and metrics
- Quick diagnostic tools access
- Backup status display
- WordPress connection management
- SSO panel access

#### Ticket System Integration

- Automatic service context injection
- Quick diagnostic information display
- One-click access to service tools

### Client Area Enhancements

#### Service Details Page

- Service health dashboard widget
- Backup status and scheduling
- WordPress connection setup (when applicable)
- Self-diagnostic tools
- Panel SSO access
- Support ticket shortcuts

#### Shopping Cart Integration

- Zee‑Way add-on recommendations
- Backup service cross-selling
- Configuration helpers

### Event Handling

#### Service Lifecycle Events

- `AfterModuleCreate` - Initialize Zee‑Way service data
- `AfterModuleSuspend` - Suspend provider service
- `AfterModuleUnsuspend` - Reactivate service
- `AfterModuleTerminate` - Clean up Zee‑Way data

#### Billing Events

- `InvoiceCreated` - Handle service renewals
- `InvoicePaid` - Process service reactivations
- `AfterModuleChangePackage` - Handle plan changes

#### Administrative Events

- `AdminLogin` - Initialize admin session data
- `ClientAdd` - Set up client preferences
- `TicketOpen` - Inject service context

## Technical Implementation

### Hook Registration

All hooks must be registered in `hooks.php` with proper error handling and logging.

### Data Injection

- Use WHMCS template system for UI enhancements
- Maintain clean separation between WHMCS and Zee‑Way code
- Implement graceful degradation if Zee‑Way services are unavailable

### Performance Considerations

- Cache expensive operations (API calls, database queries)
- Use lazy loading for non-critical features
- Implement circuit breakers for external API calls

## Dependencies

- WHMCS hook system
- Template system for UI injection
- Zee‑Way service layer for business logic
- LogicBoxes API for service management

## Permissions

Integration respects existing Zee‑Way permission system:

- UI elements hidden based on admin permissions
- Client features respect service ownership
- Administrative hooks check appropriate permissions

## Error Handling

- All hooks must handle errors gracefully without breaking WHMCS
- Failed operations should log errors but not prevent WHMCS functionality
- Users should see helpful error messages when Zee‑Way features are unavailable

## Performance & Monitoring

- Hook execution time monitoring
- Database query optimization for injected data
- Caching strategies for frequently accessed information
- Graceful degradation when external services are slow

## Open Questions

## Decisions

- UI enhancements use WHMCS template system for consistency
- Error handling prioritizes WHMCS stability over Zee‑Way functionality
- Caching used extensively to minimize performance impact
- All data modifications go through Zee‑Way services, not direct database access
