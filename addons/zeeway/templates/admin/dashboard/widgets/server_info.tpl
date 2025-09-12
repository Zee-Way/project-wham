{* Server Info Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="server-info">
        {if $widget_data.servers && count($widget_data.servers) > 0}
            {* Server Overview Stats *}
            <div class="server-overview">
                <div class="overview-stats">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-server text-success"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">{$widget_data.stats.online_servers|default:0}</div>
                            <div class="stat-label">Online</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-exclamation-triangle text-warning"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">{$widget_data.stats.warning_servers|default:0}</div>
                            <div class="stat-label">Warning</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-times-circle text-danger"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">{$widget_data.stats.offline_servers|default:0}</div>
                            <div class="stat-label">Offline</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-list text-info"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">{$widget_data.stats.total_servers|default:0}</div>
                            <div class="stat-label">Total</div>
                        </div>
                    </div>
                </div>
            </div>

            {* Server List *}
            <div class="server-list">
                {foreach $widget_data.servers as $server}
                    <div class="server-item status-{$server.status}">
                        <div class="server-status">
                            {if $server.status == 'online'}
                                <i class="fas fa-circle text-success"></i>
                            {elseif $server.status == 'warning'}
                                <i class="fas fa-circle text-warning"></i>
                            {elseif $server.status == 'offline'}
                                <i class="fas fa-circle text-danger"></i>
                            {else}
                                <i class="fas fa-circle text-muted"></i>
                            {/if}
                        </div>
                        
                        <div class="server-details">
                            <div class="server-name">
                                <span class="name">{$server.name|default:'Unknown Server'}</span>
                                {if $server.is_primary}
                                    <span class="badge badge-primary">Primary</span>
                                {/if}
                            </div>
                            <div class="server-meta">
                                <span class="server-ip">{$server.ip_address}</span>
                                {if $server.location}
                                    <span class="server-location">{$server.location}</span>
                                {/if}
                                {if $server.last_check}
                                    <span class="last-check">
                                        Last: {$server.last_check|date_format:"%H:%M:%S"}
                                    </span>
                                {/if}
                            </div>
                            
                            {* Server Metrics *}
                            {if $server.metrics}
                                <div class="server-metrics">
                                    {if $server.metrics.response_time}
                                        <div class="metric">
                                            <span class="metric-label">Response:</span>
                                            <span class="metric-value response-time">
                                                {$server.metrics.response_time}ms
                                            </span>
                                        </div>
                                    {/if}
                                    
                                    {if $server.metrics.load_average}
                                        <div class="metric">
                                            <span class="metric-label">Load:</span>
                                            <span class="metric-value load-average">
                                                {$server.metrics.load_average}
                                            </span>
                                        </div>
                                    {/if}
                                    
                                    {if $server.metrics.license_count}
                                        <div class="metric">
                                            <span class="metric-label">Licenses:</span>
                                            <span class="metric-value license-count">
                                                {$server.metrics.license_count}
                                            </span>
                                        </div>
                                    {/if}
                                </div>
                            {/if}
                            
                            {* Error Message *}
                            {if $server.error_message}
                                <div class="server-error">
                                    <i class="fas fa-exclamation-circle"></i>
                                    {$server.error_message}
                                </div>
                            {/if}
                        </div>
                        
                        <div class="server-actions">
                            <button class="btn btn-xs btn-default ping-server" 
                                    data-server-id="{$server.id}"
                                    title="Ping Server">
                                <i class="fas fa-satellite-dish"></i>
                            </button>
                            
                            <button class="btn btn-xs btn-info view-details" 
                                    data-server-id="{$server.id}"
                                    title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            
                            {if $server.status != 'online'}
                                <button class="btn btn-xs btn-warning reconnect-server" 
                                        data-server-id="{$server.id}"
                                        title="Reconnect">
                                    <i class="fas fa-plug"></i>
                                </button>
                            {/if}
                        </div>
                    </div>
                {/foreach}
            </div>

            {* Connection Health Summary *}
            {if $widget_data.connection_health}
                <div class="connection-health">
                    <h6 class="section-title">
                        <i class="fas fa-heartbeat"></i> Connection Health
                    </h6>
                    <div class="health-metrics">
                        <div class="health-metric">
                            <span class="metric-label">Avg Response Time:</span>
                            <span class="metric-value {if $widget_data.connection_health.avg_response_time < 500}text-success{elseif $widget_data.connection_health.avg_response_time < 1000}text-warning{else}text-danger{/if}">
                                {$widget_data.connection_health.avg_response_time|default:0}ms
                            </span>
                        </div>
                        
                        <div class="health-metric">
                            <span class="metric-label">Uptime:</span>
                            <span class="metric-value {if $widget_data.connection_health.uptime_percentage >= 99}text-success{elseif $widget_data.connection_health.uptime_percentage >= 95}text-warning{else}text-danger{/if}">
                                {$widget_data.connection_health.uptime_percentage|default:0}%
                            </span>
                        </div>
                        
                        <div class="health-metric">
                            <span class="metric-label">Failed Connections:</span>
                            <span class="metric-value {if $widget_data.connection_health.failed_connections == 0}text-success{elseif $widget_data.connection_health.failed_connections < 5}text-warning{else}text-danger{/if}">
                                {$widget_data.connection_health.failed_connections|default:0}
                            </span>
                        </div>
                    </div>
                </div>
            {/if}

            {* Widget Actions *}
            <div class="widget-actions">
                <a href="addonmodules.php?module=zeeway&page=servers" class="btn btn-sm btn-default">
                    <i class="fas fa-server"></i> Manage Servers
                </a>
                <button class="btn btn-sm btn-primary refresh-servers">
                    <i class="fas fa-sync"></i> Refresh Status
                </button>
                <button class="btn btn-sm btn-success ping-all-servers">
                    <i class="fas fa-satellite-dish"></i> Ping All
                </button>
            </div>
        {else}
            <div class="no-servers">
                <div class="no-servers-icon">
                    <i class="fas fa-server text-muted"></i>
                </div>
                <div class="no-servers-message">
                    <h5>No Servers Configured</h5>
                    <p>No servers have been configured for license validation.</p>
                </div>
                <div class="widget-actions">
                    <a href="addonmodules.php?module=zeeway&page=servers&action=add" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus"></i> Add Server
                    </a>
                </div>
            </div>
        {/if}
    </div>
{/if}

{* Server Details Modal *}
<div class="modal fade" id="serverDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Server Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="serverDetailsContent">
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin"></i> Loading server details...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.server-info {
    font-size: 0.9rem;
}

