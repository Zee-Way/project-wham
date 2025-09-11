<?php

namespace ZeeWay\Controllers\Client;

use ZeeWay\Services\BackupService;
use ZeeWay\Compat\WhmcsHelper;
use ZeeWay\Database\DatabaseService;
use Exception;

class BackupController
{
    private $backupService;
    private $whmcsHelper;
    private $db;
    
    public function __construct()
    {
        $this->backupService = new BackupService();
        $this->whmcsHelper = WhmcsHelper::getInstance();
        $this->db = DatabaseService::getInstance();
    }

    /**
     * Display backup status wi    /**
     * Get current client ID from session
     */
    private function getCurrentClientId()
    {
        // Get from WHMCS session
        if (isset($_SESSION['uid'])) {
            return $_SESSION['uid'];
        }
        
        // Fallback to checking current user globals
        global $ca;
        if (isset($ca) && is_array($ca) && isset($ca['uid'])) {
            return $ca['uid'];
        }
        
        // Check if we have client data in request
        if (isset($_REQUEST['userid'])) {
            return $_REQUEST['userid'];
        }
        
        return null;
    }

    /**
     * Display backup status widget for client area
    public function backupWidget($serviceId = null)
    {
        try {
            // Get client services if no specific service ID
            if (!$serviceId) {
                $clientId = $this->getCurrentClientId();
                $services = $this->getClientServices($clientId);
                
                $widgets = [];
                $backupStatus = [];
                
                foreach ($services as $service) {
                    $status = $this->getServiceBackupStatus($service);
                    $backupStatus[] = $status;
                    
                    // Generate cross-sell widget for unprotected services
                    if (!$status['has_backup']) {
                        $widget = $this->generateServiceBackupWidget($service, $status);
                        if ($widget) {
                            $widgets[] = $widget;
                        }
                    }
                }
                
                return $this->renderBackupDashboard($backupStatus, $widgets);
            } else {
                $service = $this->getService($serviceId);
                if (!$service || !$this->canAccessService($service)) {
                    return null;
                }
                
                $status = $this->getServiceBackupStatus($service);
                return $this->generateServiceBackupWidget($service, $status);
            }
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Client backup widget error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get backup status for a service
     */
    private function getServiceBackupStatus($service)
    {
        try {
            $result = $this->backupService->checkDomainBackupStatus($service->domain);
            
            if ($result['status'] === 'success') {
                return $result['backup_status'];
            } else {
                return [
                    'service_id' => $service->id,
                    'domain' => $service->domain,
                    'has_backup' => false,
                    'provider' => 'unknown',
                    'last_snapshot_at' => null,
                    'status' => 'error',
                    'message' => $result['message'] ?? 'Unable to check backup status'
                ];
            }
        } catch (Exception $e) {
            return [
                'service_id' => $service->id,
                'domain' => $service->domain,
                'has_backup' => false,
                'provider' => 'unknown',
                'last_snapshot_at' => null,
                'status' => 'error',
                'message' => 'Error checking backup status'
            ];
        }
    }

