{if $requirements}
<div class="alert alert-{if $requirements.requirements_met}success{else}warning{/if}">
    <h4><i class="fas fa-cogs"></i> System Requirements</h4>
    
    <div class="row">
        <div class="col-md-6">
            <strong>PHP Version:</strong> {$requirements.php_version}
            {if $requirements.php_version_valid}
                <i class="fas fa-check text-success"></i>
            {else}
                <i class="fas fa-times text-danger"></i> (7.4+ required)
            {/if}
        </div>
        
        <div class="col-md-6">
            <strong>Source Protection:</strong> 
            Enabled (Built-in) <i class="fas fa-lock text-info"></i>
        </div>
    </div>
    
    <div class="row mt-2">
        <div class="col-md-6">
            <strong>PHP Sodium Extension:</strong>
            {if $requirements.sodium_loaded}
                Loaded <i class="fas fa-check text-success"></i>
            {else}
                Not Found <i class="fas fa-times text-danger"></i>
            {/if}
        </div>
        
        <div class="col-md-6">
            <strong>Overall Status:</strong>
            {if $requirements.requirements_met}
                <span class="text-success">All Requirements Met</span> <i class="fas fa-check text-success"></i>
            {else}
                <span class="text-warning">Action Required</span> <i class="fas fa-exclamation-triangle text-warning"></i>
            {/if}
        </div>
    </div>
    
    {if not $requirements.requirements_met}
        <div class="mt-3">
            <h5>Required Actions:</h5>
            <ul class="mb-0">
                {if not $requirements.php_version_valid}
                    <li>Upgrade PHP to version 7.4 or higher</li>
                {/if}
                {if not $requirements.sodium_loaded}
                    <li>Install the php-sodium (libsodium) extension - required for source protection</li>
                {/if}
            </ul>
        </div>
    {/if}
</div>
{/if}
