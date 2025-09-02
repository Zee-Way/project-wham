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
                <i class="fa fa-shield"></i> Admin Permissions
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Admin Permissions</h3>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
            
            {if $smarty.session.zeeway_error}
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_error}
                </div>
            {/if}
            
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> These permissions control which admin features are available by default. 
                Super admins (Role ID 1) automatically have all permissions regardless of these settings.
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <form method="post" action="addonmodules.php?module=zeeway&action=permissions">
                <input type="hidden" name="token" value="{$token}">
                <input type="hidden" name="subaction" value="update_permissions">
                
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4>Permission Settings</h4>
                    </div>
                    <div class="panel-body">
                        {if $categorizedPermissions|@count > 0}
                            {foreach $categorizedPermissions as $category => $perms}
                                <div class="permission-category">
                                    <h5>{$category|ucfirst} Permissions</h5>
                                    <div class="permission-group">
                                        {foreach $perms as $perm}
                                            <div class="form-group">
                                                <label class="control-label">
                                                    <input type="checkbox" 
                                                           name="permissions[{$perm->perm_key}]" 
                                                           value="1"
                                                           {if $perm->default_enabled}checked{/if}>
                                                    {$perm->label}
                                                </label>
                                                <p class="help-block">
                                                    <code>{$perm->perm_key}</code>
                                                    {if $perm->perm_key == 'zeeway.manageAccounts'}
                                                        - Full access to LogicBoxes account management
                                                    {elseif $perm->perm_key == 'zeeway.managePricing'}
                                                        - Access to pricing rules and margin settings
                                                    {elseif $perm->perm_key == 'zeeway.runHealth'}
                                                        - Ability to run health checks and view monitoring
                                                    {elseif $perm->perm_key == 'zeeway.useSnippets'}
                                                        - Access to view and use smart snippets
                                                    {elseif $perm->perm_key == 'zeeway.editSnippets'}
                                                        - Ability to create and edit smart snippets
                                                    {elseif $perm->perm_key == 'zeeway.viewSecrets'}
                                                        - Access to view stored secrets
                                                    {elseif $perm->perm_key == 'zeeway.editSecrets'}
                                                        - Ability to create, edit, and rotate secrets
                                                    {elseif $perm->perm_key == 'zeeway.viewWordPress'}
                                                        - Access to WordPress connection management
                                                    {else}
                                                        - {$perm->label} functionality
                                                    {/if}
                                                </p>
                                            </div>
                                        {/foreach}
                                    </div>
                                </div>
                                <hr>
                            {/foreach}
                        {else}
                            <div class="alert alert-warning">
                                No permissions found. Please ensure the addon is properly activated.
                            </div>
                        {/if}
                    </div>
                    <div class="panel-footer">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Update Permissions
                        </button>
                        <a href="addonmodules.php?module=zeeway" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>How Permissions Work</h4>
                </div>
                <div class="panel-body">
                    <div class="help-section">
                        <h6>Permission Levels</h6>
                        <ul>
                            <li><strong>Super Admin (Role 1):</strong> Has all permissions automatically</li>
                            <li><strong>Other Admins:</strong> Follow the default enabled settings below</li>
                        </ul>
                    </div>
                    
                    <div class="help-section">
                        <h6>Permission Categories</h6>
                        <ul>
                            <li><strong>Accounts:</strong> LogicBoxes account management</li>
                            <li><strong>Pricing:</strong> Price rules and margin controls</li>
                            <li><strong>Health:</strong> Monitoring and health checks</li>
                            <li><strong>Snippets:</strong> Smart snippet management</li>
                            <li><strong>Secrets:</strong> Sensitive data access</li>
                            <li><strong>WordPress:</strong> Connection management</li>
                        </ul>
                    </div>
                    
                    <div class="help-section">
                        <h6>Security Notes</h6>
                        <ul>
                            <li>Changes apply to all non-super admin users</li>
                            <li>Disable sensitive permissions for regular admins</li>
                            <li>Secrets access should be limited to authorized personnel</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.permission-category {
    margin-bottom: 20px;
}

.permission-group .form-group {
    margin-bottom: 15px;
    padding: 10px;
    background-color: #f9f9f9;
    border-radius: 4px;
}

.permission-group .help-block {
    margin-bottom: 0;
    font-size: 12px;
    color: #777;
}

.permission-group .help-block code {
    font-size: 11px;
    background-color: #e8e8e8;
}

.help-section {
    margin-bottom: 15px;
}

.help-section h6 {
    color: #31708f;
    margin-bottom: 8px;
}

.help-section ul {
    margin-bottom: 0;
    font-size: 13px;
}
</style>