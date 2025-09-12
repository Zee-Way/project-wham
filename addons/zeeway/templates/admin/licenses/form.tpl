{* License Creation/Edit Form Template *}

<div class="zeeway-license-form">
    {* Page Header *}
    <div class="page-header">
        <div class="header-content">
            <h1>
                <i class="fas fa-key"></i> 
                {if $license.id}Edit License{else}Create New License{/if}
            </h1>
            <p class="header-description">
                {if $license.id}
                    Modify the settings and configuration for license: <code>{$license.license_code}</code>
                {else}
                    Create a new license key for client service provisioning.
                {/if}
            </p>
        </div>
        <div class="header-actions">
            <a href="addonmodules.php?module=zeeway&page=licenses" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Back to Licenses
            </a>
            {if $license.id}
                <a href="addonmodules.php?module=zeeway&page=licenses&action=view&id={$license.id}" 
                   class="btn btn-info">
                    <i class="fas fa-eye"></i> View Details
                </a>
            {/if}
        </div>
    </div>

    {* Form Errors/Success Messages *}
    {if $errors}
        <div class="alert alert-danger">
            <h4><i class="fas fa-exclamation-triangle"></i> Please correct the following errors:</h4>
            <ul class="mb-0">
                {foreach $errors as $error}
                    <li>{$error}</li>
                {/foreach}
            </ul>
        </div>
    {/if}

    {if $success_message}
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> {$success_message}
        </div>
    {/if}

    <form method="post" action="" id="licenseForm" class="license-form">
        <input type="hidden" name="action" value="{if $license.id}update{else}create{/if}">
        {if $license.id}
            <input type="hidden" name="license_id" value="{$license.id}">
        {/if}
        <input type="hidden" name="csrf_token" value="{$csrf_token}">

        <div class="form-container">
            {* Basic Information Section *}
            <div class="form-section">
                <div class="section-header">
                    <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                    <p>Configure the core license settings and identification.</p>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="client_id" class="required">Client</label>
                            <select name="client_id" id="client_id" class="form-control select2" required>
                                <option value="">Select a client...</option>
                                {foreach $clients as $client}
                                    <option value="{$client.id}" 
                                            {if $license.client_id == $client.id}selected{/if}
                                            data-email="{$client.email}">
                                        {$client.firstname} {$client.lastname} ({$client.email})
                                    </option>
                                {/foreach}
                            </select>
                            <small class="form-text text-muted">The client who will own this license.</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="service_type" class="required">Service Type</label>
                            <select name="service_type" id="service_type" class="form-control" required>
                                <option value="">Select service type...</option>
                                {foreach $service_types as $type}
                                    <option value="{$type.type}" 
                                            {if $license.service_type == $type.type}selected{/if}
                                            data-description="{$type.description}">
                                        {$type.name}
                                    </option>
                                {/foreach}
                            </select>
                            <small class="form-text text-muted">The type of service this license provides.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="license_code">License Code</label>
                            <div class="input-group">
                                <input type="text" name="license_code" id="license_code" 
                                       class="form-control" value="{$license.license_code|default:''}"
                                       placeholder="Leave empty to auto-generate">
                                <span class="input-group-btn">
                                    <button class="btn btn-default" type="button" id="generateCode">
                                        <i class="fas fa-magic"></i> Generate
                                    </button>
                                </span>
                            </div>
                            <small class="form-text text-muted">
                                Unique license identifier. Will be auto-generated if left empty.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="status" class="required">Status</label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="active" {if $license.status == 'active'}selected{/if}>Active</option>
                                <option value="suspended" {if $license.status == 'suspended'}selected{/if}>Suspended</option>
                                <option value="pending" {if $license.status == 'pending'}selected{/if}>Pending</option>
                                <option value="expired" {if $license.status == 'expired'}selected{/if}>Expired</option>
                            </select>
                            <small class="form-text text-muted">Current license status.</small>
                        </div>
                    </div>
                </div>
            </div>

            {* Server Configuration Section *}
            <div class="form-section">
                <div class="section-header">
                    <h3><i class="fas fa-server"></i> Server Configuration</h3>
                    <p>Configure the server settings and restrictions for this license.</p>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="server_ip" class="required">Server IP Address</label>
                            <input type="text" name="server_ip" id="server_ip" 
                                   class="form-control" value="{$license.server_ip|default:''}" 
                                   placeholder="192.168.1.100" required>
                            <small class="form-text text-muted">
                                IP address where this license will be validated.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="server_hostname">Server Hostname</label>
                            <input type="text" name="server_hostname" id="server_hostname" 
                                   class="form-control" value="{$license.server_hostname|default:''}" 
                                   placeholder="server.example.com">
                            <small class="form-text text-muted">
                                Optional hostname for additional validation.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="max_domains">Maximum Domains</label>
                            <input type="number" name="max_domains" id="max_domains" 
                                   class="form-control" value="{$license.max_domains|default:''}" 
                                   min="0" placeholder="Unlimited">
                            <small class="form-text text-muted">
                                Maximum number of domains allowed. Leave empty for unlimited.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="max_subdomains">Maximum Subdomains</label>
                            <input type="number" name="max_subdomains" id="max_subdomains" 
                                   class="form-control" value="{$license.max_subdomains|default:''}" 
                                   min="0" placeholder="Unlimited">
                            <small class="form-text text-muted">
                                Maximum number of subdomains allowed. Leave empty for unlimited.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            {* Validity and Expiration Section *}
            <div class="form-section">
                <div class="section-header">
                    <h3><i class="fas fa-calendar"></i> Validity & Expiration</h3>
                    <p>Set the license validity period and expiration settings.</p>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="expires_at">Expiration Date</label>
                            <input type="datetime-local" name="expires_at" id="expires_at" 
                                   class="form-control" value="{$license.expires_at|date_format:'%Y-%m-%dT%H:%M'}">
                            <small class="form-text text-muted">
                                Leave empty for permanent license.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="is_trial">Trial License</label>
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="is_trial" id="is_trial" value="1" 
                                           {if $license.is_trial}checked{/if}>
                                    This is a trial license
                                </label>
                            </div>
                            <small class="form-text text-muted">
                                Trial licenses have limited functionality.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="auto_renew">Auto Renewal</label>
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="auto_renew" id="auto_renew" value="1" 
                                           {if $license.auto_renew}checked{/if}>
                                    Enable automatic renewal
                                </label>
                            </div>
                            <small class="form-text text-muted">
                                Automatically renew before expiration.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            {* Advanced Configuration Section *}
            <div class="form-section">
                <div class="section-header">
                    <h3><i class="fas fa-cogs"></i> Advanced Configuration</h3>
                    <p>Additional settings and custom configuration options.</p>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="allowed_domains">Allowed Domains</label>
                            <textarea name="allowed_domains" id="allowed_domains" 
                                      class="form-control" rows="3" 
                                      placeholder="example.com&#10;*.subdomain.com&#10;specific.domain.org">{$license.allowed_domains|default:''}</textarea>
                            <small class="form-text text-muted">
                                One domain per line. Use * for wildcards. Leave empty to allow all domains.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="validation_frequency">Validation Frequency</label>
                            <select name="validation_frequency" id="validation_frequency" class="form-control">
                                <option value="daily" {if $license.validation_frequency == 'daily'}selected{/if}>Daily</option>
                                <option value="weekly" {if $license.validation_frequency == 'weekly'}selected{/if}>Weekly</option>
                                <option value="monthly" {if $license.validation_frequency == 'monthly'}selected{/if}>Monthly</option>
                                <option value="manual" {if $license.validation_frequency == 'manual'}selected{/if}>Manual Only</option>
                            </select>
                            <small class="form-text text-muted">
                                How often to automatically validate this license.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="notification_email">Notification Email</label>
                            <input type="email" name="notification_email" id="notification_email" 
                                   class="form-control" value="{$license.notification_email|default:''}" 
                                   placeholder="admin@example.com">
                            <small class="form-text text-muted">
                                Email for license notifications. Uses client email if empty.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label for="notes">Internal Notes</label>
                            <textarea name="notes" id="notes" class="form-control" 
                                      rows="3" placeholder="Internal notes about this license...">{$license.notes|default:''}</textarea>
                            <small class="form-text text-muted">
                                Internal notes visible only to administrators.
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            {* Form Actions *}
            <div class="form-actions">
                <div class="action-buttons">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> 
                        {if $license.id}Update License{else}Create License{/if}
                    </button>
                    
                    {if $license.id}
                        <button type="button" class="btn btn-info" id="validateLicense">
                            <i class="fas fa-check"></i> Validate Now
                        </button>
                        
                        <button type="button" class="btn btn-warning" id="suspendLicense">
                            <i class="fas fa-pause"></i> 
                            {if $license.status == 'suspended'}Unsuspend{else}Suspend{/if}
                        </button>
                    {/if}
                    
                    <a href="addonmodules.php?module=zeeway&page=licenses" 
                       class="btn btn-default">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
                
                <div class="form-help">
                    <p><i class="fas fa-info-circle"></i> Fields marked with <span class="required">*</span> are required.</p>
                </div>
            </div>
        </div>
    </form>
