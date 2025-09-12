{* Critical Alerts Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="critical-alerts">
        {if $widget_data.alerts && count($widget_data.alerts) > 0}
            <div class="alerts-list">
                {foreach $widget_data.alerts as $alert}
                    <div class="alert-item severity-{$alert.severity}">
                        <div class="alert-icon">
                            {if $alert.severity == 'critical'}
                                <i class="fas fa-exclamation-circle text-danger"></i>
                            {elseif $alert.severity == 'high'}
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                            {else}
                                <i class="fas fa-info-circle text-info"></i>
                            {/if}
                        </div>
                        <div class="alert-content">
                            <div class="alert-title">{$alert.title}</div>
                            <div class="alert-message">{$alert.message}</div>
                            <div class="alert-meta">
                                <span class="alert-time">{$alert.created_at|date_format:"%H:%M"}</span>
                                {if $alert.service_type}
                                    <span class="alert-service">{$alert.service_type}</span>
                                {/if}
                            </div>
                        </div>
                        <div class="alert-actions">
                            {if $alert.action_url}
                                <a href="{$alert.action_url}" class="btn btn-xs btn-primary">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            {/if}
                            <button class="btn btn-xs btn-default dismiss-alert" data-alert-id="{$alert.id}">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                {/foreach}
            </div>

            {* Alert Summary *}
            <div class="alerts-summary">
                <div class="summary-stats">
                    <div class="summary-item">
                        <span class="summary-count critical">{$widget_data.summary.critical|default:0}</span>
                        <span class="summary-label">Critical</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-count high">{$widget_data.summary.high|default:0}</span>
                        <span class="summary-label">High</span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-count medium">{$widget_data.summary.medium|default:0}</span>
                        <span class="summary-label">Medium</span>
                    </div>
                </div>
            </div>

            {* View All Alerts *}
            <div class="widget-actions">
                <a href="addonmodules.php?module=zeeway&page=alerts" class="btn btn-sm btn-default">
                    <i class="fas fa-list"></i> View All Alerts
                </a>
                <button class="btn btn-sm btn-primary refresh-alerts">
                    <i class="fas fa-sync"></i> Refresh
                </button>
            </div>
        {else}
            <div class="no-alerts">
                <div class="no-alerts-icon">
                    <i class="fas fa-check-circle text-success"></i>
                </div>
                <div class="no-alerts-message">
                    <h5>All Clear!</h5>
                    <p>No critical alerts at this time.</p>
                </div>
                <div class="no-alerts-meta">
                    Last checked: {$widget_data.last_check|default:$smarty.now|date_format:"%H:%M:%S"}
                </div>
            </div>
        {/if}
    </div>
{/if}

<style>
.critical-alerts {
    max-height: 400px;
    overflow-y: auto;
}

.alerts-list {
    margin-bottom: 15px;
}

.alert-item {
    display: flex;
    align-items: flex-start;
    padding: 12px;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    margin-bottom: 10px;
    background: #fff;
    transition: all 0.2s ease;
}

.alert-item:hover {
    border-color: #ccc;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.alert-item.severity-critical {
    border-left: 4px solid #d9534f;
    background: #fef9f9;
}

.alert-item.severity-high {
    border-left: 4px solid #f0ad4e;
    background: #fffcf5;
}

.alert-item.severity-medium {
    border-left: 4px solid #5bc0de;
    background: #f8fcfe;
}

.alert-icon {
    margin-right: 12px;
    margin-top: 2px;
    font-size: 1.1rem;
}

.alert-content {
    flex: 1;
    min-width: 0;
}

.alert-title {
    font-weight: 600;
    font-size: 0.9rem;
    color: #333;
    margin-bottom: 4px;
}

.alert-message {
    font-size: 0.85rem;
    color: #666;
    line-height: 1.4;
    margin-bottom: 6px;
}

.alert-meta {
    display: flex;
    gap: 10px;
    font-size: 0.75rem;
    color: #999;
}

.alert-service {
    background: #f0f0f0;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
}

.alert-actions {
    margin-left: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.alerts-summary {
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    padding: 12px;
    margin-bottom: 15px;
}

.summary-stats {
    display: flex;
    justify-content: space-around;
    text-align: center;
}

.summary-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.summary-count {
    font-size: 1.2rem;
    font-weight: bold;
    margin-bottom: 4px;
}

.summary-count.critical { color: #d9534f; }
.summary-count.high { color: #f0ad4e; }
.summary-count.medium { color: #5bc0de; }

.summary-label {
    font-size: 0.75rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.no-alerts {
    text-align: center;
    padding: 30px 20px;
}

.no-alerts-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.no-alerts-message h5 {
    color: #5cb85c;
    margin-bottom: 8px;
}

.no-alerts-message p {
    color: #666;
    margin-bottom: 15px;
}

.no-alerts-meta {
    font-size: 0.8rem;
    color: #999;
}

.widget-actions {
    border-top: 1px solid #f0f0f0;
    padding-top: 12px;
    display: flex;
    gap: 8px;
    justify-content: center;
}

/* Scrollbar styling */
.critical-alerts::-webkit-scrollbar {
    width: 6px;
}

.critical-alerts::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.critical-alerts::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.critical-alerts::-webkit-scrollbar-thumb:hover {
    background: #aaa;
}

/* Animation for new alerts */
@keyframes alertFadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-item.new {
    animation: alertFadeIn 0.3s ease-out;
}
</style>
