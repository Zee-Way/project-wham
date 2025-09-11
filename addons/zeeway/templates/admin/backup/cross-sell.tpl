<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-chart-line"></i> Backup Cross-sell Opportunities
                </h3>
            </div>
            <div class="panel-body">
                
                <!-- Revenue Potential Overview -->
                {if $total_revenue_potential}
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <h4>Revenue Potential</h4>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h3>{$total_revenue_potential.total_opportunities}</h3>
                                        <p>Total Opportunities</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h3>{$total_revenue_potential.estimated_conversions}</h3>
                                        <p>Estimated Conversions<br><small>({$total_revenue_potential.conversion_rate}% rate)</small></p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h3>${$total_revenue_potential.monthly_revenue}</h3>
                                        <p>Monthly Revenue</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h3>${$total_revenue_potential.annual_revenue}</h3>
                                        <p>Annual Revenue</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {/if}

                <!-- Action Buttons -->
                <div class="row" style="margin-bottom: 20px;">
                    <div class="col-md-6">
                        <div class="btn-group">
                            <button type="button" class="btn btn-primary" onclick="zeewaySelectAllOpportunities()">
                                <i class="fa fa-check-square"></i> Select All
                            </button>
                            <button type="button" class="btn btn-default" onclick="zeewayClearSelection()">
                                <i class="fa fa-square"></i> Clear Selection
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6 text-right">
                        <div class="btn-group">
                            <button type="button" class="btn btn-success" onclick="zeewayBulkEmail()" disabled id="bulk-email-btn">
                                <i class="fa fa-envelope"></i> Send Bulk Email
                            </button>
                            <button type="button" class="btn btn-info" onclick="zeewayExportOpportunities()">
                                <i class="fa fa-download"></i> Export List
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Opportunities Table -->
                {if $opportunities}
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="opportunities-table">
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="select-all-opportunities">
                                </th>
                                <th>Client</th>
                                <th>Service Domain</th>
                                <th>Last Checked</th>
                                <th>Risk Level</th>
                                <th>Suggested Products</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $opportunities as $opp}
                            <tr>
                                <td>
                                    <input type="checkbox" class="opportunity-checkbox" 
                                           value="{$opp.client_id}" data-service="{$opp.service_id}">
                                </td>
                                <td>
                                    <a href="clients.php?action=edit&id={$opp.client_id}" target="_blank">
                                        {$opp.client_name}
                                    </a>
                                </td>
                                <td>
                                    <strong>{$opp.domain}</strong>
                                    <br><small class="text-muted">Service ID: {$opp.service_id}</small>
                                </td>
                                <td>
                                    {if $opp.last_checked}
                                        {$opp.last_checked|date_format:"%M %j, %Y %H:%i"}
                                        <br><small class="text-muted">
                                            {assign var="days_ago" value=((time() - strtotime($opp.last_checked)) / 86400)|floor}
                                            {$days_ago} days ago
                                        </small>
                                    {else}
                                        <span class="text-danger">Never checked</span>
                                    {/if}
                                </td>
                                <td>
                                    {assign var="days_ago" value=((time() - strtotime($opp.last_checked)) / 86400)|floor}
                                    {if $days_ago > 30 || !$opp.last_checked}
                                        <span class="label label-danger">High Risk</span>
                                    {elseif $days_ago > 14}
                                        <span class="label label-warning">Medium Risk</span>
                                    {else}
                                        <span class="label label-info">Low Risk</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $opp.suggested_products}
                                        {foreach $opp.suggested_products|array_slice:0:2 as $product}
                                            <span class="label label-default">{$product.name}</span>
                                        {/foreach}
                                        {if count($opp.suggested_products) > 2}
                                            <small class="text-muted">+{count($opp.suggested_products) - 2} more</small>
                                        {/if}
                                    {else}
                                        <span class="text-muted">None available</span>
                                    {/if}
                                </td>
                                <td>
                                    <div class="btn-group btn-group-xs">
                                        <button type="button" class="btn btn-primary" 
                                                onclick="zeewayContactClient({$opp.client_id}, '{$opp.domain}')"
                                                title="Contact Client">
                                            <i class="fa fa-envelope"></i>
                                        </button>
                                        <button type="button" class="btn btn-info" 
                                                onclick="zeewayViewClientServices({$opp.client_id})"
                                                title="View All Client Services">
                                            <i class="fa fa-list"></i>
                                        </button>
                                        <button type="button" class="btn btn-success" 
                                                onclick="zeewayCreateBackupOrder({$opp.client_id}, {$opp.service_id})"
                                                title="Create Backup Order">
                                            <i class="fa fa-shopping-cart"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
                {else}
                <div class="alert alert-success">
                    <h4>Great News!</h4>
                    <p>All your services are protected with backup solutions. There are no cross-sell opportunities at this time.</p>
                    <p><a href="?action=backup_dashboard" class="btn btn-primary">Return to Dashboard</a></p>
                </div>
                {/if}

                <!-- Pagination would go here if needed -->

            </div>
        </div>
    </div>
