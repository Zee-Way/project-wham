<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">
                    <i class="fa fa-file-alt"></i> Backup Status Report
                </h3>
                <div class="panel-actions">
                    <small class="text-muted">Generated: {$generated_at}</small>
                </div>
            </div>
            <div class="panel-body">
                
                <!-- Report Summary -->
                <div class="row">
                    <div class="col-md-12">
                        <h4>Executive Summary</h4>
                        <div class="well">
                            <div class="row">
                                <div class="col-md-3 text-center">
                                    <h3 class="text-primary">{$report.statistics.total_services}</h3>
                                    <p>Total Services</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h3 class="text-success">{$report.statistics.services_with_backup}</h3>
                                    <p>Protected Services</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    <h3 class="text-danger">{$report.statistics.services_without_backup}</h3>
                                    <p>Unprotected Services</p>
                                </div>
                                <div class="col-md-3 text-center">
                                    {assign var="coverage" value=($report.statistics.services_with_backup / $report.statistics.total_services * 100)|round}
                                    <h3 class="{if $coverage >= 80}text-success{elseif $coverage >= 60}text-warning{else}text-danger{/if}">{$coverage}%</h3>
                                    <p>Protection Coverage</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Statistics -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="panel panel-info">
                            <div class="panel-heading">
                                <h4>Backup Provider Distribution</h4>
                            </div>
                            <div class="panel-body">
                                {if $report.statistics.backup_providers}
                                <table class="table table-condensed">
                                    <thead>
                                        <tr>
                                            <th>Provider</th>
                                            <th>Services</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {foreach $report.statistics.backup_providers as $provider => $count}
                                        <tr>
                                            <td>{$provider|ucfirst}</td>
                                            <td>{$count}</td>
                                            <td>{($count / $report.statistics.total_services * 100)|round:1}%</td>
                                        </tr>
                                        {/foreach}
                                    </tbody>
                                </table>
                                {else}
                                <p class="text-muted">No backup providers detected.</p>
                                {/if}
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="panel panel-warning">
                            <div class="panel-heading">
                                <h4>System Health</h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-condensed">
                                    <tr>
                                        <td>Stale Backup Checks</td>
                                        <td>
                                            <span class="{if $report.statistics.stale_checks > 5}text-danger{elseif $report.statistics.stale_checks > 0}text-warning{else}text-success{/if}">
                                                {$report.statistics.stale_checks}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Recent Failures (24h)</td>
                                        <td>
                                            <span class="{if $report.statistics.recent_failures > 0}text-danger{else}text-success{/if}">
                                                {$report.statistics.recent_failures}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Last Probe Time</td>
                                        <td>
                                            {if $report.statistics.last_probe_time}
                                                {$report.statistics.last_probe_time|date_format:"%M %j, %Y %H:%i"}
                                            {else}
                                                <span class="text-warning">Never</span>
                                            {/if}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cross-sell Opportunities -->
                {if $report.cross_sell_opportunities}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-success">
                            <div class="panel-heading">
                                <h4>Cross-sell Opportunities ({count($report.cross_sell_opportunities)} clients)</h4>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-condensed">
                                        <thead>
                                            <tr>
                                                <th>Client</th>
                                                <th>Domain</th>
                                                <th>Last Checked</th>
                                                <th>Risk Level</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {foreach $report.cross_sell_opportunities as $opp}
                                            <tr>
                                                <td>{$opp.client_name}</td>
                                                <td>{$opp.domain}</td>
                                                <td>
                                                    {if $opp.last_checked}
                                                        {$opp.last_checked|date_format:"%M %j, %Y"}
                                                    {else}
                                                        <span class="text-danger">Never</span>
                                                    {/if}
                                                </td>
                                                <td>
                                                    {assign var="days_ago" value=((time() - strtotime($opp.last_checked)) / 86400)|floor}
                                                    {if $days_ago > 30 || !$opp.last_checked}
                                                        <span class="label label-danger">High</span>
                                                    {elseif $days_ago > 14}
                                                        <span class="label label-warning">Medium</span>
                                                    {else}
                                                        <span class="label label-info">Low</span>
                                                    {/if}
                                                </td>
                                            </tr>
                                            {/foreach}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {/if}

                <!-- Recommendations -->
                {if $report.recommendations}
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4>Recommendations</h4>
                            </div>
                            <div class="panel-body">
                                {foreach $report.recommendations as $rec}
                                <div class="alert alert-{if $rec.type == 'urgent'}danger{elseif $rec.type == 'warning'}warning{elseif $rec.type == 'opportunity'}info{else}default{/if}">
                                    <div class="row">
                                        <div class="col-md-1">
                                            <i class="fa {if $rec.type == 'urgent'}fa-exclamation-triangle{elseif $rec.type == 'warning'}fa-exclamation-circle{elseif $rec.type == 'opportunity'}fa-dollar-sign{else}fa-wrench{/if} fa-2x"></i>
                                        </div>
                                        <div class="col-md-11">
                                            <h5>{$rec.title}</h5>
                                            <p><strong>Issue:</strong> {$rec.description}</p>
                                            <p><strong>Recommended Action:</strong> {$rec.action}</p>
                                        </div>
                                    </div>
                                </div>
                                {/foreach}
                            </div>
                        </div>
                    </div>
                </div>
                {/if}

                <!-- Report Actions -->
                <div class="row">
                    <div class="col-md-12 text-center">
                        <div class="btn-group">
                            <button type="button" class="btn btn-primary" onclick="window.print()">
                                <i class="fa fa-print"></i> Print Report
                            </button>
                            <a href="?action=backup_report&format=json" class="btn btn-info" target="_blank">
                                <i class="fa fa-download"></i> Download JSON
                            </a>
                            <a href="?action=backup_dashboard" class="btn btn-default">
                                <i class="fa fa-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .panel-actions, .navbar, .sidebar {
        display: none !important;
    }
    
    .panel {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    
    .well {
        border: 1px solid #ddd;
        background-color: #f9f9f9 !important;
    }
}

.panel-actions {
    float: right;
    margin-top: -5px;
}

.well h3 {
    margin-top: 0;
}

.alert h5 {
    margin-top: 0;
}
</style>
