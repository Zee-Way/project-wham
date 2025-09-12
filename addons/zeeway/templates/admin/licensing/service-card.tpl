<div class="col-md-6" style="margin-bottom: 15px;">
    <div class="panel {if $license.is_valid}panel-success{elseif $license.status == 'grace'}panel-warning{else}panel-danger{/if}">
        <div class="panel-heading">
            <h5 class="panel-title">
                {if $license.service_type == 'wham'}
                    <i class="fa fa-star"></i> WHAM (Parent Module)
                {elseif $license.service_type == 'wp'}
                    <i class="fa fa-wordpress"></i> WordPress Hosting
                {elseif $license.service_type == 'dedicated'}
                    <i class="fa fa-server"></i> Dedicated Servers
                {elseif $license.service_type == 'vps'}
                    <i class="fa fa-cloud"></i> VPS/Cloud
                {elseif $license.service_type == 'shared'}
                    <i class="fa fa-share-alt"></i> Shared Hosting
                {elseif $license.service_type == 'domain'}
                    <i class="fa fa-globe"></i> Domain Services
                {else}
                    <i class="fa fa-puzzle-piece"></i> {$license.service_type|ucfirst}
                {/if}
                
                <span class="pull-right">
                    {if $license.is_valid}
                        <span class="label label-success">Valid</span>
                    {elseif $license.status == 'grace'}
                        <span class="label label-warning">Grace</span>
                    {elseif $license.status == 'invalid'}
                        <span class="label label-danger">Invalid</span>
                    {else}
                        <span class="label label-default">{$license.status|ucfirst}</span>
                    {/if}
                </span>
            </h5>
        </div>
        <div class="panel-body">
            <table class="table table-condensed table-borderless" style="margin: 0;">
                <tr>
                    <td><strong>License Code:</strong></td>
                    <td><code>{$license.license_code}</code></td>
                </tr>
                <tr>
                    <td><strong>Bound IP:</strong></td>
                    <td><code>{$license.bound_ip}</code></td>
                </tr>
                <tr>
                    <td><strong>Last Validated:</strong></td>
                    <td>
                        {if $license.last_validated}
                            {$license.last_validated|date_format:"%Y-%m-%d %H:%M:%S"}
                        {else}
                            <span class="text-muted">Never</span>
                        {/if}
                    </td>
                </tr>
                {if $license.status == 'grace' && $license.grace_expires}
                <tr>
                    <td><strong>Grace Expires:</strong></td>
                    <td>
                        <span class="text-warning">
                            {$license.grace_expires|date_format:"%Y-%m-%d %H:%M:%S"}
                        </span>
                    </td>
                </tr>
                {/if}
                {if $license.validation_failures > 0}
                <tr>
                    <td><strong>Failures:</strong></td>
                    <td>
                        <span class="text-danger">{$license.validation_failures}</span>
                    </td>
                </tr>
                {/if}
            </table>
            
            <div class="text-center" style="margin-top: 10px;">
                {if $can_manage}
                    <button type="button" class="btn btn-sm {if $license.is_valid}btn-success{else}btn-primary{/if}" 
                            onclick="validateService('{$license.service_type}', this)">
                        <i class="fa fa-refresh"></i> Check Now
                    </button>
                {/if}
                
                {if $license.last_validation_response}
                    <button type="button" class="btn btn-sm btn-info" 
                            onclick="showValidationDetails('{$license.service_type}', {$license.last_validation_response|@json_encode})">
                        <i class="fa fa-info-circle"></i> Details
                    </button>
                {/if}
            </div>
        </div>
    </div>
</div>
