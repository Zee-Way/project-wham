<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-client">
    <div class="row">
        <div class="col-md-12">
            <h3>Backup Protection</h3>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="panel {if $widget.urgency == 'high'}panel-danger{elseif $widget.urgency == 'medium'}panel-warning{else}panel-info{/if}">
                <div class="panel-heading">
                    <h4>
                        <i class="fa fa-shield"></i> {$widget.title}
                        {if $widget.urgency == 'high'}
                            <span class="label label-danger pull-right">High Priority</span>
                        {elseif $widget.urgency == 'medium'}
                            <span class="label label-warning pull-right">Recommended</span>
                        {/if}
                    </h4>
                </div>
                <div class="panel-body">
                    <div class="alert {if $widget.urgency == 'high'}alert-danger{elseif $widget.urgency == 'medium'}alert-warning{else}alert-info{/if}">
                        <p class="lead">{$widget.message}</p>
                    </div>
                    
                    <div class="service-info">
                        <h5>Service Details</h5>
                        <dl class="dl-horizontal">
                            <dt>Domain:</dt>
                            <dd><strong>{$widget.domain}</strong></dd>
                            <dt>Service ID:</dt>
                            <dd>{$service->id}</dd>
                            <dt>Plan:</dt>
                            <dd>{$service->product_name}</dd>
                            <dt>Status:</dt>
                            <dd>
                                {if $service->domainstatus == 'Active'}
                                    <span class="label label-success">Active</span>
                                {else}
                                    <span class="label label-default">{$service->domainstatus}</span>
                                {/if}
                            </dd>
                        </dl>
                    </div>
                    
                    <div class="backup-benefits">
                        <h5>Why You Need Backup Protection</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><i class="fa fa-check text-success"></i> <strong>Automatic Daily Backups</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>One-Click Restore</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>Malware Protection</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>Version History</strong></li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><i class="fa fa-check text-success"></i> <strong>File & Database Backup</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>Off-site Storage</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>24/7 Monitoring</strong></li>
                                    <li><i class="fa fa-check text-success"></i> <strong>Easy Management</strong></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="risk-scenarios">
                        <h5>What Could Go Wrong Without Backups?</h5>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="text-center">
                                    <i class="fa fa-bug fa-3x text-danger"></i>
                                    <h6>Malware Attacks</h6>
                                    <p class="small text-muted">Malicious code can corrupt your website files and database</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <i class="fa fa-exclamation-triangle fa-3x text-warning"></i>
                                    <h6>Human Errors</h6>
                                    <p class="small text-muted">Accidental deletions or incorrect modifications</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <i class="fa fa-server fa-3x text-info"></i>
                                    <h6>Server Issues</h6>
                                    <p class="small text-muted">Hardware failures or software corruption</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <h4>Available Backup Solutions</h4>
                </div>
                <div class="panel-body">
                    {if $widget.products|@count > 0}
                        {foreach $widget.products as $product}
                            <div class="backup-product">
                                <h5>{$product->name}</h5>
                                {if $product->description}
                                    <p class="small text-muted">{$product->description}</p>
                                {/if}
                                
                                <div class="text-center" style="margin: 15px 0;">
                                    <a href="cart.php?a=add&pid={$product->id}" class="btn btn-success btn-block">
                                        <i class="fa fa-shopping-cart"></i> Order Now
                                    </a>
                                </div>
                            </div>
                            
                            {if !$smarty.foreach.products.last}<hr>{/if}
                        {/foreach}
                    {else}
                        <div class="alert alert-warning">
                            <p>No backup products are currently available. Please contact support for backup options.</p>
                            <a href="submitticket.php?step=2&deptid=1" class="btn btn-warning btn-sm">
                                <i class="fa fa-ticket"></i> Contact Support
                            </a>
                        </div>
                    {/if}
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Need Help?</h4>
                </div>
                <div class="panel-body">
                    <p>Have questions about backup protection?</p>
                    
                    <button type="button" class="btn btn-info btn-block" onclick="openSupportChat()">
                        <i class="fa fa-comments"></i> Chat with Support
                    </button>
                    
                    <a href="submitticket.php?step=2&deptid=1" class="btn btn-default btn-block">
                        <i class="fa fa-ticket"></i> Create Support Ticket
                    </a>
                    
                    <a href="knowledgebase.php?action=displaycat&catid=backup" class="btn btn-link btn-block">
                        <i class="fa fa-book"></i> Backup Knowledge Base
                    </a>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>Current Service Status</h4>
                </div>
                <div class="panel-body">
                    <button type="button" class="btn btn-primary btn-block" onclick="runHealthCheck()">
                        <i class="fa fa-stethoscope"></i> Run Health Check
                    </button>
                    
                    <button type="button" class="btn btn-default btn-block" onclick="refreshBackupStatus()">
                        <i class="fa fa-refresh"></i> Refresh Backup Status
                    </button>
                    
                    <a href="clientarea.php?action=productdetails&id={$service->id}" class="btn btn-info btn-block">
                        <i class="fa fa-cog"></i> Manage Service
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Frequently Asked Questions</h4>
                </div>
                <div class="panel-body">
                    <div class="panel-group" id="faq-accordion">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h6 class="panel-title">
                                    <a data-toggle="collapse" data-parent="#faq-accordion" href="#faq1">
                                        How often are backups created?
                                    </a>
                                </h6>
                            </div>
                            <div id="faq1" class="panel-collapse collapse">
                                <div class="panel-body">
                                    Automatic backups are created daily at optimal times to minimize impact on your website performance. You can also create manual backups at any time.
                                </div>
                            </div>
                        </div>
                        
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h6 class="panel-title">
                                    <a data-toggle="collapse" data-parent="#faq-accordion" href="#faq2">
                                        How long are backups retained?
                                    </a>
                                </h6>
                            </div>
                            <div id="faq2" class="panel-collapse collapse">
                                <div class="panel-body">
                                    Backup retention varies by plan. Most plans include 30 days of backup history, with premium options offering extended retention periods.
                                </div>
                            </div>
                        </div>
                        
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h6 class="panel-title">
                                    <a data-toggle="collapse" data-parent="#faq-accordion" href="#faq3">
                                        Can I restore individual files?
                                    </a>
                                </h6>
                            </div>
                            <div id="faq3" class="panel-collapse collapse">
                                <div class="panel-body">
                                    Yes! Our backup solution allows you to restore your entire website or select individual files and folders as needed.
                                </div>
                            </div>
                        </div>
                        
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h6 class="panel-title">
                                    <a data-toggle="collapse" data-parent="#faq-accordion" href="#faq4">
                                        What if I already have a backup solution?
                                    </a>
                                </h6>
                            </div>
                            <div id="faq4" class="panel-collapse collapse">
                                <div class="panel-body">
                                    Additional backup protection is always beneficial! Our solution integrates seamlessly and provides an extra layer of security for your website.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
{literal}
var serviceId = {/literal}{$service->id}{literal};

