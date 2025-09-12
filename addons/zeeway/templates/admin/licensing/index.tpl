<link rel="stylesheet" type="text/css" href="{$modulelink}../assets/css/admin-licensing.css" />
<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-admin">
    <!-- Navigation Breadcrumb -->
    <nav aria-label="breadcrumb" style="margin-bottom: 20px;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="addonmodules.php?module=zeeway&action=dashboard">
                    <i class="fa fa-dashboard"></i> Zee-Way Dashboard
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <i class="fa fa-key"></i> License Management
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>License Management</h3>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
            
            {if $bypass_active}
                <div class="alert alert-warning">
                    <i class="fa fa-exclamation-triangle"></i> 
                    <strong>License Bypass Active:</strong> License bypass is enabled. All license checks will pass.
                    <small class="text-muted">(Server: {$server_info.environment.host})</small>
                </div>
            {/if}
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                Licenses are validated against Zee-Way's licensing server using your server's IP address.
                <strong>Server IP:</strong> <code>{$server_info.server_ip}</code>
            </div>
        </div>
    </div>
    
    <!-- License Status Overview -->
    <div class="row" style="margin-bottom: 20px;">
        <div class="col-md-3">
            <div class="panel panel-success">
                <div class="panel-body text-center">
                    <h4 class="text-success">{$validation_stats.valid}</h4>
                    <small>Valid Licenses</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-warning">
                <div class="panel-body text-center">
                    <h4 class="text-warning">{$validation_stats.grace}</h4>
                    <small>Grace Period</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-danger">
                <div class="panel-body text-center">
                    <h4 class="text-danger">{$validation_stats.invalid}</h4>
                    <small>Invalid Licenses</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="panel panel-default">
                <div class="panel-body text-center">
                    <h4>{$validation_stats.total}</h4>
                    <small>Total Services</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- License Services -->
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Service Licenses</h4>
                    <div class="pull-right">
                        {if $can_manage}
                            <button type="button" class="btn btn-primary btn-sm" onclick="validateAllLicenses()">
                                <i class="fa fa-refresh"></i> Check All Now
                            </button>
                        {/if}
                        <button type="button" class="btn btn-info btn-sm" onclick="showConfiguration()">
                            <i class="fa fa-cogs"></i> Configuration
                        </button>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    <div class="row" id="license-cards">
                        {foreach $licenses as $service_type => $license}
                            {include file="admin/licensing/service-card.tpl" license=$license}
                        {/foreach}
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Server Information -->
    <div class="row">
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Server Information</h4>
                </div>
                <div class="panel-body">
                    <table class="table table-striped">
                        <tr>
                            <td><strong>Server IP Address:</strong></td>
                            <td><code>{$server_info.server_ip}</code></td>
                        </tr>
                        <tr>
                            <td><strong>Hostname:</strong></td>
                            <td><code>{$server_info.hostname}</code></td>
                        </tr>
                        <tr>
                            <td><strong>Environment:</strong></td>
                            <td>
                                <span class="label {if $server_info.environment.is_development}label-warning{else}label-success{/if}">
                                    {$server_info.environment.type}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Server Time:</strong></td>
                            <td>{$server_info.server_time}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Validation Settings</h4>
                </div>
                <div class="panel-body">
                    <table class="table table-striped">
                        <tr>
                            <td><strong>Validation Endpoint:</strong></td>
                            <td><code>{$validation_endpoint}</code></td>
                        </tr>
                        <tr>
                            <td><strong>Valid License Check:</strong></td>
                            <td>Every 24 hours</td>
                        </tr>
                        <tr>
                            <td><strong>Grace/Invalid Check:</strong></td>
                            <td>Every 1 hour</td>
                        </tr>
                        <tr>
                            <td><strong>Grace Period:</strong></td>
                            <td>72 hours</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Configuration Modal -->
<div class="modal fade" id="configurationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Licensing Configuration</h4>
            </div>
            <div class="modal-body" id="configuration-content">
                <div class="text-center">
                    <i class="fa fa-spinner fa-spin"></i> Loading configuration...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Validation Details Modal -->
<div class="modal fade" id="validationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Validation Details</h4>
            </div>
            <div class="modal-body" id="validation-content">
                <!-- Content populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="{$modulelink}../assets/js/admin-licensing.js"></script>
