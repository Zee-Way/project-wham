{* Quick Actions Widget Template *}

{if $widget_data.error}
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {$widget_data.error}
    </div>
{else}
    <div class="quick-actions">
        {* Primary Actions Row *}
        <div class="actions-grid primary-actions">
            <button class="action-btn action-primary" data-action="validate-all" title="Validate All Licenses">
                <div class="action-icon">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Validate All</div>
                    <div class="action-subtitle">Run validation on all active licenses</div>
                </div>
                <div class="action-indicator">
                    <span class="badge badge-info">{$widget_data.counts.active_licenses|default:0}</span>
                </div>
            </button>

            <button class="action-btn action-success" data-action="sync-servers" title="Sync Server Status">
                <div class="action-icon">
                    <i class="fas fa-sync-alt"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Sync Servers</div>
                    <div class="action-subtitle">Update server connection status</div>
                </div>
                <div class="action-indicator">
                    <span class="badge badge-success">{$widget_data.counts.servers_online|default:0}</span>
                </div>
            </button>

            <button class="action-btn action-warning" data-action="process-queue" title="Process Pending Queue">
                <div class="action-icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Process Queue</div>
                    <div class="action-subtitle">Handle pending license requests</div>
                </div>
                <div class="action-indicator">
                    {if $widget_data.counts.pending_queue > 0}
                        <span class="badge badge-warning">{$widget_data.counts.pending_queue}</span>
                    {else}
                        <span class="badge badge-success">0</span>
                    {/if}
                </div>
            </button>
        </div>

        {* Validation Actions *}
        <div class="actions-section">
            <h6 class="section-title">
                <i class="fas fa-check-double"></i> License Validation
            </h6>
            <div class="actions-grid management-actions">
                <button class="action-btn action-default" data-action="validate-current" title="Validate Current License">
                    <div class="action-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Validate Current</div>
                    </div>
                </button>

                <a href="addonmodules.php?module=zeeway&page=validation-history" 
                   class="action-btn action-default" title="View Validation History">
                    <div class="action-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">History</div>
                    </div>
                </a>

                <button class="action-btn action-default" data-action="check-license-status" title="Check License Status">
                    <div class="action-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">License Status</div>
                    </div>
                </button>

                <button class="action-btn action-default" data-action="refresh-license" title="Refresh License Data">
                    <div class="action-icon">
                        <i class="fas fa-sync"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Refresh</div>
                    </div>
                </button>
            </div>
        </div>

        {* System Actions *}
        <div class="actions-section">
            <h6 class="section-title">
                <i class="fas fa-tools"></i> System Tools
            </h6>
            <div class="actions-grid system-actions">
                <a href="addonmodules.php?module=zeeway&page=diagnostics" 
                   class="action-btn action-default" title="System Diagnostics">
                    <div class="action-icon">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Diagnostics</div>
                    </div>
                </a>

                <a href="addonmodules.php?module=zeeway&page=backup" 
                   class="action-btn action-default" title="Backup Management">
                    <div class="action-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Backups</div>
                    </div>
                </a>

                <a href="addonmodules.php?module=zeeway&page=settings" 
                   class="action-btn action-default" title="Module Settings">
                    <div class="action-icon">
                        <i class="fas fa-sliders-h"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Settings</div>
                    </div>
                </a>

                <button class="action-btn action-default" data-action="clear-cache" title="Clear System Cache">
                    <div class="action-icon">
                        <i class="fas fa-broom"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Clear Cache</div>
                    </div>
                </button>
            </div>
        </div>

        {* Reports & Analytics *}
        <div class="actions-section">
            <h6 class="section-title">
                <i class="fas fa-chart-bar"></i> Reports & Analytics
            </h6>
            <div class="actions-grid reports-actions">
                <a href="addonmodules.php?module=zeeway&page=reports&type=validation" 
                   class="action-btn action-default" title="Validation Reports">
                    <div class="action-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Validation Report</div>
                    </div>
                </a>

                <a href="addonmodules.php?module=zeeway&page=reports&type=performance" 
                   class="action-btn action-default" title="Performance Reports">
                    <div class="action-icon">
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Performance</div>
                    </div>
                </a>

                <button class="action-btn action-default" data-action="export-validation-data" title="Export Validation Data">
                    <div class="action-icon">
                        <i class="fas fa-file-export"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Export Data</div>
                    </div>
                </button>

                <a href="addonmodules.php?module=zeeway&page=audit-log" 
                   class="action-btn action-default" title="View Audit Log">
                    <div class="action-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="action-content">
                        <div class="action-title">Audit Log</div>
                    </div>
                </a>
            </div>
        </div>

        {* Quick Status Check *}
        <div class="quick-status">
            <div class="status-item">
                <span class="status-label">System Health:</span>
                <span class="status-value status-{$widget_data.system_health.status|default:'unknown'}">
                    {$widget_data.system_health.label|default:'Unknown'}
                </span>
            </div>
            <div class="status-item">
                <span class="status-label">Last Sync:</span>
                <span class="status-value">
                    {if $widget_data.last_sync}
                        {$widget_data.last_sync|date_format:"%H:%M:%S"}
                    {else}
                        Never
                    {/if}
                </span>
            </div>
        </div>
    </div>
{/if}

