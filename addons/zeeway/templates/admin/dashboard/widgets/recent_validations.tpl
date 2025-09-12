{* Recent Validations Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="recent-validations">
        {if $widget_data.validations && count($widget_data.validations) > 0}
            <div class="validations-list">
                {foreach $widget_data.validations as $validation}
                    <div class="validation-item status-{$validation.status}">
                        <div class="validation-status">
                            {if $validation.status == 'success'}
                                <i class="fas fa-check-circle text-success"></i>
                            {elseif $validation.status == 'failed'}
                                <i class="fas fa-times-circle text-danger"></i>
                            {elseif $validation.status == 'warning'}
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                            {else}
                                <i class="fas fa-question-circle text-muted"></i>
                            {/if}
                        </div>
                        <div class="validation-content">
                            <div class="validation-service">
                                <span class="service-type">{$validation.service_type}</span>
                                <span class="license-code">{$validation.license_code|truncate:20:"..."}</span>
                            </div>
                            <div class="validation-details">
                                <span class="validation-time">{$validation.validated_at|date_format:"%H:%M:%S"}</span>
                                {if $validation.response_time}
                                    <span class="response-time">{$validation.response_time}ms</span>
                                {/if}
                                {if $validation.server_ip}
                                    <span class="server-ip">{$validation.server_ip}</span>
                                {/if}
                            </div>
                            {if $validation.message}
                                <div class="validation-message">{$validation.message}</div>
                            {/if}
                        </div>
                        <div class="validation-actions">
                            <button class="btn btn-xs btn-default view-details" 
                                    data-license-id="{$validation.license_id}"
                                    title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            {if $validation.status == 'failed'}
                                <button class="btn btn-xs btn-primary retry-validation" 
                                        data-license-id="{$validation.license_id}"
                                        title="Retry Validation">
                                    <i class="fas fa-redo"></i>
                                </button>
                            {/if}
                        </div>
                    </div>
                {/foreach}
            </div>

            {* Validation Statistics *}
            <div class="validation-stats">
                <div class="stats-row">
                    <div class="stat-item">
                        <span class="stat-label">Success Rate</span>
                        <span class="stat-value success-rate">
                            {$widget_data.stats.success_rate|default:0}%
                        </span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Avg Response</span>
                        <span class="stat-value response-time">
                            {$widget_data.stats.avg_response_time|default:0}ms
                        </span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Last Hour</span>
                        <span class="stat-value validation-count">
                            {$widget_data.stats.validations_last_hour|default:0}
                        </span>
                    </div>
                </div>
            </div>

            {* Widget Actions *}
            <div class="widget-actions">
                <a href="addonmodules.php?module=zeeway&page=validation-history" class="btn btn-sm btn-default">
                    <i class="fas fa-history"></i> View History
                </a>
                <button class="btn btn-sm btn-primary run-validation">
                    <i class="fas fa-play"></i> Run Validation
                </button>
            </div>
        {else}
            <div class="no-validations">
                <div class="no-validations-icon">
                    <i class="fas fa-clock text-muted"></i>
                </div>
                <div class="no-validations-message">
                    <h5>No Recent Validations</h5>
                    <p>No license validations have been performed recently.</p>
                </div>
                <div class="widget-actions">
                    <button class="btn btn-sm btn-primary run-validation">
                        <i class="fas fa-play"></i> Run Validation Now
                    </button>
                </div>
            </div>
        {/if}
    </div>
{/if}

<style>
.recent-validations {
    font-size: 0.9rem;
}

.validations-list {
    max-height: 350px;
    overflow-y: auto;
    margin-bottom: 15px;
}

.validation-item {
    display: flex;
    align-items: flex-start;
    padding: 10px 0;
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s ease;
}

.validation-item:hover {
    background-color: #f8f9fa;
    margin: 0 -10px;
    padding: 10px;
    border-radius: 4px;
}

.validation-item:last-child {
    border-bottom: none;
}

.validation-status {
    margin-right: 12px;
    margin-top: 2px;
    font-size: 1.1rem;
}

.validation-content {
    flex: 1;
    min-width: 0;
}

.validation-service {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 4px;
}

.service-type {
    font-weight: 600;
    color: #333;
}

.license-code {
    font-family: 'Courier New', monospace;
    background: #f0f0f0;
    padding: 2px 5px;
    border-radius: 3px;
    font-size: 0.8rem;
    color: #666;
}

.validation-details {
    display: flex;
    gap: 12px;
    margin-bottom: 4px;
    font-size: 0.8rem;
    color: #666;
}

.validation-time {
    font-weight: 500;
}

.response-time {
    color: #5bc0de;
}

.server-ip {
    font-family: 'Courier New', monospace;
    background: #f8f9fa;
    padding: 1px 4px;
    border-radius: 2px;
}

.validation-message {
    font-size: 0.8rem;
    color: #666;
    font-style: italic;
    margin-top: 4px;
}

.validation-actions {
    margin-left: 10px;
    display: flex;
    gap: 4px;
}

.validation-stats {
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    padding: 12px;
    margin-bottom: 15px;
}

.stats-row {
    display: flex;
    justify-content: space-around;
    text-align: center;
}

.stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.stat-label {
    font-size: 0.75rem;
    color: #666;
    margin-bottom: 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stat-value {
    font-size: 1.1rem;
    font-weight: bold;
    color: #333;
}

.success-rate {
    color: #5cb85c;
}

.response-time {
    color: #5bc0de;
}

.validation-count {
    color: #337ab7;
}

.no-validations {
    text-align: center;
    padding: 40px 20px;
}

.no-validations-icon {
    font-size: 3rem;
    margin-bottom: 15px;
}

.no-validations-message h5 {
    color: #666;
    margin-bottom: 8px;
}

.no-validations-message p {
    color: #999;
    margin-bottom: 20px;
}

.widget-actions {
    border-top: 1px solid #f0f0f0;
    padding-top: 12px;
    display: flex;
    gap: 8px;
    justify-content: center;
}

/* Status-specific styling */
.validation-item.status-success .validation-status {
    color: #5cb85c;
}

.validation-item.status-failed .validation-status {
    color: #d9534f;
}

.validation-item.status-warning .validation-status {
    color: #f0ad4e;
}

/* Scrollbar styling */
.validations-list::-webkit-scrollbar {
    width: 6px;
}

.validations-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.validations-list::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 3px;
}

.validations-list::-webkit-scrollbar-thumb:hover {
    background: #aaa;
}

/* Animation for new validations */
@keyframes validationFadeIn {
    from {
        opacity: 0;
        transform: translateX(-10px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.validation-item.new {
    animation: validationFadeIn 0.4s ease-out;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .validation-details {
        flex-direction: column;
        gap: 4px;
    }
    
    .stats-row {
        flex-direction: column;
        gap: 10px;
    }
}
</style>
