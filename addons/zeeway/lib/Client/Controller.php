<?php

namespace ZeeWay\Client;
use Exception;
use ZeeWay\Models\BackupStatus;
use ZeeWay\Models\DiagnoseRun;
use ZeeWay\Models\WpConnection;
use ZeeWay\Models\WpMetrics;
use ZeeWay\Models\WpEvents;
use ZeeWay\Services\ClientDiagnosticsService;
use ZeeWay\Services\BackupService;
use ZeeWay\Services\WordPressService;
use WHMCS\Database\Capsule;

class Controller
{
    private $smarty;
    private $vars;
    
    public function __construct()
    {
        global $smarty;
        $this->smarty = $smarty;
    }
    
    public function dispatch($vars)
    {
        $this->vars = $vars;
        $action = $_GET['action'] ?? 'dashboard';
        
        // Check if client is logged in
        if (!isset($_SESSION['uid'])) {
            return $this->renderError('Please log in to access this page');
        }
        
        try {
            switch ($action) {
                case 'diagnostics':
                    return $this->handleDiagnostics();
                case 'run_diagnostics':
                    return $this->runDiagnostics();
                case 'backup_crosssell':
                    return $this->handleBackupCrossSell();
                case 'wordpress':
                    return $this->handleWordPress();
                case 'connect_wordpress_app':
                    return $this->connectWordPressApp();
                case 'connect_wordpress_connector':
                    return $this->connectWordPressConnector();
                case 'test_wordpress_connection':
                    return $this->testWordPressConnection();
                case 'refresh_wordpress_metrics':
                    return $this->refreshWordPressMetrics();
                case 'disconnect_wordpress':
                    return $this->disconnectWordPress();
                case 'ajax':
                    return $this->handleAjax();
                default:
                    return $this->handleDashboard();
            }
        } catch (Exception $e) {
            return $this->renderError('Error: ' . $e->getMessage());
        }
    }
    
    private function handleDashboard()
    {
        $clientId = $_SESSION['uid'];
        
        // Get client's WordPress hosting services
        $services = $this->getClientWordPressServices($clientId);
        
        // Get backup status and WordPress connections for each service
        $backupStatuses = [];
        $crossSellOpportunities = [];
        $wpConnections = [];
        $wpHealthData = [];
        
        foreach ($services as $service) {
            // Backup status
            $backupStatus = BackupStatus::where('service_id', $service->id)->first();
            $backupStatuses[$service->id] = $backupStatus;
            
            // WordPress connection
            $wpConnection = WpConnection::findByService($service->id);
            $wpConnections[$service->id] = $wpConnection;
            
            if ($wpConnection && $wpConnection->isConnected()) {
                $wpService = new WordPressService($wpConnection);
                $wpHealthData[$service->id] = $wpService->getHealthSummary();
            }
            
            // Check if service needs backup cross-sell
            if (!$backupStatus || !$backupStatus->has_backup) {
                try {
                    // Only instantiate BackupService if admin functions are available
                    if (function_exists('getadminpermsarray')) {
                        $backupService = new BackupService();
                        $widget = $backupService->generateBackupCrossSellWidget($service->id);
                        if ($widget) {
                            $crossSellOpportunities[$service->id] = $widget;
                        }
                    } else {
                        // Fallback for client-only context
                        $crossSellOpportunities[$service->id] = [
                            'title' => 'Backup Protection Available',
                            'content' => 'Protect your website with automated backups.',
                            'action' => 'contact'
                        ];
                    }
                } catch (Exception $e) {
                    // Silently fail in client context
                    error_log('ZeeWay Client Backup Widget Error: ' . $e->getMessage());
                }
            }
        }
        
        // Get recent diagnostic runs
        $recentDiagnostics = [];
        foreach ($services as $service) {
            $diagnostics = DiagnoseRun::getLatestForService($service->id, 3);
            if (!$diagnostics->isEmpty()) {
                $recentDiagnostics[$service->id] = $diagnostics;
            }
        }
        
        $this->smarty->assign('services', $services);
        $this->smarty->assign('backupStatuses', $backupStatuses);
        $this->smarty->assign('crossSellOpportunities', $crossSellOpportunities);
        $this->smarty->assign('recentDiagnostics', $recentDiagnostics);
        $this->smarty->assign('wpConnections', $wpConnections);
        $this->smarty->assign('wpHealthData', $wpHealthData);
        $this->smarty->assign('clientDiagnosticsEnabled', $this->isClientDiagnosticsEnabled());
        
        return $this->smarty->fetch(__DIR__ . '/../../templates/client/dashboard.tpl');
    }
    
