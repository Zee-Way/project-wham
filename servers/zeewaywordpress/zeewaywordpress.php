<?php

use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

// Auto-load ZeeWay classes if addon is available
if (file_exists(__DIR__ . '/../../addons/zeeway/lib/Api/LogicBoxes.php')) {
    require_once __DIR__ . '/../../addons/zeeway/lib/Api/LogicBoxes.php';
    require_once __DIR__ . '/../../addons/zeeway/lib/Models/Account.php';
    require_once __DIR__ . '/../../addons/zeeway/lib/Services/BackupService.php';
}

/**
 * Define module related meta data.
 */
function zeewaywordpress_MetaData()
{
    return array(
        'DisplayName' => 'Zee-Way WordPress Hosting',
        'APIVersion' => '1.1', // Use API Version 1.1
        'RequiresServer' => false, // Set to true if module requires a server to work
        'DefaultNonSSLPort' => '80', // Default Non-SSL Connection Port
        'DefaultSSLPort' => '443', // Default SSL Connection Port
        'ServiceSingleSignOnLabel' => 'Login to WordPress Panel',
        'AdminSingleSignOnLabel' => 'Login to WordPress Panel as Admin',
    );
}

/**
 * Define product configuration options.
 */
function zeewaywordpress_ConfigOptions()
{
    return array(
        'WordPress Plan Code' => array(
            'Type' => 'text',
            'Size' => '25',
            'Default' => '',
            'Description' => 'LogicBoxes WordPress plan code (e.g., WP_BASIC, WP_PRO)',
        ),
        'Storage Limit (GB)' => array(
            'Type' => 'text',
            'Size' => '10',
            'Default' => '10',
            'Description' => 'Storage allocation in GB',
        ),
        'Bandwidth Limit (GB)' => array(
            'Type' => 'text',
            'Size' => '10',
            'Default' => 'Unlimited',
            'Description' => 'Monthly bandwidth allocation',
        ),
        'Max Databases' => array(
            'Type' => 'text',
            'Size' => '10',
            'Default' => '5',
            'Description' => 'Maximum number of databases',
        ),
        'Max Email Accounts' => array(
            'Type' => 'text',
            'Size' => '10',
            'Default' => '10',
            'Description' => 'Maximum number of email accounts',
        ),
        'Enable Staging' => array(
            'Type' => 'yesno',
            'Description' => 'Enable staging environment',
        ),
        'Enable CDN' => array(
            'Type' => 'yesno',
            'Description' => 'Enable Content Delivery Network',
        ),
        'Backup Retention (days)' => array(
            'Type' => 'dropdown',
            'Options' => '7,14,30,60,90',
            'Default' => '30',
            'Description' => 'Number of days to retain backups',
        ),
    );
}

/**
 * Provision a new instance of a product/service.
 */
function zeewaywordpress_CreateAccount(array $params)
{
    try {
        // Get LogicBoxes API instance
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found. Please configure Zee-Way addon first.';
        }

        // Prepare WordPress hosting parameters
        $wpParams = array(
            'domain' => $params['domain'],
            'plan' => $params['configoption1'], // WordPress Plan Code
            'period' => getBillingPeriodInMonths($params['producttype']),
            'customer_id' => getOrCreateLogicBoxesCustomer($api, $params),
            'wp_username' => generateWordPressUsername($params['domain']),
            'wp_password' => generateSecurePassword(),
        );

        // Create WordPress hosting account via LogicBoxes API
        $result = $api->createWordPressAccount($wpParams);

        if (isset($result['status']) && $result['status'] === 'Success') {
            $orderID = $result['orderid'] ?? $result['order_id'] ?? null;
            
            if ($orderID) {
                // Store LogicBoxes Order ID in custom field
                saveCustomField($params['serviceid'], 'LB Order ID', $orderID);
                
                // Store WordPress credentials
                saveCustomField($params['serviceid'], 'WordPress Username', $wpParams['wp_username']);
                saveCustomField($params['serviceid'], 'WordPress Password', $wpParams['wp_password']);
                
                // Initialize backup status if ZeeWay addon is available
                initializeBackupTracking($params['serviceid'], $params['domain']);
                
                // Log successful creation
                logActivity('Zee-Way WordPress Hosting: Account created successfully for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
                
                return 'success';
            } else {
                return 'Account created but Order ID not returned from LogicBoxes API';
            }
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Unknown error from LogicBoxes API';
            logActivity('Zee-Way WordPress Hosting Creation Failed: ' . $errorMessage . ' for domain ' . $params['domain']);
            return 'Failed to create WordPress hosting account: ' . $errorMessage;
        }

    } catch (Exception $e) {
        logActivity('ZeeWay WordPress Hosting Exception: ' . $e->getMessage());
        return 'Error creating account: ' . $e->getMessage();
    }
}

