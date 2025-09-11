<div class="widget backup-status-widget">
    <div class="widget-header">
        <h4><i class="fa fa-shield-alt"></i> Backup Protection Status</h4>
    </div>
    <div class="widget-content">
        
        {if $backup_data.has_backups}
            <!-- Service has backup protection -->
            <div class="backup-protected">
                <div class="row">
                    <div class="col-md-8">
                        <div class="backup-status">
                            <h5 class="text-success">
                                <i class="fa fa-check-circle"></i> Protected
                            </h5>
                            <p>Your website is protected with <strong>{$backup_data.provider|ucfirst}</strong> backup service.</p>
                            {if $backup_data.last_backup}
                            <small class="text-muted">
                                Last backup: {$backup_data.last_backup|date_format:"%M %j, %Y"}
                            </small>
                            {/if}
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        <span class="backup-indicator success">
                            <i class="fa fa-shield-check fa-3x"></i>
                        </span>
                    </div>
                </div>
                
                {if $backup_data.backup_details}
                <div class="backup-details mt-3">
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Backup Frequency:</strong><br>
                            <span class="text-muted">{$backup_data.backup_details.frequency}</span>
                        </div>
                        <div class="col-md-6">
                            <strong>Retention:</strong><br>
                            <span class="text-muted">{$backup_data.backup_details.retention}</span>
                        </div>
                    </div>
                </div>
                {/if}
            </div>
        {else}
            <!-- Service needs backup protection -->
            <div class="backup-unprotected">
                <div class="row">
                    <div class="col-md-8">
                        <div class="backup-status">
                            <h5 class="text-warning">
                                <i class="fa fa-exclamation-triangle"></i> Not Protected
                            </h5>
                            <p>Your website is not currently protected by backup services. Consider adding backup protection to safeguard your data.</p>
                        </div>
                    </div>
                    <div class="col-md-4 text-right">
                        <span class="backup-indicator warning">
                            <i class="fa fa-shield-slash fa-3x"></i>
                        </span>
                    </div>
                </div>
                
                {if $backup_data.cross_sell_widget}
                <div class="backup-cross-sell mt-3">
                    <hr>
                    <div class="alert alert-info">
                        <h6><i class="fa fa-lightbulb"></i> Protect Your Data</h6>
                        <p>Add backup protection starting at <strong>${$backup_data.cross_sell_widget.monthly_price}/month</strong></p>
                        <div class="text-center">
                            <a href="{$backup_data.cross_sell_widget.order_url}" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus"></i> Add Backup Protection
                            </a>
                        </div>
                    </div>
                </div>
                {/if}
            </div>
        {/if}
        
    </div>
    
    <div class="widget-footer">
        <div class="row">
            <div class="col-md-6">
                {if $backup_data.has_backups}
                <a href="?action=backup_details&service={$service_id}" class="btn btn-default btn-sm">
                    <i class="fa fa-info-circle"></i> View Details
                </a>
                {/if}
            </div>
            <div class="col-md-6 text-right">
                <small class="text-muted">
                    Last checked: {if $backup_data.last_checked}{$backup_data.last_checked|date_format:"%M %j"}{else}Never{/if}
                </small>
            </div>
        </div>
    </div>
</div>

<style>
.backup-status-widget {
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 20px;
}

.backup-status-widget .widget-header {
    background-color: #f5f5f5;
    padding: 10px 15px;
    border-bottom: 1px solid #ddd;
    border-radius: 4px 4px 0 0;
}

.backup-status-widget .widget-header h4 {
    margin: 0;
    font-size: 16px;
}

.backup-status-widget .widget-content {
    padding: 15px;
}

.backup-status-widget .widget-footer {
    background-color: #f9f9f9;
    padding: 10px 15px;
    border-top: 1px solid #ddd;
    border-radius: 0 0 4px 4px;
}

.backup-indicator {
    opacity: 0.7;
}

.backup-indicator.success {
    color: #5cb85c;
}

.backup-indicator.warning {
    color: #f0ad4e;
}

.backup-details {
    font-size: 14px;
}

.backup-cross-sell .alert {
    margin-bottom: 0;
}

@media (max-width: 768px) {
    .backup-status-widget .backup-indicator {
        text-align: center !important;
        margin-top: 10px;
    }
}
</style>