    private function handleDiagnostics()
    {
        $serviceId = $_GET['service_id'] ?? '';
        
        if (empty($serviceId)) {
            return $this->renderError('Service ID is required');
        }
        
        // Verify service belongs to client
        $service = $this->getClientService($_SESSION['uid'], $serviceId);
        if (!$service) {
            return $this->renderError('Service not found or access denied');
        }
        
        // Get diagnostic history
        $diagnosticRuns = DiagnoseRun::getLatestForService($serviceId, 10);
        
        $this->smarty->assign('service', $service);
        $this->smarty->assign('diagnosticRuns', $diagnosticRuns);
        $this->smarty->assign('canRunDiagnostics', $this->isClientDiagnosticsEnabled());
        
        return $this->smarty->fetch(__DIR__ . '/../../templates/client/diagnostics.tpl');
    }
    
    private function runDiagnostics()
    {
        if (!$this->isClientDiagnosticsEnabled()) {
            return $this->renderError('Client diagnostics are disabled');
        }
        
        $serviceId = $_POST['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        if (empty($serviceId)) {
            return $this->renderError('Service ID is required');
        }
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->renderError('Service not found or access denied');
        }
        
        // Check rate limiting (max 3 runs per hour)
        $recentRuns = DiagnoseRun::where('service_id', $serviceId)
                                ->where('client_id', $clientId)
                                ->where('created_at', '>', date('Y-m-d H:i:s', strtotime('-1 hour')))
                                ->count();
        
        if ($recentRuns >= 3) {
            return $this->renderError('Too many diagnostic runs. Please wait before running again.');
        }
        