/**
 * Suspend an instance of a product/service.
 */
function zeewaywordpress_SuspendAccount(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        $result = $api->suspendWordPressAccount($orderID);

        if (isset($result['status']) && $result['status'] === 'Success') {
            logActivity('Zee-Way WordPress Hosting: Account suspended for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
            return 'success';
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Unknown error';
            return 'Failed to suspend account: ' . $errorMessage;
        }

    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting Suspend Exception: ' . $e->getMessage());
        return 'Error suspending account: ' . $e->getMessage();
    }
}

/**
 * Un-suspend instance of a product/service.
 */
function zeewaywordpress_UnsuspendAccount(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        $result = $api->unsuspendWordPressAccount($orderID);

        if (isset($result['status']) && $result['status'] === 'Success') {
            logActivity('Zee-Way WordPress Hosting: Account unsuspended for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
            return 'success';
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Unknown error';
            return 'Failed to unsuspend account: ' . $errorMessage;
        }

    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting Unsuspend Exception: ' . $e->getMessage());
        return 'Error unsuspending account: ' . $e->getMessage();
    }
}

/**
 * Terminate instance of a product/service.
 */
function zeewaywordpress_TerminateAccount(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        $result = $api->deleteWordPressAccount($orderID);

        if (isset($result['status']) && $result['status'] === 'Success') {
            // Clean up custom fields
            deleteCustomField($params['serviceid'], 'LB Order ID');
            deleteCustomField($params['serviceid'], 'WordPress Username');
            deleteCustomField($params['serviceid'], 'WordPress Password');
            
            // Clean up backup tracking if ZeeWay addon is available
            cleanupBackupTracking($params['serviceid']);
            
            logActivity('Zee-Way WordPress Hosting: Account terminated for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
            return 'success';
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Unknown error';
            return 'Failed to terminate account: ' . $errorMessage;
        }

    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting Terminate Exception: ' . $e->getMessage());
        return 'Error terminating account: ' . $e->getMessage();
    }
}

/**
 * Change the password for an instance of a product/service.
 */
function zeewaywordpress_ChangePassword(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        // Get new password from params
        $newPassword = $params['password'] ?? generateSecurePassword();

        // Note: LogicBoxes API might not support direct password change
        // This would depend on their API capabilities
        // For now, we'll update our stored password and log the change
        
        saveCustomField($params['serviceid'], 'WordPress Password', $newPassword);
        
        logActivity('Zee-Way WordPress Hosting: Password updated for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
        return 'success';

    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting Change Password Exception: ' . $e->getMessage());
        return 'Error changing password: ' . $e->getMessage();
    }
}

/**
 * Upgrade or downgrade an instance of a product/service.
 */
function zeewaywordpress_ChangePackage(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        $newPlanCode = $params['configoption1']; // New WordPress Plan Code
        
        $result = $api->upgradeWordPressAccount($orderID, $newPlanCode);

        if (isset($result['status']) && $result['status'] === 'Success') {
            logActivity('Zee-Way WordPress Hosting: Package changed for ' . $params['domain'] . ' to ' . $newPlanCode . ' (Order ID: ' . $orderID . ')');
            return 'success';
        } else {
            $errorMessage = $result['message'] ?? $result['error'] ?? 'Unknown error';
            return 'Failed to change package: ' . $errorMessage;
        }

    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting Change Package Exception: ' . $e->getMessage());
        return 'Error changing package: ' . $e->getMessage();
    }
}

/**
 * Test connection with the given server parameters.
 */
