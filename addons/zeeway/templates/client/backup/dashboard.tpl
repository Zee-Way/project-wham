<!-- Backup Status Dashboard Entry -->
<div class="client-backup-dashboard">
    <div class="row">
        {foreach $services as $service}
        <div class="col-md-6 col-lg-4">
            <div class="service-backup-card">
                <div class="card-header">
                    <h6 class="service-name">{$service.domain}</h6>
                    <small class="service-type">{$service.productname}</small>
                </div>
                <div class="card-body">
                    {if $service.backup_status.has_backups}
                        <div class="backup-status protected">
                            <div class="status-icon">
                                <i class="fa fa-shield-check text-success fa-2x"></i>
                            </div>
                            <div class="status-text">
                                <strong class="text-success">Protected</strong>
                                <br>
                                <small class="text-muted">{$service.backup_status.provider|ucfirst}</small>
                            </div>
                        </div>
                        {if $service.backup_status.last_backup}
                        <div class="last-backup">
                            <small class="text-muted">
                                Last backup: {$service.backup_status.last_backup|date_format:"%M %j"}
                            </small>
                        </div>
                        {/if}
                    {else}
                        <div class="backup-status unprotected">
                            <div class="status-icon">
                                <i class="fa fa-shield-slash text-warning fa-2x"></i>
                            </div>
                            <div class="status-text">
                                <strong class="text-warning">Not Protected</strong>
                                <br>
                                <small class="text-muted">Backup recommended</small>
                            </div>
                        </div>
                        {if $service.backup_status.cross_sell_widget}
                        <div class="backup-action">
                            <a href="{$service.backup_status.cross_sell_widget.order_url}" class="btn btn-warning btn-xs">
                                Add Protection
                            </a>
                        </div>
                        {/if}
                    {/if}
                </div>
                <div class="card-footer">
                    <a href="?action=backup_details&service={$service.id}" class="btn btn-default btn-sm">
                        <i class="fa fa-info-circle"></i> Details
                    </a>
                </div>
            </div>
        </div>
        {/foreach}
        
        {if !$services}
        <div class="col-md-12">
            <div class="alert alert-info text-center">
                <i class="fa fa-info-circle fa-2x"></i>
                <h5>No WordPress Services Found</h5>
                <p>You don't have any WordPress hosting services that support backup management.</p>
            </div>
        </div>
        {/if}
    </div>
</div>

<style>
.client-backup-dashboard {
    margin: 20px 0;
}

.service-backup-card {
    border: 1px solid #ddd;
    border-radius: 4px;
    margin-bottom: 20px;
    overflow: hidden;
}

.service-backup-card .card-header {
    background-color: #f5f5f5;
    padding: 10px 15px;
    border-bottom: 1px solid #ddd;
}

.service-backup-card .card-header h6 {
    margin: 0;
    font-weight: bold;
    font-size: 14px;
}

.service-backup-card .card-header .service-type {
    color: #666;
}

.service-backup-card .card-body {
    padding: 15px;
    min-height: 80px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.service-backup-card .card-footer {
    background-color: #f9f9f9;
    padding: 10px 15px;
    border-top: 1px solid #ddd;
    text-align: center;
}

.backup-status {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
}

.backup-status .status-icon {
    margin-right: 15px;
    flex-shrink: 0;
}

.backup-status .status-text {
    flex-grow: 1;
}

.last-backup {
    text-align: center;
    margin-top: 10px;
}

.backup-action {
    text-align: center;
    margin-top: 10px;
}

.backup-action .btn-xs {
    font-size: 11px;
    padding: 2px 8px;
}

@media (max-width: 768px) {
    .service-backup-card {
        margin-bottom: 15px;
    }
    
    .backup-status {
        flex-direction: column;
        text-align: center;
    }
    
    .backup-status .status-icon {
        margin-right: 0;
        margin-bottom: 10px;
    }
}
</style>