function openSupportChat() {
    // Integration with support chat system
    if (typeof window.openSupportChat === 'function') {
        window.openSupportChat();
    } else {
        // Fallback to ticket creation
        window.location.href = 'submitticket.php?step=2&deptid=1&subject=Backup Protection Inquiry for Service ' + serviceId;
    }
}

function runHealthCheck() {
    showLoading('Running health check...');
    
    $.post('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=run_diagnostics', {
        service_id: serviceId
    }, function(data) {
        hideLoading();
        if (data.success) {
            var status = data.overall_status;
            var message = 'Health check completed. Status: ' + status.toUpperCase();
            
            if (status === 'success') {
                alert(message + '\n\nYour service is healthy, but backup protection is still recommended for complete security.');
            } else {
                alert(message + '\n\nIssues were detected. Backup protection becomes even more important when problems occur.');
            }
        } else {
            alert('Health check failed: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Health check request failed. Please try again.');
    });
}

function refreshBackupStatus() {
    showLoading('Checking current backup status...');
    
    $.get('clientarea.php?action=productdetails&id=' + serviceId + '&modop=custom&a=zeeway&action=ajax&method=refresh_backup_status&service_id=' + serviceId, function(data) {
        hideLoading();
        if (data.success) {
            if (data.status.provider !== 'none') {
                alert('Great news! Backup protection is now active for your service.');
                location.reload();
            } else {
                alert('Backup status confirmed: No backup protection currently active.\n\nConsider enabling backup protection to secure your website data.');
            }
        } else {
            alert('Failed to check backup status: ' + data.error);
        }
    }).fail(function() {
        hideLoading();
        alert('Backup status check failed. Please try again.');
    });
}

function showLoading(message) {
    if (!$('#loading-overlay').length) {
        $('body').append('<div id="loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; display: flex; align-items: center; justify-content: center;"><div style="background: white; padding: 20px; border-radius: 5px;"><i class="fa fa-spinner fa-spin"></i> ' + message + '</div></div>');
    }
}

function hideLoading() {
    $('#loading-overlay').remove();
}

// Auto-scroll to top on page load
$(document).ready(function() {
    $('html, body').animate({ scrollTop: 0 }, 500);
});
{/literal}
</script>