function zeewaywordpress_TestConnection(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return array(
                'success' => false,
                'error' => 'LogicBoxes API configuration not found. Please configure Zee-Way addon first.',
            );
        }

        $result = $api->testConnection();

        if ($result['success']) {
            return array(
                'success' => true,
                'error' => '',
            );
        } else {
            return array(
                'success' => false,
                'error' => 'Connection test failed: ' . $result['message'],
            );
        }

    } catch (Exception $e) {
        return array(
            'success' => false,
            'error' => 'Test connection error: ' . $e->getMessage(),
        );
    }
}

/**
 * Perform single sign-on for a given instance of a product/service.
 */
function zeewaywordpress_ServiceSingleSignOn(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return array(
                'success' => false,
                'errorMsg' => 'LogicBoxes API configuration not found',
            );
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return array(
                'success' => false,
                'errorMsg' => 'LogicBoxes Order ID not found for this service',
            );
        }

        $result = $api->generateSSOToken($orderID);

        if (isset($result['sso_url']) || isset($result['token'])) {
            $loginUrl = $result['sso_url'] ?? ('https://panel.logicboxes.com/login?token=' . $result['token']);
            
            return array(
                'success' => true,
                'redirectTo' => $loginUrl,
            );
        } else {
            return array(
                'success' => false,
                'errorMsg' => 'Failed to generate SSO token: ' . ($result['message'] ?? 'Unknown error'),
            );
        }

    } catch (Exception $e) {
        return array(
            'success' => false,
            'errorMsg' => 'SSO error: ' . $e->getMessage(),
        );
    }
}

/**
 * Perform single sign-on for an admin user.
 */
function zeewaywordpress_AdminSingleSignOn(array $params)
{
    // Admin SSO uses the same mechanism as client SSO for LogicBoxes
    return zeewaywordpress_ServiceSingleSignOn($params);
}

/**
 * Client area output.
 */
function zeewaywordpress_ClientArea(array $params)
{
    // Get service information
    $orderID = getCustomField($params['serviceid'], 'LB Order ID');
    $wpUsername = getCustomField($params['serviceid'], 'WordPress Username');
    
    $clientAreaVars = array();
    
    if ($orderID) {
        try {
            $api = getLogicBoxesAPI($params);
            if ($api) {
                $accountDetails = $api->getWordPressAccountDetails($orderID);
                
                if (isset($accountDetails['status']) && $accountDetails['status'] === 'Success') {
                    $clientAreaVars['accountDetails'] = $accountDetails;
                }
            }
        } catch (Exception $e) {
            logActivity('Zee-Way WordPress Hosting Client Area Error: ' . $e->getMessage());
        }
    }
    
    // Basic service information
    $clientAreaVars['domain'] = $params['domain'];
    $clientAreaVars['orderID'] = $orderID;
    $clientAreaVars['wpUsername'] = $wpUsername;
    $clientAreaVars['planName'] = $params['configoption1'];
    $clientAreaVars['storage'] = $params['configoption2'];
    $clientAreaVars['bandwidth'] = $params['configoption3'];
    
    // Check if ZeeWay addon is available for enhanced features
    $clientAreaVars['zeeWayAvailable'] = class_exists('ZeeWay\Services\BackupService');
    
    if ($clientAreaVars['zeeWayAvailable']) {
        // Get backup status
        try {
            $backupService = new \ZeeWay\Services\BackupService();
            $backupWidget = $backupService->generateBackupCrossSellWidget($params['serviceid']);
            $clientAreaVars['backupWidget'] = $backupWidget;
        } catch (Exception $e) {
            // Backup service not available
        }
        
        // Add diagnostics link
        $clientAreaVars['diagnosticsUrl'] = 'clientarea.php?action=productdetails&id=' . $params['serviceid'] . '&modop=custom&a=zeeway&action=diagnostics';
    }
    
    return array(
        'templatefile' => 'templates/overview',
        'vars' => $clientAreaVars,
    );
}

/**
 * Admin services tab additional fields.
 */
