<?php
/**
 * ZeeWay Licensing Admin Interface
 * 
 * Provides admin interface for license management, status viewing, and manual validation
 */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/zeeway_functions.php';

use ZeeWay\Controllers\Admin\LicensingController;

// Initialize WHMCS
if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

try {
    $controller = new LicensingController();
    
    // Handle AJAX requests
    if (isset($_GET['ajax'])) {
        $action = $_GET['ajax'];
        
        switch ($action) {
            case 'validate_service':
                $controller->validateService();
                break;
                
            case 'validate_all':
                $controller->validateAll();
                break;
                
            case 'get_configuration':
                $controller->getConfiguration();
                break;
                
            default:
                header('HTTP/1.1 404 Not Found');
                echo json_encode(['success' => false, 'message' => 'Unknown action']);
                exit;
        }
    }
    
    // Render main dashboard
    echo $controller->index();
    
} catch (Exception $e) {
    error_log('ZeeWay Licensing Admin Error: ' . $e->getMessage());
    echo '<div class="alert alert-danger">Error loading licensing interface: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
