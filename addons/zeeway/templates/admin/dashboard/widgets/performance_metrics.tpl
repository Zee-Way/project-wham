{* Performance Metrics Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="performance-metrics">
        {if $widget_data.metrics}
            {* Key Performance Indicators *}
            <div class="kpi-grid">
                <div class="kpi-item">
                    <div class="kpi-icon">
                        <i class="fas fa-tachometer-alt text-primary"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-value">{$widget_data.metrics.avg_response_time|default:0}ms</div>
                        <div class="kpi-label">Avg Response Time</div>
                        {if $widget_data.metrics.response_time_trend}
                            <div class="kpi-trend {if $widget_data.metrics.response_time_trend > 0}trend-up{else}trend-down{/if}">
                                <i class="fas fa-arrow-{if $widget_data.metrics.response_time_trend > 0}up{else}down{/if}"></i>
                                {$widget_data.metrics.response_time_trend|abs}%
                            </div>
                        {/if}
                    </div>
                </div>

                <div class="kpi-item">
                    <div class="kpi-icon">
                        <i class="fas fa-check-circle text-success"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-value">{$widget_data.metrics.success_rate|default:0}%</div>
                        <div class="kpi-label">Success Rate</div>
                        {if $widget_data.metrics.success_rate_trend}
                            <div class="kpi-trend {if $widget_data.metrics.success_rate_trend > 0}trend-up{else}trend-down{/if}">
                                <i class="fas fa-arrow-{if $widget_data.metrics.success_rate_trend > 0}up{else}down{/if}"></i>
                                {$widget_data.metrics.success_rate_trend|abs}%
                            </div>
                        {/if}
                    </div>
                </div>

                <div class="kpi-item">
                    <div class="kpi-icon">
                        <i class="fas fa-server text-info"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-value">{$widget_data.metrics.active_servers|default:0}</div>
                        <div class="kpi-label">Active Servers</div>
                        <div class="kpi-sublabel">{$widget_data.metrics.total_servers|default:0} total</div>
                    </div>
                </div>

                <div class="kpi-item">
                    <div class="kpi-icon">
                        <i class="fas fa-chart-line text-warning"></i>
                    </div>
                    <div class="kpi-content">
                        <div class="kpi-value">{$widget_data.metrics.requests_per_hour|default:0}</div>
                        <div class="kpi-label">Requests/Hour</div>
                        {if $widget_data.metrics.requests_trend}
                            <div class="kpi-trend {if $widget_data.metrics.requests_trend > 0}trend-up{else}trend-down{/if}">
                                <i class="fas fa-arrow-{if $widget_data.metrics.requests_trend > 0}up{else}down{/if}"></i>
                                {$widget_data.metrics.requests_trend|abs}%
                            </div>
                        {/if}
                    </div>
                </div>
            </div>

            {* Performance Charts *}
            <div class="performance-charts">
                <div class="chart-container">
                    <h6 class="chart-title">
                        <i class="fas fa-chart-area"></i> Response Time Trend (24h)
                    </h6>
                    <div class="chart-placeholder" id="responseTimeChart">
                        <canvas width="100%" height="120"></canvas>
                    </div>
                </div>

                <div class="chart-container">
                    <h6 class="chart-title">
                        <i class="fas fa-chart-bar"></i> Request Volume (24h)
                    </h6>
                    <div class="chart-placeholder" id="requestVolumeChart">
                        <canvas width="100%" height="120"></canvas>
                    </div>
                </div>
            </div>

            {* Service Type Performance *}
            {if $widget_data.service_performance}
                <div class="service-performance">
                    <h6 class="section-title">
                        <i class="fas fa-layer-group"></i> Service Performance
                    </h6>
                    <div class="service-list">
                        {foreach $widget_data.service_performance as $service}
                            <div class="service-item">
                                <div class="service-info">
                                    <span class="service-name">{$service.service_type}</span>
                                    <span class="service-count">({$service.count} licenses)</span>
                                </div>
                                <div class="service-metrics">
                                    <div class="metric-bar">
                                        <div class="metric-label">Response: {$service.avg_response}ms</div>
                                        <div class="progress progress-xs">
                                            <div class="progress-bar {if $service.avg_response < 500}progress-bar-success{elseif $service.avg_response < 1000}progress-bar-warning{else}progress-bar-danger{/if}" 
                                                 style="width: {min(100, ($service.avg_response / 2000) * 100)}%"></div>
                                        </div>
                                    </div>
                                    <div class="metric-bar">
                                        <div class="metric-label">Success: {$service.success_rate}%</div>
                                        <div class="progress progress-xs">
                                            <div class="progress-bar {if $service.success_rate >= 95}progress-bar-success{elseif $service.success_rate >= 85}progress-bar-warning{else}progress-bar-danger{/if}" 
                                                 style="width: {$service.success_rate}%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        {/foreach}
                    </div>
                </div>
            {/if}

            {* System Resources *}
            {if $widget_data.system_resources}
                <div class="system-resources">
                    <h6 class="section-title">
                        <i class="fas fa-microchip"></i> System Resources
                    </h6>
                    <div class="resource-grid">
                        <div class="resource-item">
                            <div class="resource-label">CPU Usage</div>
                            <div class="resource-value">{$widget_data.system_resources.cpu_usage|default:0}%</div>
                            <div class="progress progress-xs">
                                <div class="progress-bar {if $widget_data.system_resources.cpu_usage < 70}progress-bar-success{elseif $widget_data.system_resources.cpu_usage < 90}progress-bar-warning{else}progress-bar-danger{/if}" 
                                     style="width: {$widget_data.system_resources.cpu_usage}%"></div>
                            </div>
                        </div>
                        
                        <div class="resource-item">
                            <div class="resource-label">Memory Usage</div>
                            <div class="resource-value">{$widget_data.system_resources.memory_usage|default:0}%</div>
                            <div class="progress progress-xs">
                                <div class="progress-bar {if $widget_data.system_resources.memory_usage < 70}progress-bar-success{elseif $widget_data.system_resources.memory_usage < 90}progress-bar-warning{else}progress-bar-danger{/if}" 
                                     style="width: {$widget_data.system_resources.memory_usage}%"></div>
                            </div>
                        </div>
                        
                        <div class="resource-item">
                            <div class="resource-label">Disk Usage</div>
                            <div class="resource-value">{$widget_data.system_resources.disk_usage|default:0}%</div>
                            <div class="progress progress-xs">
                                <div class="progress-bar {if $widget_data.system_resources.disk_usage < 80}progress-bar-success{elseif $widget_data.system_resources.disk_usage < 95}progress-bar-warning{else}progress-bar-danger{/if}" 
                                     style="width: {$widget_data.system_resources.disk_usage}%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            {/if}

            {* Widget Actions *}
            <div class="widget-actions">
                <a href="addonmodules.php?module=zeeway&page=performance" class="btn btn-sm btn-default">
                    <i class="fas fa-chart-line"></i> Detailed Analytics
                </a>
                <button class="btn btn-sm btn-primary refresh-metrics">
                    <i class="fas fa-sync"></i> Refresh Metrics
                </button>
                <button class="btn btn-sm btn-info export-metrics">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        {else}
            <div class="no-metrics">
                <div class="no-metrics-icon">
                    <i class="fas fa-chart-line text-muted"></i>
                </div>
                <div class="no-metrics-message">
                    <h5>No Performance Data</h5>
                    <p>Performance metrics are not available yet. Data collection may take a few minutes to initialize.</p>
                </div>
                <div class="widget-actions">
                    <button class="btn btn-sm btn-primary refresh-metrics">
                        <i class="fas fa-sync"></i> Refresh Now
                    </button>
                </div>
            </div>
        {/if}
    </div>
{/if}

<style>
.performance-metrics {
    font-size: 0.9rem;
}

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.kpi-item {
    display: flex;
    align-items: center;
    padding: 12px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 6px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.kpi-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.kpi-icon {
    margin-right: 10px;
    font-size: 1.5rem;
}

.kpi-content {
    flex: 1;
}

.kpi-value {
    font-size: 1.4rem;
    font-weight: bold;
    color: #333;
    line-height: 1.2;
}

.kpi-label {
    font-size: 0.75rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 2px;
}

.kpi-sublabel {
    font-size: 0.7rem;
    color: #999;
}

.kpi-trend {
    font-size: 0.7rem;
    font-weight: 600;
    margin-top: 2px;
}

.trend-up {
    color: #d9534f;
}

.trend-down {
    color: #5cb85c;
}

.performance-charts {
    margin-bottom: 20px;
}

.chart-container {
    margin-bottom: 15px;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    padding: 10px;
    background: #fff;
}

.chart-title {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 8px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.chart-placeholder {
    position: relative;
    height: 120px;
    background: #f8f9fa;
    border-radius: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #666;
}

.chart-placeholder::before {
    content: "Chart will be rendered here";
    font-size: 0.8rem;
    font-style: italic;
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

.service-performance {
    margin-bottom: 20px;
}

.service-list {
    max-height: 200px;
    overflow-y: auto;
}

.service-item {
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
}

.service-item:last-child {
    border-bottom: none;
}

.service-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 6px;
}

.service-name {
    font-weight: 600;
    color: #333;
}

.service-count {
    font-size: 0.8rem;
    color: #666;
}

.service-metrics {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.metric-bar {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.metric-label {
    font-size: 0.7rem;
    color: #666;
}

.progress {
    height: 4px;
    background-color: #f0f0f0;
    border-radius: 2px;
    overflow: hidden;
}

.progress-xs {
    height: 3px;
}

.progress-bar {
    height: 100%;
    transition: width 0.3s ease;
}

.progress-bar-success {
    background-color: #5cb85c;
}

.progress-bar-warning {
    background-color: #f0ad4e;
}

.progress-bar-danger {
    background-color: #d9534f;
}

.system-resources {
    margin-bottom: 20px;
}

.resource-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px;
}

.resource-item {
    text-align: center;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 4px;
}

.resource-label {
    font-size: 0.7rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}

.resource-value {
    font-size: 1.1rem;
    font-weight: bold;
    color: #333;
    margin-bottom: 6px;
}

.no-metrics {
    text-align: center;
    padding: 40px 20px;
}

.no-metrics-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.no-metrics-message h5 {
    color: #666;
    margin-bottom: 8px;
}

.no-metrics-message p {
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

/* Loading animation for refreshing data */
.refresh-metrics.loading {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .kpi-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
    
    .kpi-item {
        padding: 8px;
    }
    
    .kpi-value {
        font-size: 1.2rem;
    }
    
    .service-metrics {
        grid-template-columns: 1fr;
        gap: 6px;
    }
    
    .resource-grid {
        grid-template-columns: 1fr;
        gap: 8px;
    }
}

@media (max-width: 480px) {
    .kpi-grid {
        grid-template-columns: 1fr;
    }
    
    .widget-actions {
        flex-direction: column;
        align-items: center;
    }
}
</style>