function zeewaywordpress_AdminServicesTabFields(array $params)
{
    $fieldsarray = array();
    
    $orderID = getCustomField($params['serviceid'], 'LB Order ID');
    $wpUsername = getCustomField($params['serviceid'], 'WordPress Username');
    $wpPassword = getCustomField($params['serviceid'], 'WordPress Password');
    
    $fieldsarray['LogicBoxes Order ID'] = $orderID ?: 'Not Set';
    $fieldsarray['WordPress Username'] = $wpUsername ?: 'Not Set';
    $fieldsarray['WordPress Password'] = $wpPassword ? str_repeat('*', strlen($wpPassword)) : 'Not Set';
    
    if ($orderID) {
        try {
            $api = getLogicBoxesAPI($params);
            if ($api) {
                $accountDetails = $api->getWordPressAccountDetails($orderID);
                
                if (isset($accountDetails['status']) && $accountDetails['status'] === 'Success') {
                    $fieldsarray['Account Status'] = $accountDetails['orderstatus'] ?? 'Unknown';
                    $fieldsarray['Creation Date'] = $accountDetails['creationdt'] ?? 'Unknown';
                    $fieldsarray['Expiry Date'] = $accountDetails['endtime'] ?? 'Unknown';
                }
            }
        } catch (Exception $e) {
            $fieldsarray['API Error'] = $e->getMessage();
        }
    }
    
    return $fieldsarray;
}

/**
 * Admin services tab additional actions.
 */
function zeewaywordpress_AdminServicesTabFieldsSave(array $params)
{
    // Handle any admin field updates if needed
    // Currently no editable fields, but this function is required for the tab to work
}

/**
 * Execute actions for this module.
 */
function zeewaywordpress_AdminCustomButtonArray()
{
    return array(
        'Sync Account' => 'syncAccount',
        'Reset WordPress Password' => 'resetWPPassword',
        'Force Backup Check' => 'forceBackupCheck',
    );
}

/**
 * Sync account information from LogicBoxes.
 */
function zeewaywordpress_syncAccount(array $params)
{
    try {
        $api = getLogicBoxesAPI($params);
        if (!$api) {
            return 'LogicBoxes API configuration not found';
        }

        $orderID = getCustomField($params['serviceid'], 'LB Order ID');
        if (!$orderID) {
            return 'LogicBoxes Order ID not found for this service';
        }

        $accountDetails = $api->getWordPressAccountDetails($orderID);
        
        if (isset($accountDetails['status']) && $accountDetails['status'] === 'Success') {
            // Update service status in WHMCS based on LogicBoxes status
            $lbStatus = $accountDetails['orderstatus'] ?? '';
            $whmcsStatus = mapLogicBoxesStatusToWHMCS($lbStatus);
            
            if ($whmcsStatus) {
                Capsule::table('tblhosting')
                      ->where('id', $params['serviceid'])
                      ->update(['domainstatus' => $whmcsStatus]);
            }
            
            logActivity('Zee-Way WordPress Hosting: Account synced for ' . $params['domain'] . ' (Order ID: ' . $orderID . ')');
            return 'Account synchronized successfully';
        } else {
            return 'Failed to sync account: ' . ($accountDetails['message'] ?? 'Unknown error');
        }

    } catch (Exception $e) {
        return 'Sync error: ' . $e->getMessage();
    }
}

/**
 * Reset WordPress password.
 */
function zeewaywordpress_resetWPPassword(array $params)
{
    try {
        $newPassword = generateSecurePassword();
        
        // Update stored password
        saveCustomField($params['serviceid'], 'WordPress Password', $newPassword);
        
        logActivity('ZeeWay WordPress Hosting: WordPress password reset for ' . $params['domain']);
        return 'WordPress password reset to: ' . $newPassword;

    } catch (Exception $e) {
        return 'Password reset error: ' . $e->getMessage();
    }
}

/**
 * Force backup status check.
 */
function zeewaywordpress_forceBackupCheck(array $params)
{
    try {
        if (class_exists('Zee-Way\Services\BackupService')) {
            $backupService = new \ZeeWay\Services\BackupService();
            $result = $backupService->probeBackupStatus($params['serviceid']);
            
            if (isset($result[$params['serviceid']])) {
                $status = $result[$params['serviceid']];
                return 'Backup check completed: ' . ($status['status'] ?? 'Unknown status');
            } else {
                return 'Backup check completed but no results returned';
            }
        } else {
            return 'Zee-Way addon not available for backup checking';
        }

    } catch (Exception $e) {
        return 'Backup check error: ' . $e->getMessage();
    }
}

/**
 * Helper Functions
 */

