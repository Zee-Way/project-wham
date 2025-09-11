<div class="client-backup-details">
    <div class="page-header">
        <h2><i class="fa fa-shield-alt"></i> Backup Protection Details</h2>
        <p class="lead">Comprehensive backup status for your service</p>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            
            <!-- Current Protection Status -->
            <div class="panel panel-{if $backup_status.has_backups}success{else}warning{/if}">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-{if $backup_status.has_backups}shield-check{else}shield-slash{/if}"></i>
                        Protection Status
                    </h3>
                </div>
                <div class="panel-body">
                    {if $backup_status.has_backups}
                        <div class="backup-protected-details">
                            <h4 class="text-success">
                                <i class="fa fa-check-circle"></i> Your website is protected
                            </h4>
                            <p>Your data is being backed up automatically using <strong>{$backup_status.provider|ucfirst}</strong> backup service.</p>
                            
                            <div class="backup-info mt-3">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Backup Provider</h6>
                                        <p class="text-muted">{$backup_status.provider|ucfirst}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Last Backup</h6>
                                        <p class="text-muted">
                                            {if $backup_status.last_backup}
                                                {$backup_status.last_backup|date_format:"%M %j, %Y at %H:%i"}
                                            {else}
                                                Information not available
                                            {/if}
                                        </p>
                                    </div>
                                </div>
                                
                                {if $backup_status.backup_details}
                                <div class="row mt-3">
                                    <div class="col-md-6">
                                        <h6>Backup Frequency</h6>
                                        <p class="text-muted">{$backup_status.backup_details.frequency}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Retention Period</h6>
                                        <p class="text-muted">{$backup_status.backup_details.retention}</p>
                                    </div>
                                </div>
                                
                                {if $backup_status.backup_details.features}
                                <div class="backup-features mt-3">
                                    <h6>Backup Features</h6>
                                    <ul class="list-unstyled">
                                        {foreach $backup_status.backup_details.features as $feature}
                                        <li><i class="fa fa-check text-success"></i> {$feature}</li>
                                        {/foreach}
                                    </ul>
                                </div>
                                {/if}
                                {/if}
                            </div>
                        </div>
                    {else}
                        <div class="backup-unprotected-details">
                            <h4 class="text-warning">
                                <i class="fa fa-exclamation-triangle"></i> Your website is not protected
                            </h4>
                            <p>We couldn't detect any backup protection for your website. Your data may be at risk.</p>
                            
                            <div class="alert alert-warning">
                                <h6><i class="fa fa-info-circle"></i> Why you need backup protection:</h6>
                                <ul>
                                    <li>Protects against data loss from hardware failures</li>
                                    <li>Safeguards against malware and cyber attacks</li>
                                    <li>Enables quick recovery from accidental changes</li>
                                    <li>Provides peace of mind for your business</li>
                                </ul>
                            </div>
                        </div>
                    {/if}
                </div>
            </div>
            
            <!-- Recent Backup Activity (if protected) -->
            {if $backup_status.has_backups && $backup_status.recent_activity}
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-history"></i> Recent Backup Activity
                    </h3>
                </div>
                <div class="panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Size</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                {foreach $backup_status.recent_activity as $activity}
                                <tr>
                                    <td>{$activity.date|date_format:"%M %j, %Y"}</td>
                                    <td>
                                        <span class="label label-{if $activity.status == 'success'}success{elseif $activity.status == 'warning'}warning{else}danger{/if}">
                                            {$activity.status|ucfirst}
                                        </span>
                                    </td>
                                    <td>{$activity.size|default:'N/A'}</td>
                                    <td>{$activity.notes|default:'-'}</td>
                                </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            {/if}
            
        </div>
        
        <div class="col-md-4">
            
            <!-- Quick Actions -->
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-bolt"></i> Quick Actions
                    </h3>
                </div>
                <div class="panel-body">
                    {if $backup_status.has_backups}
                        <div class="btn-group-vertical btn-block">
                            {if $backup_status.can_restore}
                            <a href="?action=backup_restore&service={$service_id}" class="btn btn-warning">
                                <i class="fa fa-undo"></i> Request Restore
                            </a>
                            {/if}
                            <a href="?action=backup_download&service={$service_id}" class="btn btn-info">
                                <i class="fa fa-download"></i> Download Backup
                            </a>
                            <a href="mailto:support@example.com?subject=Backup Support for Service {$service_id}" class="btn btn-default">
                                <i class="fa fa-envelope"></i> Contact Support
                            </a>
                        </div>
                    {else}
                        <div class="btn-group-vertical btn-block">
                            {if $backup_status.cross_sell_widget}
                            <a href="{$backup_status.cross_sell_widget.order_url}" class="btn btn-success">
                                <i class="fa fa-plus"></i> Add Backup Protection
                            </a>
                            {/if}
                            <a href="mailto:support@example.com?subject=Backup Information for Service {$service_id}" class="btn btn-info">
                                <i class="fa fa-question-circle"></i> Learn More
                            </a>
                        </div>
                    {/if}
                </div>
            </div>
            
            <!-- Backup Recommendations -->
            {if $backup_status.recommendations}
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-lightbulb"></i> Recommendations
                    </h3>
                </div>
                <div class="panel-body">
                    {foreach $backup_status.recommendations as $rec}
                    <div class="alert alert-{if $rec.type == 'critical'}danger{elseif $rec.type == 'warning'}warning{else}info{/if} alert-sm">
                        <h6>{$rec.title}</h6>
                        <p>{$rec.description}</p>
                    </div>
                    {/foreach}
                </div>
            </div>
            {/if}
            
            <!-- Support Contact -->
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">
                        <i class="fa fa-support"></i> Need Help?
                    </h3>
                </div>
                <div class="panel-body">
                    <p>Our support team is available 24/7 to help with backup-related questions.</p>
                    <a href="mailto:support@example.com" class="btn btn-default btn-sm btn-block">
                        <i class="fa fa-envelope"></i> Contact Support
                    </a>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Navigation -->
    <div class="row">
        <div class="col-md-12 text-center">
            <a href="?action=service_details&id={$service_id}" class="btn btn-default">
                <i class="fa fa-arrow-left"></i> Back to Service Details
            </a>
        </div>
    </div>
    
</div>

<style>
.client-backup-details .page-header {
    padding-bottom: 20px;
    margin-bottom: 30px;
    border-bottom: 1px solid #eee;
}

.backup-info h6 {
    margin-bottom: 5px;
    font-weight: bold;
}

.backup-features ul {
    margin-bottom: 0;
}

.backup-features li {
    padding: 2px 0;
}

.btn-group-vertical .btn {
    margin-bottom: 5px;
}

.alert-sm {
    padding: 8px 12px;
    margin-bottom: 10px;
}

.alert-sm h6 {
    margin-top: 0;
    margin-bottom: 5px;
}

.alert-sm p {
    margin-bottom: 0;
    font-size: 13px;
}

@media (max-width: 768px) {
    .client-backup-details .col-md-4 {
        margin-top: 20px;
    }
}
</style>