.server-overview {
    margin-bottom: 15px;
    padding: 12px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
}

.overview-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
    gap: 15px;
    text-align: center;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}

.stat-icon {
    font-size: 1.4rem;
}

.stat-value {
    font-size: 1.3rem;
    font-weight: bold;
    color: #333;
    line-height: 1;
}

.stat-label {
    font-size: 0.7rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.server-list {
    max-height: 300px;
    overflow-y: auto;
    margin-bottom: 15px;
}

.server-item {
    display: flex;
    align-items: flex-start;
    padding: 10px 0;
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s ease;
}

.server-item:hover {
    background-color: #f8f9fa;
    margin: 0 -10px;
    padding: 10px;
    border-radius: 4px;
}

.server-item:last-child {
    border-bottom: none;
}

.server-status {
    margin-right: 10px;
    margin-top: 2px;
    font-size: 0.8rem;
}

.server-details {
    flex: 1;
    min-width: 0;
}

.server-name {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.server-name .name {
    font-weight: 600;
    color: #333;
}

.server-meta {
    display: flex;
    gap: 12px;
    margin-bottom: 6px;
    font-size: 0.8rem;
    color: #666;
    flex-wrap: wrap;
}

.server-ip {
    font-family: 'Courier New', monospace;
    background: #f0f0f0;
    padding: 2px 5px;
    border-radius: 3px;
}

.server-location {
    color: #5bc0de;
}

.last-check {
    color: #999;
}

.server-metrics {
    display: flex;
    gap: 12px;
    margin-bottom: 4px;
    flex-wrap: wrap;
}

.metric {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
}

.metric-label {
    color: #666;
}

.metric-value {
    font-weight: 600;
    color: #333;
}

.response-time {
    color: #5bc0de;
}

.load-average {
    color: #f0ad4e;
}

.license-count {
    color: #5cb85c;
}

.server-error {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: #d9534f;
    background: #f8d7da;
    padding: 4px 8px;
    border-radius: 3px;
    margin-top: 4px;
}

.server-actions {
    margin-left: 10px;
    display: flex;
    gap: 4px;
}

.connection-health {
    margin-bottom: 15px;
    padding: 12px;
    background: #fff;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
}

.section-title {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #f0f0f0;
    padding-bottom: 5px;
}

.health-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
}

.health-metric {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px;
    background: #f8f9fa;
    border-radius: 4px;
}

.health-metric .metric-label {
    font-size: 0.8rem;
    color: #666;
}

.health-metric .metric-value {
    font-weight: 600;
    font-size: 0.9rem;
}

.no-servers {
    text-align: center;
    padding: 40px 20px;
}

.no-servers-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.no-servers-message h5 {
    color: #666;
    margin-bottom: 8px;
}

.no-servers-message p {
    color: #999;
    margin-bottom: 20px;
}

.widget-actions {
    border-top: 1px solid #f0f0f0;
    padding-top: 12px;
    display: flex;
    gap: 8px;
    justify-content: center;
    flex-wrap: wrap;
}

/* Badge styling */
.badge {
    font-size: 0.6rem;
    padding: 2px 6px;
    border-radius: 8px;
    font-weight: 600;
}

.badge-primary {
    background-color: #007bff;
    color: white;
}

/* Status indicators */
.status-online .server-status {
    color: #28a745;
}

.status-warning .server-status {
    color: #ffc107;
}

.status-offline .server-status {
    color: #dc3545;
}

/* Text colors */
.text-success {
    color: #28a745;
}

.text-warning {
    color: #ffc107;
}

.text-danger {
    color: #dc3545;
}

.text-info {
    color: #17a2b8;
}

.text-muted {
    color: #6c757d;
}

/* Loading animations */
.ping-server.loading,
.refresh-servers.loading {
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
    100% {
        opacity: 1;
    }
}

/* Scrollbar styling */
.server-list::-webkit-scrollbar {
    width: 6px;
}

.server-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.server-list::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.server-list::-webkit-scrollbar-thumb:hover {
    background: #aaa;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .overview-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    
    .server-meta {
        flex-direction: column;
        gap: 4px;
    }
    
    .server-metrics {
        flex-direction: column;
        gap: 4px;
    }
    
    .health-metrics {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    
    .widget-actions {
        flex-direction: column;
        align-items: center;
    }
}

@media (max-width: 480px) {
    .overview-stats {
        grid-template-columns: 1fr 1fr;
    }
    
    .server-actions {
        flex-direction: column;
        gap: 2px;
    }
}
</style>
