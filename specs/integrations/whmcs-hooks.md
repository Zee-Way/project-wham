# WHMCS Integration & Hooks

Seamless integration with WHMCS core functionality through hooks, UI enhancements, and event handling.

## Purpose

- Integrate ZeeWay functionality naturally into existing WHMCS workflows
- Enhance admin and client areas with relevant ZeeWay information
- Respond to WHMCS events to maintain data consistency and trigger actions
- Provide contextual ZeeWay features within standard WHMCS interfaces

## Scope

- Admin area header and page enhancements
- Client area service page integrations  
- Shopping cart enhancements for ZeeWay products
- Ticket system integration for support workflows
- Cron job integration for automated tasks
- Event handling for service lifecycle management

## User Stories

### Admin Stories

**As an administrator**, I want to see ZeeWay service information directly in the WHMCS admin interface so that I don't need to switch between different systems to manage services.

**As an administrator**, I want to access ZeeWay diagnostics and management tools from the service details page so that I can quickly troubleshoot client issues.

**As a support agent**, I want to see backup status and health indicators on the ticket page when helping clients so that I have immediate context about their service status.

**As an administrator**, I want ZeeWay to automatically respond to WHMCS service events (suspension, termination, etc.) so that LogicBoxes services stay synchronized.

### Client Stories

**As a hosting client**, I want to see my service health, backup status, and quick actions on my service details page so that I can monitor and manage my hosting without leaving WHMCS.

**As a hosting client**, I want to access WordPress connection setup and diagnostics directly from my service page so that I can self-serve common needs.

**As a potential customer**, I want to see relevant ZeeWay features and add-ons in the shopping cart so that I can make informed purchasing decisions.

### System Stories

**As the system**, I want to automatically provision LogicBoxes services when WHMCS orders are placed so that customers receive immediate service activation.

**As the system**, I want to synchronize service status changes between WHMCS and LogicBoxes so that both systems remain consistent.

## Integration Points

### Admin Area Enhancements

#### Header Integration
- Quick access to ZeeWay dashboard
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
- WordPress connection setup
- Self-diagnostic tools
- Panel SSO access
- Support ticket shortcuts

#### Shopping Cart Integration
- ZeeWay add-on recommendations
- Backup service cross-selling
- Configuration helpers

### Event Handling

#### Service Lifecycle Events
- `AfterModuleCreate` - Initialize ZeeWay service data
- `AfterModuleSuspend` - Suspend LogicBoxes service  
- `AfterModuleUnsuspend` - Reactivate service
- `AfterModuleTerminate` - Clean up ZeeWay data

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
- Maintain clean separation between WHMCS and ZeeWay code
- Implement graceful degradation if ZeeWay is unavailable

### Performance Considerations
- Cache expensive operations (API calls, database queries)
- Use lazy loading for non-critical features
- Implement circuit breakers for external API calls

## Dependencies

- WHMCS hook system
- Template system for UI injection
- ZeeWay service layer for business logic
- LogicBoxes API for service management

## Permissions

Integration respects existing ZeeWay permission system:
- UI elements hidden based on admin permissions
- Client features respect service ownership
- Administrative hooks check appropriate permissions

## Error Handling

- All hooks must handle errors gracefully without breaking WHMCS
- Failed operations should log errors but not prevent WHMCS functionality
- Users should see helpful error messages when ZeeWay features are unavailable

## Performance & Monitoring

- Hook execution time monitoring
- Database query optimization for injected data
- Caching strategies for frequently accessed information
- Graceful degradation when external services are slow

## Open Questions

## Decisions

- UI enhancements use WHMCS template system for consistency
- Error handling prioritizes WHMCS stability over ZeeWay functionality
- Caching used extensively to minimize performance impact
- All data modifications go through ZeeWay services, not direct database access
