{* Accounts Table Template *}
<div class="table-responsive">
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th><input type="checkbox" id="select-all-accounts" onchange="toggleAllAccounts(this)"></th>
                <th>Account Label</th>
                <th>Reseller ID</th>
                <th>Default</th>
                <th>Last IP Check</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$accounts item=account}
            <tr data-account-id="{$account->id}">
                <td>
                    <input type="checkbox" name="selected_accounts[]" value="{$account->id}" class="account-checkbox" onchange="updateBulkActions()">
                </td>
                <td>
                    <strong>{$account->label|escape}</strong> 
                    {if $account->test_mode}
                        <span class="label label-warning">Test Mode</span>
                    {/if}
                </td>
                <td>{$account->reseller_id|escape}</td>
                <td><code>{$account->egress_ip|default:'Not checked'}</code></td>
                <td>
                    {if $account->is_default}
                        <span class="label label-primary">Default</span>
                    {/if}
                </td>
                <td>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-default" onclick="editAccount({$account->id})">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteAccount({$account->id})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </td>
            </tr>
            {/foreach}
        </tbody>
    </table>
</div>

{* Bulk Actions *}
<div class="bulk-actions" style="display: none;">
    <div class="btn-group">
        <button type="button" class="btn btn-default" onclick="bulkDelete()">Delete Selected</button>
        <button type="button" class="btn btn-default" onclick="checkIps()">Check IPs</button>
    </div>
</div>