function getLogicBoxesAPI($params)
{
    if (!class_exists('ZeeWay\Api\LogicBoxes')) {
        return null;
    }
    
    try {
        // Try to get API configuration from ZeeWay addon
        $account = \ZeeWay\Models\Account::getDefault();
        if (!$account) {
            return null;
        }
        
        return new \ZeeWay\Api\LogicBoxes($account->getApiKey(), $account->reseller_id);
    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting API Error: ' . $e->getMessage());
        return null;
    }
}

function getOrCreateLogicBoxesCustomer($api, $params)
{
    // This would typically search for or create a customer in LogicBoxes
    // For now, return a placeholder - in a real implementation, you'd:
    // 1. Search for existing customer by email
    // 2. Create new customer if not found
    // 3. Return customer ID
    
    $clientEmail = $params['clientsdetails']['email'] ?? '';
    
    // Simple implementation - in production you'd want proper customer management
    return 'WHMCS_' . $params['userid'];
}

function getBillingPeriodInMonths($billingcycle)
{
    switch (strtolower($billingcycle)) {
        case 'monthly':
            return 1;
        case 'quarterly':
            return 3;
        case 'semiannually':
            return 6;
        case 'annually':
            return 12;
        case 'biennially':
            return 24;
        case 'triennially':
            return 36;
        default:
            return 12; // Default to annual
    }
}

function generateWordPressUsername($domain)
{
    $domain = preg_replace('/[^a-zA-Z0-9]/', '', $domain);
    return 'wp_' . substr($domain, 0, 8) . '_' . rand(100, 999);
}

function generateSecurePassword($length = 16)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    
    return $password;
}

function saveCustomField($serviceId, $fieldName, $value)
{
    // Get or create custom field
    $field = Capsule::table('tblcustomfields')
                   ->where('fieldname', $fieldName)
                   ->where('type', 'product')
                   ->first();
    
    if (!$field) {
        // Create custom field if it doesn't exist
        $fieldId = Capsule::table('tblcustomfields')->insertGetId([
            'type' => 'product',
            'fieldname' => $fieldName,
            'fieldtype' => 'text',
            'description' => $fieldName,
            'adminonly' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        $fieldId = $field->id;
    }
    
    // Save or update field value
    Capsule::table('tblcustomfieldsvalues')
           ->updateOrInsert(
               ['fieldid' => $fieldId, 'relid' => $serviceId],
               ['value' => $value]
           );
}

function getCustomField($serviceId, $fieldName)
{
    return Capsule::table('tblcustomfieldsvalues as cfv')
                 ->join('tblcustomfields as cf', 'cfv.fieldid', '=', 'cf.id')
                 ->where('cfv.relid', $serviceId)
                 ->where('cf.fieldname', $fieldName)
                 ->where('cf.type', 'product')
                 ->value('cfv.value');
}

function deleteCustomField($serviceId, $fieldName)
{
    $fieldId = Capsule::table('tblcustomfields')
                     ->where('fieldname', $fieldName)
                     ->where('type', 'product')
                     ->value('id');
    
    if ($fieldId) {
        Capsule::table('tblcustomfieldsvalues')
               ->where('fieldid', $fieldId)
               ->where('relid', $serviceId)
               ->delete();
    }
}

function initializeBackupTracking($serviceId, $domain)
{
    try {
        if (class_exists('ZeeWay\Models\BackupStatus')) {
            \ZeeWay\Models\BackupStatus::updateStatus($serviceId, $domain, false, 'none', 'Initial setup - backup not configured');
        }
    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting: Failed to initialize backup tracking: ' . $e->getMessage());
    }
}

function cleanupBackupTracking($serviceId)
{
    try {
        if (class_exists('ZeeWay\Models\BackupStatus')) {
            \ZeeWay\Models\BackupStatus::where('service_id', $serviceId)->delete();
        }
    } catch (Exception $e) {
        logActivity('Zee-Way WordPress Hosting: Failed to cleanup backup tracking: ' . $e->getMessage());
    }
}

function mapLogicBoxesStatusToWHMCS($lbStatus)
{
    $statusMap = [
        'Active' => 'Active',
        'Suspended' => 'Suspended',
        'Deleted' => 'Terminated',
        'Expired' => 'Suspended',
        'Pending' => 'Pending',
    ];
    
    return $statusMap[$lbStatus] ?? null;
}
