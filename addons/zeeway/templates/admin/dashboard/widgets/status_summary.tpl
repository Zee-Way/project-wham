{* Status Summary Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="status-summary">
        {* Overall Health Indicator *}
        <div class="health-indicator">
            <div class="health-circle {$widget_data.overall_health.status|default:'unknown'}">
                <div class="health-percentage">
                    {$widget_data.overall_health.percentage|default:0}%
                </div>
                <div class="health-label">System Health</div>
            </div>
        </div>

        {* Status Breakdown *}
        <div class="status-breakdown">
            <div class="row">
                <div class="col-md-6">
                    <div class="status-item">
                        <div class="status-count valid">
                            {$widget_data.status_counts.valid|default:0}
                        </div>
                        <div class="status-label">
                            <i class="fas fa-check-circle text-success"></i>
                            Valid Licenses
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="status-item">
                        <div class="status-count grace">
                            {$widget_data.status_counts.grace|default:0}
                        </div>
                        <div class="status-label">
                            <i class="fas fa-clock text-warning"></i>
                            Grace Period
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="status-item">
                        <div class="status-count invalid">
                            {$widget_data.status_counts.invalid|default:0}
                        </div>
                        <div class="status-label">
                            <i class="fas fa-times-circle text-danger"></i>
                            Invalid Licenses
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="status-item">
                        <div class="status-count suspended">
                            {$widget_data.status_counts.suspended|default:0}
                        </div>
                        <div class="status-label">
                            <i class="fas fa-pause-circle text-muted"></i>
                            Suspended
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {* Service Type Summary *}
        {if $widget_data.validation_stats}
            <div class="validation-stats-summary">
                <h5>Validation Statistics</h5>
                <div class="validation-stats-list">
                    <div class="stat-item">
                        <span class="stat-name">Success Rate</span>
                        <span class="stat-value badge badge-{if $widget_data.validation_stats.success_rate >= 95}success{elseif $widget_data.validation_stats.success_rate >= 80}warning{else}danger{/if}">
                            {$widget_data.validation_stats.success_rate|default:0}%
                        </span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-name">Avg Response Time</span>
                        <span class="stat-value badge badge-info">
                            {$widget_data.validation_stats.avg_response_time|default:0}ms
                        </span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-name">Last 24h Validations</span>
                        <span class="stat-value badge badge-primary">
                            {$widget_data.validation_stats.validations_24h|default:0}
                        </span>
                    </div>
                </div>
            </div>
        {/if}

        {* Quick Actions *}
        <div class="widget-actions">
            <button class="btn btn-sm btn-primary validate-license-btn">
                <i class="fas fa-check"></i> Validate License
            </button>
            <a href="addonmodules.php?module=zeeway&page=validation-history" class="btn btn-sm btn-info">
                <i class="fas fa-history"></i> View History
            </a>
        </div>
    </div>
{/if}

<style>
.status-summary {
    text-align: center;
}

.health-indicator {
    margin-bottom: 25px;
}

.health-circle {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    display: inline-flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    position: relative;
    border: 4px solid;
    background: rgba(255,255,255,0.1);
}

.health-circle.excellent {
    border-color: #5cb85c;
    color: #5cb85c;
}

.health-circle.good {
    border-color: #5bc0de;
    color: #5bc0de;
}

.health-circle.warning {
    border-color: #f0ad4e;
    color: #f0ad4e;
}

.health-circle.critical {
    border-color: #d9534f;
    color: #d9534f;
}

.health-circle.unknown {
    border-color: #999;
    color: #999;
}

.health-percentage {
    font-size: 1.8rem;
    font-weight: bold;
    line-height: 1;
}

.health-label {
    font-size: 0.8rem;
    margin-top: 5px;
    opacity: 0.8;
}

.status-breakdown {
    margin-bottom: 20px;
}

.status-item {
    text-align: center;
    padding: 10px;
}

.status-count {
    font-size: 1.5rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.status-label {
    font-size: 0.85rem;
    color: #666;
}

.service-types-summary {
    margin-bottom: 20px;
    text-align: left;
}

.service-types-summary h5 {
    margin-bottom: 10px;
    color: #333;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.service-types-list {
    max-height: 120px;
    overflow-y: auto;
}

.service-type-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    border-bottom: 1px solid #f0f0f0;
}

.service-type-item:last-child {
    border-bottom: none;
}

.service-type-name {
    font-size: 0.85rem;
}

.service-type-count {
    font-size: 0.75rem;
}

.widget-actions {
    border-top: 1px solid #f0f0f0;
    padding-top: 15px;
    display: flex;
    gap: 10px;
    justify-content: center;
}

.validate-all-btn:hover {
    background-color: #449d44;
}
</style>