</div>

<!-- Contact Client Modal -->
<div class="modal fade" id="contact-client-modal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Contact Client About Backup Protection</h4>
            </div>
            <div class="modal-body">
                <form id="contact-client-form">
                    <input type="hidden" id="contact-client-id">
                    <input type="hidden" id="contact-service-id">
                    
                    <div class="form-group">
                        <label>Client:</label>
                        <p id="contact-client-name" class="form-control-static"></p>
                    </div>
                    
                    <div class="form-group">
                        <label>Domain:</label>
                        <p id="contact-domain" class="form-control-static"></p>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Template:</label>
                        <select class="form-control" id="email-template">
                            <option value="backup-urgent">Urgent: No Backup Protection</option>
                            <option value="backup-reminder">Friendly Backup Reminder</option>
                            <option value="backup-promo">Special Backup Promotion</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Custom Message (Optional):</label>
                        <textarea class="form-control" rows="4" id="custom-message" 
                                  placeholder="Add any personalized message here..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="zeewaySendClientEmail()">
                    <i class="fa fa-envelope"></i> Send Email
                </button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Handle select all checkbox
    $('#select-all-opportunities').change(function() {
        $('.opportunity-checkbox').prop('checked', $(this).is(':checked'));
        updateBulkEmailButton();
    });
    
    // Handle individual checkboxes
    $('.opportunity-checkbox').change(function() {
        updateBulkEmailButton();
    });
    
    // Initialize DataTable if available
    if (typeof $.fn.DataTable !== 'undefined') {
        $('#opportunities-table').DataTable({
            "pageLength": 25,
            "order": [[ 3, "desc" ]], // Sort by last checked date
            "columnDefs": [
                { "orderable": false, "targets": [0, 6] } // Disable sorting on checkbox and actions columns
            ]
        });
    }
});

function updateBulkEmailButton() {
    var checkedCount = $('.opportunity-checkbox:checked').length;
    var btn = $('#bulk-email-btn');
    
    if (checkedCount > 0) {
        btn.prop('disabled', false);
        btn.html('<i class="fa fa-envelope"></i> Send Bulk Email (' + checkedCount + ')');
    } else {
        btn.prop('disabled', true);
        btn.html('<i class="fa fa-envelope"></i> Send Bulk Email');
    }
}

function zeewaySelectAllOpportunities() {
    $('#select-all-opportunities').prop('checked', true).trigger('change');
}

function zeewayClearSelection() {
    $('#select-all-opportunities').prop('checked', false).trigger('change');
}

function zeewayContactClient(clientId, domain) {
    // Get client name from the table
    var clientName = $('a[href*="id=' + clientId + '"]').text();
    
    $('#contact-client-id').val(clientId);
    $('#contact-client-name').text(clientName);
    $('#contact-domain').text(domain);
    $('#contact-client-modal').modal('show');
}

function zeewayViewClientServices(clientId) {
    window.open('clients.php?action=edit&id=' + clientId + '#tabHosting', '_blank');
}

function zeewayCreateBackupOrder(clientId, serviceId) {
    window.open('orders.php?action=create&userid=' + clientId + '&service_id=' + serviceId, '_blank');
}

function zeewaySendClientEmail() {
    var clientId = $('#contact-client-id').val();
    var template = $('#email-template').val();
    var customMessage = $('#custom-message').val();
    
    // Here you would send an AJAX request to send the email
    alert('Email functionality would be implemented here.\nClient ID: ' + clientId + '\nTemplate: ' + template);
    
    $('#contact-client-modal').modal('hide');
}

function zeewayBulkEmail() {
    var selectedClients = $('.opportunity-checkbox:checked').map(function() {
        return $(this).val();
    }).get();
    
    if (selectedClients.length === 0) {
        alert('Please select at least one client.');
        return;
    }
    
    if (!confirm('Send backup reminder emails to ' + selectedClients.length + ' selected clients?')) {
        return;
    }
    
    // Here you would send bulk emails
    alert('Bulk email functionality would be implemented here.\nSelected clients: ' + selectedClients.join(', '));
}

function zeewayExportOpportunities() {
    window.location.href = '?action=backup_export_opportunities&format=csv';
}
</script>

<style>
.table > tbody > tr:hover {
    background-color: #f5f5f5;
}

.label {
    margin-right: 5px;
}

.modal-body .form-control-static {
    font-weight: bold;
    color: #337ab7;
}

#opportunities-table th {
    background-color: #f9f9f9;
    font-weight: bold;
}
</style>