    /**
     * Render comprehensive backup dashboard
     */
    private function renderBackupDashboard($backupStatuses, $crossSellWidgets)
    {
        $protectedCount = 0;
        $unprotectedCount = 0;
        $totalServices = count($backupStatuses);
        
        foreach ($backupStatuses as $status) {
            if ($status['has_backup']) {
                $protectedCount++;
            } else {
                $unprotectedCount++;
            }
        }
        
        $html = '<div class="zeeway-backup-dashboard">';
        
        // Overview stats
        $html .= '<div class="backup-overview">';
        $html .= '<div class="row">';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card protected">';
        $html .= '<div class="stat-number">' . $protectedCount . '</div>';
        $html .= '<div class="stat-label">Protected Services</div>';
        $html .= '<i class="fa fa-shield-alt"></i>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card unprotected">';
        $html .= '<div class="stat-number">' . $unprotectedCount . '</div>';
        $html .= '<div class="stat-label">Unprotected Services</div>';
        $html .= '<i class="fa fa-exclamation-triangle"></i>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card total">';
        $html .= '<div class="stat-number">' . $totalServices . '</div>';
        $html .= '<div class="stat-label">Total Services</div>';
        $html .= '<i class="fa fa-server"></i>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        // Detailed service status
        $html .= '<div class="backup-services-status">';
        $html .= '<h5>Service Backup Status</h5>';
        $html .= '<div class="table-responsive">';
        $html .= '<table class="table table-striped">';
        $html .= '<thead>';
        $html .= '<tr>';
        $html .= '<th>Domain</th>';
        $html .= '<th>Status</th>';
        $html .= '<th>Provider</th>';
        $html .= '<th>Last Backup</th>';
        $html .= '<th>Action</th>';
        $html .= '</tr>';
        $html .= '</thead>';
        $html .= '<tbody>';
        
        foreach ($backupStatuses as $status) {
            $html .= $this->renderServiceStatusRow($status);
        }
        
        $html .= '</tbody>';
        $html .= '</table>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Cross-sell widgets for unprotected services
        if (!empty($crossSellWidgets)) {
            $html .= '<div class="backup-protection-offers">';
            $html .= '<h5>Protect Your Websites</h5>';
            
            foreach ($crossSellWidgets as $widget) {
                $html .= $this->renderCrossSellWidget($widget);
            }
            
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        return [
            'title' => 'Website Backup Protection',
            'content' => $html,
            'priority' => 'high',
            'scripts' => $this->getBackupDashboardScripts()
        ];
    }

    /**
     * Render service status row
     */
    private function renderServiceStatusRow($status)
    {
        $statusBadge = $status['has_backup'] ? 
            '<span class="label label-success">Protected</span>' : 
            '<span class="label label-danger">Unprotected</span>';
            
        $provider = ucfirst($status['provider'] ?? 'None');
        $lastBackup = $status['last_snapshot_at'] ? 
            date('M j, Y g:i A', strtotime($status['last_snapshot_at'])) : 
            'Never';
            
        $actionButton = $status['has_backup'] ? 
            '<button class="btn btn-xs btn-info" onclick="zeewayViewBackupDetails(' . $status['service_id'] . ')">View Details</button>' :
            '<button class="btn btn-xs btn-primary" onclick="zeewayEnableBackup(' . $status['service_id'] . ')">Enable Backup</button>';
        
        $html = '<tr>';
        $html .= '<td>' . htmlspecialchars($status['domain']) . '</td>';
        $html .= '<td>' . $statusBadge . '</td>';
        $html .= '<td>' . htmlspecialchars($provider) . '</td>';
        $html .= '<td>' . htmlspecialchars($lastBackup) . '</td>';
        $html .= '<td>' . $actionButton . '</td>';
        $html .= '</tr>';
        
        return $html;
    }

    /**
     * Render cross-sell widget
     */
    private function renderCrossSellWidget($widget)
    {
        $urgencyClass = 'panel-' . ($widget['urgency'] === 'high' ? 'danger' : 
                                   ($widget['urgency'] === 'medium' ? 'warning' : 'info'));
        
        $html = '<div class="panel ' . $urgencyClass . ' zeeway-backup-offer" data-service-id="' . $widget['service_id'] . '">';
        $html .= '<div class="panel-body">';
        $html .= '<div class="row">';
        
        // Icon
        $html .= '<div class="col-md-1">';
        $html .= '<i class="fa fa-shield-alt fa-2x text-muted"></i>';
        $html .= '</div>';
        
        // Content
        $html .= '<div class="col-md-8">';
        $html .= '<h6>' . $widget['title'] . ' - ' . htmlspecialchars($widget['domain']) . '</h6>';
        $html .= '<p>' . htmlspecialchars($widget['message']) . '</p>';
        
        if (!empty($widget['products'])) {
            $html .= '<div class="backup-products">';
            $html .= '<small class="text-muted">Available solutions:</small><br>';
            foreach ($widget['products'] as $product) {
                $html .= '<span class="label label-default">' . htmlspecialchars($product->name) . '</span> ';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        
        // Action
        $html .= '<div class="col-md-3">';
        $html .= '<button class="btn btn-primary btn-sm zeeway-backup-cta" data-service="' . $widget['service_id'] . '">';
        $html .= htmlspecialchars($widget['cta_text']);
        $html .= '</button>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Generate backup widget for a specific service
     */
    private function generateServiceBackupWidget($service, $status = null)
    {
        if (!$status) {
            $status = $this->getServiceBackupStatus($service);
        }
        
        // Only generate widget for unprotected services
        if ($status['has_backup']) {
            return null;
        }
        
        $widget = $this->backupService->generateBackupCrossSellWidget($service->id);
        
        if (!$widget) {
            return null;
        }
        
        // Add service context
        $widget['service_id'] = $service->id;
        $widget['service_name'] = $service->productname ?: 'Web Hosting';
        
        return $widget;
    }

    /**
     * Get backup dashboard scripts
     */
    private function getBackupDashboardScripts()
    {
        return '
        <script>
        function zeewayViewBackupDetails(serviceId) {
            // AJAX call to get backup details
            $.post("' . $_SERVER['PHP_SELF'] . '", {
                action: "backup_details",
                service_id: serviceId
            }, function(response) {
                if (response.success) {
                    zeewayShowBackupModal(response.data);
                } else {
                    alert("Error loading backup details: " + response.message);
                }
            });
        }
        
        function zeewayEnableBackup(serviceId) {
            // Redirect to backup product selection
            window.location.href = "cart.php?a=add&pid=backup&service_id=" + serviceId;
        }
        
        function zeewayShowBackupModal(backupData) {
            var modal = $("<div class=\"modal fade\" id=\"backupDetailsModal\">");
            modal.html(
                "<div class=\"modal-dialog\">" +
                "<div class=\"modal-content\">" +
                "<div class=\"modal-header\">" +
                "<h4 class=\"modal-title\">Backup Details - " + backupData.domain + "</h4>" +
                "<button type=\"button\" class=\"close\" data-dismiss=\"modal\">&times;</button>" +
                "</div>" +
                "<div class=\"modal-body\">" +
                "<p><strong>Provider:</strong> " + backupData.provider + "</p>" +
                "<p><strong>Last Backup:</strong> " + backupData.last_snapshot_at + "</p>" +
                "<p><strong>Status:</strong> " + (backupData.has_backup ? "Active" : "Inactive") + "</p>" +
                "</div>" +
                "<div class=\"modal-footer\">" +
                "<button type=\"button\" class=\"btn btn-default\" data-dismiss=\"modal\">Close</button>" +
                "</div>" +
                "</div>" +
                "</div>"
            );
            $("body").append(modal);
            modal.modal("show");
            modal.on("hidden.bs.modal", function() {
                modal.remove();
            });
        }
        
        $(document).ready(function() {
            // Handle cross-sell button clicks
            $(".zeeway-backup-cta").click(function() {
                var serviceId = $(this).data("service");
                zeewayEnableBackup(serviceId);
            });
        });
        </script>
        
        <style>
        .zeeway-backup-dashboard .stat-card {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 20px;
            text-align: center;
            position: relative;
            margin-bottom: 20px;
        }
        
        .zeeway-backup-dashboard .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #337ab7;
        }
        
        .zeeway-backup-dashboard .stat-card.protected .stat-number {
            color: #5cb85c;
        }
        
        .zeeway-backup-dashboard .stat-card.unprotected .stat-number {
            color: #d9534f;
        }
        
        .zeeway-backup-dashboard .stat-card i {
            position: absolute;
            top: 10px;
            right: 15px;
            opacity: 0.3;
        }
        
        .zeeway-backup-offer {
            margin-bottom: 15px;
        }
        
        .zeeway-backup-offer .backup-products {
            margin-top: 10px;
        }
        
        .zeeway-backup-offer .backup-products .label {
            margin-right: 5px;
        }
        </style>
        ';
    }

    /**
     * Render multiple backup widgets
     */
    private function renderMultipleBackupWidgets($widgets)
    {
        if (empty($widgets)) {
            return null;
        }
        
        $html = '<div class="zeeway-backup-widgets">';
        $html .= '<h4>Backup Protection Status</h4>';
        
        foreach ($widgets as $widget) {
            $html .= $this->renderSingleWidget($widget);
        }
        
        $html .= '</div>';
        
        return [
            'title' => 'Backup Protection',
            'content' => $html,
            'priority' => 'high'
        ];
    }

    /**
     * Render single backup widget
     */
    private function renderSingleWidget($widget)
    {
        $urgencyClass = 'alert-' . ($widget['urgency'] === 'high' ? 'danger' : 
                                   ($widget['urgency'] === 'medium' ? 'warning' : 'info'));
        
        $html = '<div class="alert ' . $urgencyClass . ' zeeway-backup-widget" data-service-id="' . $widget['service_id'] . '">';
        $html .= '<div class="row">';
        
        // Icon and title
        $html .= '<div class="col-md-2">';
        $html .= '<i class="fa fa-shield-alt fa-2x"></i>';
        $html .= '</div>';
        
        // Content
        $html .= '<div class="col-md-7">';
        $html .= '<h5>' . $widget['title'] . ' - ' . $widget['service_name'] . '</h5>';
        $html .= '<p><strong>' . $widget['domain'] . '</strong></p>';
        $html .= '<p>' . $widget['message'] . '</p>';
        
        if (!empty($widget['products'])) {
            $html .= '<div class="backup-products">';
            $html .= '<small>Available backup solutions:</small><br>';
            foreach ($widget['products'] as $product) {
                $html .= '<span class="label label-info">' . htmlspecialchars($product->name) . '</span> ';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        
        // Action button
        $html .= '<div class="col-md-3">';
        $html .= '<button class="btn btn-primary btn-sm zeeway-backup-cta" data-service="' . $widget['service_id'] . '">';
        $html .= $widget['cta_text'];
        $html .= '</button>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }

    /**
     * Handle backup product selection AJAX request
     */
    public function selectBackupProduct()
    {
        try {
            $serviceId = $_POST['service_id'] ?? null;
            $productId = $_POST['product_id'] ?? null;
            
            if (!$serviceId || !$productId) {
                return ['error' => 'Missing parameters'];
            }
            
            $service = $this->getService($serviceId);
            if (!$service || !$this->canAccessService($service)) {
                return ['error' => 'Access denied'];
            }
            
            // Get product details
            $product = $this->db->table('tblproducts')->where('id', $productId)->first();
            if (!$product) {
                return ['error' => 'Product not found'];
            }
            
            // Generate order link
            $orderLink = $this->generateOrderLink($serviceId, $productId);
            
            return [
                'success' => true,
                'product_name' => $product->name,
                'order_link' => $orderLink,
                'message' => 'Click the link below to add backup protection to your service.'
            ];
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Backup product selection error: ' . $e->getMessage());
            return ['error' => 'An error occurred. Please try again.'];
        }
    }

    /**
     * Generate order link for backup product
     */
    private function generateOrderLink($serviceId, $productId)
    {
        // Build WHMCS cart URL
        $cartUrl = '/cart.php?a=add&pid=' . $productId;
        
        // Add service as addon if applicable
        $service = $this->getService($serviceId);
        if ($service) {
            $cartUrl .= '&domaintype=register&domain=' . urlencode($service->domain);
        }
        
        return $cartUrl;
    }

    /**
     * Get client services
     */
    private function getClientServices($clientId)
    {
        return $this->db->table('tblhosting as h')
            ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
            ->where('h.userid', $clientId)
            ->where('h.domainstatus', 'Active')
            ->select(['h.*', 'p.name as productname'])
            ->get();
    }

    /**
     * Get specific service
     */
    private function getService($serviceId)
    {
        return $this->db->table('tblhosting as h')
            ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
            ->where('h.id', $serviceId)
            ->select(['h.*', 'p.name as productname'])
            ->first();
    }

    /**
     * Check if current client can access service
     */
    private function canAccessService($service)
    {
        $clientId = $this->getCurrentClientId();
        return $clientId && $service->userid == $clientId;
    }

    /**
     * Generate backup status dashboard for client
     */
    public function backupDashboard()
    {
        try {
            $clientId = $this->getCurrentClientId();
            if (!$clientId) {
                return ['error' => 'Not logged in'];
            }
            
            $services = $this->getClientServices($clientId);
            $backupStatus = [];
            
            foreach ($services as $service) {
                $status = $this->backupService->checkDomainBackupStatus($service->domain);
                $backupStatus[$service->id] = [
                    'service' => $service,
                    'backup_status' => $status,
                    'widget' => $this->generateServiceBackupWidget($service)
                ];
            }
            
            return [
                'success' => true,
                'services' => $backupStatus,
                'summary' => $this->generateBackupSummary($backupStatus)
            ];
            
        } catch (Exception $e) {
            $this->whmcsHelper->logActivity('Client backup dashboard error: ' . $e->getMessage());
            return ['error' => 'Unable to load backup status'];
        }
    }

    /**
     * Generate backup summary for client
     */
    private function generateBackupSummary($backupStatus)
    {
        $total = count($backupStatus);
        $protected = 0;
        $needBackup = 0;
        
        foreach ($backupStatus as $status) {
            if ($status['backup_status']['status'] === 'success' && 
                isset($status['backup_status']['backup_status']['has_backup']) && 
                $status['backup_status']['backup_status']['has_backup']) {
                $protected++;
            } else {
                $needBackup++;
            }
        }
        
        return [
            'total_services' => $total,
            'protected_services' => $protected,
            'unprotected_services' => $needBackup,
            'protection_percentage' => $total > 0 ? round(($protected / $total) * 100) : 0
        ];
    }
}