{* Action Confirmation Modal *}
<div class="modal fade" id="actionConfirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Action</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p id="confirmMessage">Are you sure you want to perform this action?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmAction">Confirm</button>
            </div>
        </div>
    </div>
</div>

<style>
.quick-actions {
    font-size: 0.9rem;
}

.actions-grid {
    display: grid;
    gap: 10px;
    margin-bottom: 15px;
}

.primary-actions {
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
}

.management-actions,
.system-actions,
.reports-actions {
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
}

.action-btn {
    display: flex;
    align-items: center;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    background: #fff;
    color: #333;
    text-decoration: none;
    transition: all 0.2s ease;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    text-decoration: none;
    color: #333;
}

.action-btn:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}

.action-btn.action-primary {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border-color: #007bff;
}

.action-btn.action-primary:hover {
    color: white;
}

.action-btn.action-success {
    background: linear-gradient(135deg, #28a745, #1e7e34);
    color: white;
    border-color: #28a745;
}

.action-btn.action-success:hover {
    color: white;
}

.action-btn.action-warning {
    background: linear-gradient(135deg, #ffc107, #e0a800);
    color: white;
    border-color: #ffc107;
}

.action-btn.action-warning:hover {
    color: white;
}

.action-btn.action-default:hover {
    background: #f8f9fa;
    border-color: #007bff;
}

.action-icon {
    margin-right: 10px;
    font-size: 1.3rem;
    min-width: 20px;
    text-align: center;
}

.action-content {
    flex: 1;
    text-align: left;
}

.action-title {
    font-weight: 600;
    line-height: 1.2;
    margin-bottom: 2px;
}

.action-subtitle {
    font-size: 0.75rem;
    opacity: 0.8;
    line-height: 1.2;
}

.action-indicator {
    margin-left: 8px;
}

.actions-section {
    margin-bottom: 20px;
}

.section-title {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #f0f0f0;
    padding-bottom: 5px;
}

.quick-status {
    display: flex;
    justify-content: space-between;
    padding: 10px;
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    font-size: 0.8rem;
}

.status-item {
    display: flex;
    align-items: center;
    gap: 5px;
}

.status-label {
    color: #666;
    font-weight: 500;
}

.status-value {
    font-weight: 600;
}

.status-healthy {
    color: #28a745;
}

.status-warning {
    color: #ffc107;
}

.status-critical {
    color: #dc3545;
}

.status-unknown {
    color: #6c757d;
}

/* Badge styling */
.badge {
    font-size: 0.7rem;
    padding: 3px 6px;
    border-radius: 10px;
    font-weight: 600;
    min-width: 18px;
    text-align: center;
}

.badge-info {
    background-color: #17a2b8;
    color: white;
}

.badge-success {
    background-color: #28a745;
    color: white;
}

.badge-warning {
    background-color: #ffc107;
    color: white;
}

.badge-danger {
    background-color: #dc3545;
    color: white;
}

/* Loading state */
.action-btn.loading {
    opacity: 0.7;
    pointer-events: none;
}

.action-btn.loading .action-icon {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Pulse animation for high priority actions */
.action-btn.urgent {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(220, 53, 69, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .primary-actions {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    
    .management-actions,
    .system-actions,
    .reports-actions {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }
    
    .action-btn {
        padding: 10px;
    }
    
    .action-subtitle {
        display: none;
    }
    
    .quick-status {
        flex-direction: column;
        gap: 8px;
    }
}

@media (max-width: 480px) {
    .management-actions,
    .system-actions,
    .reports-actions {
        grid-template-columns: 1fr;
    }
    
    .action-icon {
        margin-right: 8px;
        font-size: 1.1rem;
    }
}
</style>
