<!-- WordPress Connection Details Modal -->
<div class="modal fade" id="wpConnectionModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title">
                    <i class="fab fa-wordpress-simple"></i> 
                    WordPress Connection Details
                </h4>
            </div>
            
            <div class="modal-body">
                <div id="wp-connection-content">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <div class="btn-group">
                    <button type="button" class="btn btn-primary" onclick="refreshWordPressConnection()">
                        <i class="fa fa-refresh"></i> Refresh Metrics
                    </button>
                    <button type="button" class="btn btn-info" onclick="createWordPressTicket()">
                        <i class="fa fa-ticket"></i> Create Ticket
                    </button>
                    <button type="button" class="btn btn-warning" onclick="emailWordPressClient()">
                        <i class="fa fa-envelope"></i> Email Client
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- WordPress Connection Content Template -->
<script type="text/template" id="wp-connection-template">
    <div class="wp-connection-details">
        <div class="row">
            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h5>Connection Information</h5>
                    </div>
                    <div class="panel-body">
                        <dl class="dl-horizontal">
                            <dt>Site URL:</dt>
                            <dd><a href="{{site_url}}" target="_blank">{{site_url}}</a></dd>
                            
                            <dt>Auth Type:</dt>
                            <dd>
                                {{#if_eq auth_type 'app_pass'}}
                                    Application Password
                                {{else}}
                                    Connector Plugin
                                {{/if_eq}}
                            </dd>
                            
                            <dt>Status:</dt>
                            <dd>
                                {{#if_eq status 'connected'}}
                                    <span class="label label-success">Connected</span>
                                {{else if_eq status 'needs_auth'}}
                                    <span class="label label-warning">Needs Auth</span>
                                {{else}}
                                    <span class="label label-danger">Revoked</span>
                                {{/if_eq}}
                            </dd>
                            
                            <dt>Last Seen:</dt>
                            <dd>{{last_seen_ago}}</dd>
                            
                            <dt>Connected:</dt>
                            <dd>{{connection_age}} days ago</dd>
                        </dl>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h5>Health Summary</h5>
                    </div>
                    <div class="panel-body">
                        {{#if health}}
                            <div class="health-metrics">
                                <div class="row">
                                    <div class="col-xs-4 text-center">
                                        <div class="metric-value {{health_score_class}}">
                                            {{health.security_score}}/100
                                        </div>
                                        <div class="metric-label">Security Score</div>
                                    </div>
                                    <div class="col-xs-4 text-center">
                                        <div class="metric-value {{updates_class}}">
                                            {{health.total_updates}}
                                        </div>
                                        <div class="metric-label">Updates</div>
                                    </div>
                                    <div class="col-xs-4 text-center">
                                        <div class="metric-value {{vulns_class}}">
                                            {{health.vulnerabilities}}
                                        </div>
                                        <div class="metric-label">Vulnerabilities</div>
                                    </div>
                                </div>
                            </div>
                        {{else}}
                            <p class="text-muted">No health data available</p>
                        {{/if}}
                    </div>
                </div>
            </div>
        </div>
        
        {{#if metrics}}
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h5>Technical Details</h5>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-6">
                                <dl class="dl-horizontal">
                                    <dt>WordPress Version:</dt>
                                    <dd>{{metrics.core_version}}</dd>
                                    
                                    <dt>PHP Version:</dt>
                                    <dd>{{metrics.php_version}}</dd>
                                    
                                    <dt>Core Updates:</dt>
                                    <dd>
                                        {{metrics.updates_core}}
                                        {{#if metrics.updates_core}}
                                            <span class="label label-warning">Available</span>
                                        {{/if}}
                                    </dd>
                                    
                                    <dt>Plugin Updates:</dt>
                                    <dd>{{metrics.updates_plugins}}</dd>
                                    
                                    <dt>Theme Updates:</dt>
                                    <dd>{{metrics.updates_themes}}</dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <dl class="dl-horizontal">
                                    <dt>Caching:</dt>
                                    <dd>
                                        {{#if metrics.cache_detected}}
                                            <span class="label label-success">Detected</span>
                                        {{else}}
                                            <span class="label label-warning">None</span>
                                        {{/if}}
                                    </dd>
                                    
                                    <dt>XML-RPC:</dt>
                                    <dd>
                                        {{#if metrics.xmlrpc_enabled}}
                                            <span class="label label-warning">Enabled</span>
                                        {{else}}
                                            <span class="label label-success">Disabled</span>
                                        {{/if}}
                                    </dd>
                                    
                                    <dt>Search Visible:</dt>
                                    <dd>
                                        {{#if metrics.search_visible}}
                                            <span class="label label-warning">Yes</span>
                                        {{else}}
                                            <span class="label label-success">No</span>
                                        {{/if}}
                                    </dd>
                                    
                                    <dt>SSL Certificate:</dt>
                                    <dd>
                                        {{#if metrics.tls_days_left}}
                                            {{#if_gt metrics.tls_days_left 30}}
                                                <span class="label label-success">{{metrics.tls_days_left}} days</span>
                                            {{else if_gt metrics.tls_days_left 7}}
                                                <span class="label label-warning">{{metrics.tls_days_left}} days</span>
                                            {{else}}
                                                <span class="label label-danger">{{metrics.tls_days_left}} days</span>
                                            {{/if_gt}}
                                        {{else}}
                                            <span class="label label-default">Unknown</span>
                                        {{/if}}
                                    </dd>
                                    
                                    <dt>Last Cron:</dt>
                                    <dd>{{metrics.cron_last_run_at}}</dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{/if}}
        
        {{#if health.recommendations}}
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h5>Recommendations</h5>
                    </div>
                    <div class="panel-body">
                        {{#each health.recommendations}}
                            <div class="alert alert-{{priority_class}} alert-sm">
                                <strong>{{title}}</strong><br>
                                <small>{{message}}</small><br>
                                <em>{{action}}</em>
                            </div>
                        {{/each}}
                    </div>
                </div>
            </div>
        </div>
        {{/if}}
        
        {{#if events}}
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h5>Recent Events</h5>
                    </div>
                    <div class="panel-body">
                        {{#if events.length}}
                            <div class="event-list">
                                {{#each events}}
                                    <div class="event-item">
                                        <div class="row">
                                            <div class="col-xs-2">
                                                <i class="fa {{icon_class}}"></i>
                                            </div>
                                            <div class="col-xs-8">
                                                <strong>{{formatted_message}}</strong>
                                            </div>
                                            <div class="col-xs-2">
                                                <span class="badge {{badge_class}}">{{severity}}</span>
                                                <br>
                                                <small class="text-muted">{{created_at}}</small>
                                            </div>
                                        </div>
                                    </div>
                                {{/each}}
                            </div>
                        {{else}}
                            <p class="text-muted">No recent events</p>
                        {{/if}}
                    </div>
                </div>
            </div>
        </div>
        {{/if}}
    </div>
</script>

<style>
.wp-connection-details .metric-value {
    font-size: 2rem;
    font-weight: bold;
}

.wp-connection-details .metric-label {
    font-size: 0.8rem;
    color: #999;
    text-transform: uppercase;
}

.wp-connection-details .event-item {
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.wp-connection-details .event-item:last-child {
    border-bottom: none;
}

.health-metrics {
    text-align: center;
}
</style>

<script>
{literal}
var currentWpConnectionId = null;

function showWordPressModal(connectionId) {
    currentWpConnectionId = connectionId;
    loadWordPressConnectionDetails(connectionId);
    $('#wpConnectionModal').modal('show');
}

function loadWordPressConnectionDetails(connectionId) {
    $('#wp-connection-content').html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</div>');
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=get_wp_connection_details',
        type: 'GET',
        data: { connection_id: connectionId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                renderWordPressConnectionDetails(response.data);
            } else {
                $('#wp-connection-content').html('<div class="alert alert-danger">' + response.error + '</div>');
            }
        },
        error: function() {
            $('#wp-connection-content').html('<div class="alert alert-danger">Failed to load connection details</div>');
        }
    });
}

function renderWordPressConnectionDetails(data) {
    var template = $('#wp-connection-template').html();
    var compiled = Handlebars.compile(template);
    
    // Add helper classes for styling
    data.health_score_class = data.health && data.health.security_score >= 80 ? 'text-success' : 
                              data.health && data.health.security_score >= 60 ? 'text-warning' : 'text-danger';
    data.updates_class = data.health && data.health.total_updates == 0 ? 'text-success' : 'text-warning';
    data.vulns_class = data.health && data.health.vulnerabilities == 0 ? 'text-success' : 'text-danger';
    
    // Add priority classes for recommendations
    if (data.health && data.health.recommendations) {
        data.health.recommendations.forEach(function(rec) {
            rec.priority_class = rec.priority === 'critical' ? 'danger' : 
                                rec.priority === 'high' ? 'warning' : 'info';
        });
    }
    
    var html = compiled(data);
    $('#wp-connection-content').html(html);
}

function refreshWordPressConnection() {
    if (!currentWpConnectionId) return;
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=refresh_wp_connection',
        type: 'POST',
        data: { connection_id: currentWpConnectionId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                loadWordPressConnectionDetails(currentWpConnectionId);
                showAlert('success', 'WordPress metrics refreshed successfully');
            } else {
                showAlert('danger', 'Failed to refresh metrics: ' + response.error);
            }
        }
    });
}

function createWordPressTicket() {
    if (!currentWpConnectionId) return;
    
    var subject = prompt('Enter ticket subject:', 'WordPress Site Issues');
    if (!subject) return;
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=create_wp_ticket',
        type: 'POST',
        data: { 
            connection_id: currentWpConnectionId,
            subject: subject
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', 'Support ticket created: #' + response.ticket_id);
            } else {
                showAlert('danger', 'Failed to create ticket: ' + response.error);
            }
        }
    });
}

function emailWordPressClient() {
    if (!currentWpConnectionId) return;
    
    $.ajax({
        url: 'addonmodules.php?module=zeeway&action=get_wp_email_templates',
        type: 'GET',
        data: { connection_id: currentWpConnectionId },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showEmailTemplateModal(response.templates);
            } else {
                showAlert('danger', 'Failed to load email templates');
            }
        }
    });
}

function showAlert(type, message) {
    var alertHtml = '<div class="alert alert-' + type + ' alert-dismissible">' +
                   '<button type="button" class="close" data-dismiss="alert">&times;</button>' +
                   message + '</div>';
    
    $('#wp-connection-content').prepend(alertHtml);
    
    setTimeout(function() {
        $('.alert').fadeOut();
    }, 5000);
}

// Register Handlebars helpers
Handlebars.registerHelper('if_eq', function(a, b, opts) {
    if (a == b) {
        return opts.fn(this);
    } else {
        return opts.inverse(this);
    }
});

Handlebars.registerHelper('if_gt', function(a, b, opts) {
    if (a > b) {
        return opts.fn(this);
    } else {
        return opts.inverse(this);
    }
});
{/literal}
</script>