<div class="alert alert-info">
    <h4>ZeeWay Permission Debug: {$action_performed}</h4>
</div>

{if $result.status == 'success'}
    <div class="alert alert-success">
        <strong>Success!</strong> {$result.description}
    </div>
    
    {if isset($result.debug_info)}
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Debug Information</h3>
            </div>
            <div class="panel-body">
                <h4>Current Admin Permissions</h4>
                <ul>
                    <li><strong>Admin ID:</strong> {$result.debug_info.current_admin_permissions.admin_id}</li>
                    <li><strong>Username:</strong> {$result.debug_info.current_admin_permissions.admin_username}</li>
                    <li><strong>Role ID:</strong> {$result.debug_info.current_admin_permissions.role_id}</li>
                    <li><strong>Role Name:</strong> {$result.debug_info.current_admin_permissions.role_name}</li>
                    <li><strong>Permissions Granted:</strong> {$result.debug_info.current_admin_permissions.permissions_granted}</li>
                    <li><strong>Permissions Failed:</strong> {$result.debug_info.current_admin_permissions.permissions_failed}</li>
                    <li><strong>Total Permissions:</strong> {$result.debug_info.current_admin_permissions.total_permissions}</li>
                </ul>
                
                {if $result.debug_info.current_admin_permissions.failed_permissions}
                    <h4>Failed Permissions</h4>
                    <ul>
                        {foreach from=$result.debug_info.current_admin_permissions.failed_permissions item=failed}
                            <li><strong>{$failed.permission}:</strong> {$failed.error}</li>
                        {/foreach}
                    </ul>
                {/if}
                
                <h4>Available Admin Roles</h4>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Role ID</th>
                            <th>Role Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach from=$result.debug_info.role_info.roles item=role}
                            <tr>
                                <td>{$role->id}</td>
                                <td>{$role->name}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
                
                <h4>Active Administrators</h4>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Admin ID</th>
                            <th>Username</th>
                            <th>Role ID</th>
                            <th>Role Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach from=$result.debug_info.role_info.admins item=admin}
                            <tr>
                                <td>{$admin.id}</td>
                                <td>{$admin.username}</td>
                                <td>{$admin.role_id}</td>
                                <td>{$admin.role_name}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    {/if}
{else}
    <div class="alert alert-danger">
        <strong>Error!</strong> {$result.description}
    </div>
{/if}

<div class="alert alert-warning">
    <h4>Manual Permission Setup</h4>
    <p>To manually setup permissions for the current admin, visit:</p>
    <code>/admin/configaddon.php?addon=zeeway&action=setup_permissions</code>
</div>