</div>

{* Preview Modal *}
<div class="modal fade" id="licensePreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">License Preview</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="licensePreviewContent">
                <!-- Preview content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="confirmCreate">
                    Create License
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.zeeway-license-form {
    font-size: 0.9rem;
}

.form-container {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 6px;
    overflow: hidden;
}

.form-section {
    border-bottom: 1px solid #f0f0f0;
    padding: 20px;
}

.form-section:last-child {
    border-bottom: none;
}

.section-header {
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #f8f9fa;
}

.section-header h3 {
    color: #333;
    margin-bottom: 5px;
    font-size: 1.1rem;
}

.section-header p {
    color: #666;
    margin: 0;
    font-size: 0.85rem;
}

.form-group label.required::after {
    content: " *";
    color: #d9534f;
    font-weight: bold;
}

.form-actions {
    background: #f8f9fa;
    padding: 20px;
    border-top: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.action-buttons {
    display: flex;
    gap: 10px;
}

.form-help {
    font-size: 0.8rem;
    color: #666;
}

.form-help .required {
    color: #d9534f;
    font-weight: bold;
}

/* Input styling */
.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.input-group-btn .btn {
    border-left: none;
}

/* Select2 integration */
.select2-container {
    width: 100% !important;
}

/* Validation states */
.form-group.has-error .form-control {
    border-color: #d9534f;
}

.form-group.has-error .form-control:focus {
    border-color: #d9534f;
    box-shadow: 0 0 0 0.2rem rgba(217, 83, 79, 0.25);
}

.form-group.has-success .form-control {
    border-color: #5cb85c;
}

/* Loading states */
.btn.loading {
    opacity: 0.7;
    pointer-events: none;
}

.btn.loading::before {
    content: "";
    display: inline-block;
    width: 14px;
    height: 14px;
    margin-right: 8px;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .form-section {
        padding: 15px;
    }
    
    .form-actions {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 8px;
    }
    
    .action-buttons .btn {
        width: 100%;
    }
}
</style>

{* Include form JavaScript *}
<script src="modules/addons/zeeway/assets/js/license-form.js"></script>