        try {
            $diagnosticsService = new ClientDiagnosticsService();
            $result = $diagnosticsService->runDiagnostics($serviceId, $clientId, 'client');
            
            // Return JSON response for AJAX
            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'run_id' => $result['run_id'],
                    'results' => $result['results'],
                    'overall_status' => $result['overall_status']
                ]);
            }
            
            // Redirect to diagnostics page with success
            $this->addSuccessMessage('Diagnostics completed successfully');
            $this->redirect('clientarea.php?action=productdetails&id=' . $serviceId . '&modop=custom&a=zeeway&action=diagnostics');
            
        } catch (Exception $e) {
            if ($_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                http_response_code(500);
                return json_encode([
                    'success' => false,
                    'error' => $e->getMessage()
                ]);
            }
            
            return $this->renderError('Diagnostics failed: ' . $e->getMessage());
        }
    }
    
    private function handleBackupCrossSell()
    {
        $serviceId = $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        if (empty($serviceId)) {
            return $this->renderError('Service ID is required');
        }
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->renderError('Service not found or access denied');
        }
        
        try {
            // Only instantiate BackupService if admin functions are available
            if (function_exists('getadminpermsarray')) {
                $backupService = new BackupService();
                $widget = $backupService->generateBackupCrossSellWidget($serviceId);
            } else {
                // Fallback for client-only context
                $widget = [
                    'title' => 'Backup Protection Available',
                    'content' => 'Protect your website with automated backups.',
                    'action' => 'contact',
                    'fallback' => true
                ];
            }
        } catch (Exception $e) {
            error_log('ZeeWay Client Backup CrossSell Error: ' . $e->getMessage());
            return $this->renderError('Backup service temporarily unavailable');
        }
        
        if (!$widget) {
            return $this->renderError('Backup protection is already enabled for this service');
        }
        
        $this->smarty->assign('service', $service);
        $this->smarty->assign('widget', $widget);
        
        return $this->smarty->fetch(__DIR__ . '/../../templates/client/backup_crosssell.tpl');
    }
    
    private function handleAjax()
    {
        $method = $_GET['method'] ?? '';
        
        switch ($method) {
            case 'get_diagnostic_details':
                return $this->getDiagnosticDetails();
            case 'create_support_ticket':
                return $this->createSupportTicket();
            case 'refresh_backup_status':
                return $this->refreshBackupStatus();
            case 'generate_wp_key':
                return $this->generateWordPressKey();
            default:
                http_response_code(400);
                return json_encode(['error' => 'Invalid method']);
        }
    }
    
    private function getDiagnosticDetails()
    {
        $runId = $_GET['run_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        $run = DiagnoseRun::where('id', $runId)
                         ->where('client_id', $clientId)
                         ->first();
        
        if (!$run) {
            http_response_code(404);
            return json_encode(['error' => 'Diagnostic run not found']);
        }
        
        header('Content-Type: application/json');
        return json_encode([
            'success' => true,
            'run' => [
                'id' => $run->id,
                'created_at' => $run->created_at->format('Y-m-d H:i:s'),
                'overall_status' => $run->getOverallStatus(),
                'results' => $run->getResults()
            ]
        ]);
    }
    
    private function createSupportTicket()
    {
        $runId = $_POST['run_id'] ?? '';
        $subject = $_POST['subject'] ?? 'Diagnostic Report for Service';
        $clientId = $_SESSION['uid'];
        
        $run = DiagnoseRun::where('id', $runId)
                         ->where('client_id', $clientId)
                         ->first();
        
        if (!$run) {
            http_response_code(404);
            return json_encode(['error' => 'Diagnostic run not found']);
        }
        
        try {
            $diagnosticsService = new ClientDiagnosticsService();
            $content = $diagnosticsService->generateSupportTicketContent($runId);
            
            // Create ticket using WHMCS API
            $command = 'OpenTicket';
            $postData = [
                'clientid' => $clientId,
                'deptid' => 1, // Support department
                'subject' => $subject,
                'message' => $content,
                'priority' => 'Medium'
            ];
            
            $result = localAPI($command, $postData);
            
            if ($result['result'] === 'success') {
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'ticket_id' => $result['id'],
                    'message' => 'Support ticket created successfully'
                ]);
            } else {
                throw new \Exception($result['message']);
            }
            
        } catch (Exception $e) {
            http_response_code(500);
            return json_encode([
                'success' => false,
                'error' => 'Failed to create ticket: ' . $e->getMessage()
            ]);
        }
    }
    
    private function refreshBackupStatus()
    {
        $serviceId = $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            http_response_code(403);
            return json_encode(['error' => 'Access denied']);
        }
        
        try {
            // Only instantiate BackupService if admin functions are available
            if (function_exists('getadminpermsarray')) {
                $backupService = new BackupService();
                $result = $backupService->probeBackupStatus($serviceId);
                
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'status' => $result[$serviceId] ?? ['status' => 'error', 'message' => 'Unknown error']
                ]);
            } else {
                // Fallback for client-only context
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'status' => ['status' => 'unavailable', 'message' => 'Backup status check temporarily unavailable']
                ]);
            }
            
        } catch (Exception $e) {
            http_response_code(500);
            return json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    private function handleWordPress()
    {
        $serviceId = $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        if (empty($serviceId)) {
            return $this->renderError('Service ID is required');
        }
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->renderError('Service not found or access denied');
        }
        
        // Get WordPress connection
        $wpConnection = WpConnection::findByService($serviceId);
        $wpHealth = null;
        $wpEvents = [];
        
        if ($wpConnection) {
            if ($wpConnection->isConnected()) {
                $wpService = new WordPressService($wpConnection);
                $wpHealth = $wpService->getHealthSummary();
            }
            
            // Get recent events
            $wpEvents = WpEvents::getRecentEvents($wpConnection->id, 10);
        }
        
        $this->smarty->assign('service', $service);
        $this->smarty->assign('serviceid', $serviceId);
        $this->smarty->assign('wp_connection', $wpConnection);
        $this->smarty->assign('wp_health', $wpHealth);
        $this->smarty->assign('wp_events', $wpEvents);
        
        return $this->smarty->fetch(__DIR__ . '/../../templates/client/wordpress_connection.tpl');
    }
    
    private function connectWordPressApp()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $siteUrl = $_POST['site_url'] ?? '';
        $username = $_POST['username'] ?? '';
        $appPassword = $_POST['app_password'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->jsonResponse(['success' => false, 'error' => 'Service not found or access denied']);
        }
        
        if (empty($siteUrl) || empty($username) || empty($appPassword)) {
            return $this->jsonResponse(['success' => false, 'error' => 'All fields are required']);
        }
        
        try {
            $connection = WordPressService::connectWithAppPassword($serviceId, $siteUrl, $username, $appPassword);
            
            if ($connection->isConnected()) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'WordPress site connected successfully',
                    'connection_id' => $connection->id
                ]);
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'Failed to connect to WordPress site. Please check your credentials.'
                ]);
            }
            
        } catch (\Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Connection failed: ' . $e->getMessage()
            ]);
        }
    }
    
    private function connectWordPressConnector()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $siteUrl = $_POST['site_url'] ?? '';
        $oneTimeKey = $_POST['one_time_key'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->jsonResponse(['success' => false, 'error' => 'Service not found or access denied']);
        }
        
        if (empty($siteUrl) || empty($oneTimeKey)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Site URL and connection key are required']);
        }
        
        try {
            $connection = WordPressService::connectWithConnector($serviceId, $siteUrl, $oneTimeKey);
            
            if ($connection->isConnected()) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'WordPress site connected successfully via connector plugin',
                    'connection_id' => $connection->id
                ]);
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'Failed to connect to WordPress site. Please check the connector plugin setup.'
                ]);
            }
            
        } catch (\Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Connection failed: ' . $e->getMessage()
            ]);
        }
    }
    
    private function testWordPressConnection()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->jsonResponse(['success' => false, 'error' => 'Service not found or access denied']);
        }
        
        $wpConnection = WpConnection::findByService($serviceId);
        if (!$wpConnection) {
            return $this->jsonResponse(['success' => false, 'message' => 'No WordPress connection found']);
        }
        
        $wpService = new WordPressService($wpConnection);
        $result = $wpService->testConnection();
        
        return $this->jsonResponse($result);
    }
    
    private function refreshWordPressMetrics()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->jsonResponse(['success' => false, 'error' => 'Service not found or access denied']);
        }
        
        $wpConnection = WpConnection::findByService($serviceId);
        if (!$wpConnection) {
            return $this->jsonResponse(['success' => false, 'error' => 'No WordPress connection found']);
        }
        
        if (!$wpConnection->isConnected()) {
            return $this->jsonResponse(['success' => false, 'error' => 'WordPress connection is not active']);
        }
        
        try {
            $wpService = new WordPressService($wpConnection);
            $metrics = $wpService->fetchAndUpdateMetrics();
            
            if ($metrics) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'WordPress metrics refreshed successfully',
                    'last_update' => $metrics->last_check_at
                ]);
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'Failed to refresh metrics. Connection may be inactive.'
                ]);
            }
            
        } catch (\Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Failed to refresh metrics: ' . $e->getMessage()
            ]);
        }
    }
    
    private function disconnectWordPress()
    {
        $serviceId = $_POST['service_id'] ?? $_GET['service_id'] ?? '';
        $clientId = $_SESSION['uid'];
        
        // Verify service belongs to client
        $service = $this->getClientService($clientId, $serviceId);
        if (!$service) {
            return $this->jsonResponse(['success' => false, 'error' => 'Service not found or access denied']);
        }
        
        $wpConnection = WpConnection::findByService($serviceId);
        if (!$wpConnection) {
            return $this->jsonResponse(['success' => false, 'error' => 'No WordPress connection found']);
        }
        
        try {
            $wpService = new WordPressService($wpConnection);
            $result = $wpService->disconnect();
            
            if ($result) {
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'WordPress site disconnected successfully'
                ]);
            } else {
                return $this->jsonResponse([
                    'success' => false,
                    'error' => 'Failed to disconnect WordPress site'
                ]);
            }
            
        } catch (\Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => 'Disconnect failed: ' . $e->getMessage()
            ]);
        }
    }
    
    private function jsonResponse($data)
    {
        header('Content-Type: application/json');
        return json_encode($data);
    }
    
    private function getClientWordPressServices($clientId)
    {
        return Capsule::table('tblhosting as h')
                     ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
                     ->where('h.userid', $clientId)
                     ->where('h.domainstatus', 'Active')
                     ->where('p.servertype', 'zeewaywordpress')
                     ->select('h.*', 'p.name as product_name')
                     ->get();
    }
    
    private function getClientService($clientId, $serviceId)
    {
        return Capsule::table('tblhosting as h')
                     ->join('tblproducts as p', 'h.packageid', '=', 'p.id')
                     ->where('h.userid', $clientId)
                     ->where('h.id', $serviceId)
                     ->select('h.*', 'p.name as product_name')
                     ->first();
    }
    
    private function isClientDiagnosticsEnabled()
    {
        $setting = Capsule::table('tbladdonmodules')
                         ->where('module', 'zeeway')
                         ->where('setting', 'enable_client_diagnostics')
                         ->value('value');
        
        return $setting === 'yes';
    }
    
    private function renderError($message)
    {
        $this->smarty->assign('error', $message);
        return $this->smarty->fetch(__DIR__ . '/../../templates/client/error.tpl');
    }
    
    private function addSuccessMessage($message)
    {
        $_SESSION['zeeway_success'] = $message;
    }
    
    private function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}
