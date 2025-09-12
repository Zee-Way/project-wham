{* License Management Main Template *}

<div class="zeeway-licenses">
    {* Page Header *}
    <div class="page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-key"></i> License Management
            </h1>
            <p class="header-description">
                Manage and monitor all ZeeWay license keys across your hosting infrastructure.
            </p>
        </div>
        <div class="header-actions">
            <a href="addonmodules.php?module=zeeway&page=licenses&action=create" 
               class="btn btn-primary">
                <i class="fas fa-plus"></i> Create License
            </a>
            <button class="btn btn-default" id="bulkActions" data-toggle="dropdown">
                <i class="fas fa-cogs"></i> Bulk Actions <span class="caret"></span>
            </button>
            <ul class="dropdown-menu" role="menu">
                <li><a href="#" data-action="bulk-validate"><i class="fas fa-check"></i> Validate Selected</a></li>
                <li><a href="#" data-action="bulk-suspend"><i class="fas fa-pause"></i> Suspend Selected</a></li>
                <li><a href="#" data-action="bulk-extend"><i class="fas fa-calendar-plus"></i> Extend Selected</a></li>
                <li role="separator" class="divider"></li>
                <li><a href="#" data-action="bulk-export"><i class="fas fa-download"></i> Export Selected</a></li>
            </ul>
        </div>
    </div>

    {* Statistics Overview *}
    <div class="stats-overview">
        <div class="stats-grid">
            <div class="stat-card stat-total">
                <div class="stat-icon">
                    <i class="fas fa-key"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{$license_stats.total|default:0}</div>
                    <div class="stat-label">Total Licenses</div>
                </div>
            </div>
            
            <div class="stat-card stat-active">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{$license_stats.active|default:0}</div>
                    <div class="stat-label">Active Licenses</div>
                </div>
            </div>
            
            <div class="stat-card stat-expiring">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{$license_stats.expiring|default:0}</div>
                    <div class="stat-label">Expiring Soon</div>
                </div>
            </div>
            
            <div class="stat-card stat-suspended">
                <div class="stat-icon">
                    <i class="fas fa-pause"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{$license_stats.suspended|default:0}</div>
                    <div class="stat-label">Suspended</div>
                </div>
            </div>
        </div>
    </div>

    {* Filters and Search *}
    <div class="filters-section">
        <div class="filters-form">
            <div class="filter-group">
                <label for="searchLicense">Search:</label>
                <div class="input-group">
                    <input type="text" id="searchLicense" class="form-control" 
                           placeholder="License code, server IP, or client..."
                           value="{$current_search|default:''}">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="button" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </span>
                </div>
            </div>
            
            <div class="filter-group">
                <label for="statusFilter">Status:</label>
                <select id="statusFilter" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="active" {if $current_status == 'active'}selected{/if}>Active</option>
                    <option value="suspended" {if $current_status == 'suspended'}selected{/if}>Suspended</option>
                    <option value="expired" {if $current_status == 'expired'}selected{/if}>Expired</option>
                    <option value="pending" {if $current_status == 'pending'}selected{/if}>Pending</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="serviceFilter">Service Type:</label>
                <select id="serviceFilter" class="form-control">
                    <option value="">All Services</option>
                    {foreach $service_types as $service}
                        <option value="{$service.type}" {if $current_service == $service.type}selected{/if}>
                            {$service.name}
                        </option>
                    {/foreach}
                </select>
            </div>
            
            <div class="filter-group">
                <label for="dateFilter">Created:</label>
                <select id="dateFilter" class="form-control">
                    <option value="">All Time</option>
                    <option value="today" {if $current_date == 'today'}selected{/if}>Today</option>
                    <option value="week" {if $current_date == 'week'}selected{/if}>This Week</option>
                    <option value="month" {if $current_date == 'month'}selected{/if}>This Month</option>
                    <option value="quarter" {if $current_date == 'quarter'}selected{/if}>This Quarter</option>
                </select>
            </div>
            
            <div class="filter-actions">
                <button class="btn btn-primary" id="applyFilters">
                    <i class="fas fa-filter"></i> Apply
                </button>
                <button class="btn btn-default" id="clearFilters">
                    <i class="fas fa-times"></i> Clear
                </button>
            </div>
        </div>
    </div>

    {* License Table *}
    <div class="licenses-table-container">
        <div class="table-responsive">
            <table class="table table-striped" id="licensesTable">
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" id="selectAll" title="Select All">
                        </th>
                        <th>
                            License Code
                            <i class="fas fa-sort sortable" data-sort="license_code"></i>
                        </th>
                        <th>
                            Service Type
                            <i class="fas fa-sort sortable" data-sort="service_type"></i>
                        </th>
                        <th>
                            Client
                            <i class="fas fa-sort sortable" data-sort="client_name"></i>
                        </th>
                        <th>
                            Server IP
                            <i class="fas fa-sort sortable" data-sort="server_ip"></i>
                        </th>
                        <th>
                            Status
                            <i class="fas fa-sort sortable" data-sort="status"></i>
                        </th>
                        <th>
                            Expires
                            <i class="fas fa-sort sortable" data-sort="expires_at"></i>
                        </th>
                        <th>
                            Last Validation
                            <i class="fas fa-sort sortable" data-sort="last_validated"></i>
                        </th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {if $licenses && count($licenses) > 0}
                        {foreach $licenses as $license}
                            <tr class="license-row status-{$license.status}" data-license-id="{$license.id}">
                                <td>
                                    <input type="checkbox" class="license-checkbox" value="{$license.id}">
                                </td>
                                <td>
                                    <div class="license-code">
                                        <code class="license-key">{$license.license_code}</code>
                                        {if $license.is_trial}
                                            <span class="badge badge-info">Trial</span>
                                        {/if}
                                    </div>
                                </td>
                                <td>
                                    <span class="service-type">{$license.service_type}</span>
                                    {if $license.service_version}
                                        <div class="service-version">v{$license.service_version}</div>
                                    {/if}
                                </td>
                                <td>
                                    <div class="client-info">
                                        <a href="clientssummary.php?userid={$license.client_id}" 
                                           class="client-name" target="_blank">
                                            {$license.client_name}
                                        </a>
                                        <div class="client-email">{$license.client_email}</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="server-info">
                                        <code class="server-ip">{$license.server_ip}</code>
                                        {if $license.server_name}
                                            <div class="server-name">{$license.server_name}</div>
                                        {/if}
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-{$license.status}">
                                        {if $license.status == 'active'}
                                            <i class="fas fa-check-circle"></i> Active
                                        {elseif $license.status == 'suspended'}
                                            <i class="fas fa-pause-circle"></i> Suspended
                                        {elseif $license.status == 'expired'}
                                            <i class="fas fa-times-circle"></i> Expired
                                        {elseif $license.status == 'pending'}
                                            <i class="fas fa-clock"></i> Pending
                                        {else}
                                            <i class="fas fa-question-circle"></i> {$license.status}
                                        {/if}
                                    </span>
                                </td>
                                <td>
                                    {if $license.expires_at}
                                        <div class="expiry-date {if $license.expires_soon}expiring-soon{/if}">
                                            {$license.expires_at|date_format:"%Y-%m-%d"}
                                            <div class="expiry-countdown">{$license.expires_in}</div>
                                        </div>
                                    {else}
                                        <span class="text-muted">Never</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $license.last_validated}
                                        <div class="validation-info">
                                            <div class="validation-date">
                                                {$license.last_validated|date_format:"%Y-%m-%d %H:%M"}
                                            </div>
                                            {if $license.last_validation_status}
                                                <div class="validation-status status-{$license.last_validation_status}">
                                                    {if $license.last_validation_status == 'success'}
                                                        <i class="fas fa-check text-success"></i> Valid
                                                    {else}
                                                        <i class="fas fa-times text-danger"></i> Failed
                                                    {/if}
                                                </div>
                                            {/if}
                                        </div>
                                    {else}
                                        <span class="text-muted">Never</span>
                                    {/if}
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-xs">
                                        <a href="addonmodules.php?module=zeeway&page=licenses&action=view&id={$license.id}" 
                                           class="btn btn-default" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="addonmodules.php?module=zeeway&page=licenses&action=edit&id={$license.id}" 
                                           class="btn btn-primary" title="Edit License">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-info validate-license" 
                                                data-license-id="{$license.id}" title="Validate License">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-default dropdown-toggle" 
                                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-right">
                                                {if $license.status == 'active'}
                                                    <li><a href="#" class="suspend-license" data-license-id="{$license.id}">
                                                        <i class="fas fa-pause"></i> Suspend
                                                    </a></li>
                                                {elseif $license.status == 'suspended'}
                                                    <li><a href="#" class="activate-license" data-license-id="{$license.id}">
                                                        <i class="fas fa-play"></i> Activate
                                                    </a></li>
                                                {/if}
                                                <li><a href="#" class="extend-license" data-license-id="{$license.id}">
                                                    <i class="fas fa-calendar-plus"></i> Extend
                                                </a></li>
                                                <li><a href="#" class="duplicate-license" data-license-id="{$license.id}">
                                                    <i class="fas fa-copy"></i> Duplicate
                                                </a></li>
                                                <li role="separator" class="divider"></li>
                                                <li><a href="#" class="delete-license text-danger" data-license-id="{$license.id}">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        {/foreach}
                    {else}
                        <tr>
                            <td colspan="9" class="text-center">
                                <div class="no-licenses">
                                    <i class="fas fa-key fa-3x text-muted"></i>
                                    <h4>No Licenses Found</h4>
                                    <p>No licenses match your current filters.</p>
                                    <a href="addonmodules.php?module=zeeway&page=licenses&action=create" 
                                       class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Create First License
                                    </a>
                                </div>
                            </td>
                        </tr>
                    {/if}
                </tbody>
            </table>
        </div>
    </div>

    {* Pagination *}
    {if $pagination && $pagination.total_pages > 1}
        <div class="pagination-container">
            <div class="pagination-info">
                Showing {$pagination.start} to {$pagination.end} of {$pagination.total} licenses
            </div>
            <nav aria-label="License pagination">
                <ul class="pagination">
                    {if $pagination.current_page > 1}
                        <li class="page-item">
                            <a class="page-link" href="?page=licenses&p=1" aria-label="First">
                                <span aria-hidden="true">&laquo;&laquo;</span>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=licenses&p={$pagination.current_page-1}" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                    {/if}
                    
                    {for $page=max(1, $pagination.current_page-2) to min($pagination.total_pages, $pagination.current_page+2)}
                        <li class="page-item {if $page == $pagination.current_page}active{/if}">
                            <a class="page-link" href="?page=licenses&p={$page}">{$page}</a>
                        </li>
                    {/for}
                    
                    {if $pagination.current_page < $pagination.total_pages}
                        <li class="page-item">
                            <a class="page-link" href="?page=licenses&p={$pagination.current_page+1}" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="?page=licenses&p={$pagination.total_pages}" aria-label="Last">
                                <span aria-hidden="true">&raquo;&raquo;</span>
                            </a>
                        </li>
                    {/if}
                </ul>
            </nav>
        </div>
    {/if}
</div>

{* Include License Management CSS *}
<link href="modules/addons/zeeway/assets/css/license-management.css" rel="stylesheet">

{* Include License Management JavaScript *}
<script src="modules/addons/zeeway/assets/js/license-management.js"></script>
