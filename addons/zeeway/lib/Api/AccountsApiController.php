<?php

namespace ZeeWay\Api;

use ZeeWay\Api\BaseApiController;
use ZeeWay\Services\AccountService;
use Exception;

/**
 * Accounts API Controller
 * 
 * RESTful API for managing LogicBoxes accounts
 */
class AccountsApiController extends BaseApiController
{
    private $accountService;
    
    public function __construct()
    {
        parent::__construct();
        $this->accountService = new AccountService();
    }
    
    public function dispatch()
    {
        switch ($this->method) {
            case 'GET':
                if (isset($_GET['id'])) {
                    return $this->show();
                } else {
                    return $this->index();
                }
                break;
                
            case 'POST':
                if (isset($_GET['id']) && $_GET['endpoint'] === "accounts/{$_GET['id']}/test") {
                    return $this->testConnection();
                } else {
                    return $this->create();
                }
                break;
                
            case 'PUT':
                return $this->update();
                
            case 'DELETE':
                return $this->delete();
                
            default:
                throw new Exception('Method not allowed', 405);
        }
    }
    
    /**
     * GET /api/v1/accounts
     * List all accounts with optional filtering
     */
    public function index()
    {
        $this->requirePermission('zw.accounts.view');
        $this->logApiAccess('LIST_ACCOUNTS');
        
        try {
            $filters = [
                'enabled' => $this->getParam('enabled'),
                'product_group' => $this->getParam('product_group'),
                'search' => $this->getParam('search')
            ];
            
            $accounts = $this->accountService->getAccounts($filters);
            
            return $this->success($accounts, 'Accounts retrieved successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to retrieve accounts: ' . $e->getMessage());
        }
    }
    
    /**
     * GET /api/v1/accounts/{id}
     * Get specific account details
     */
    public function show()
    {
        $this->requirePermission('zw.accounts.view');
        
        $id = $this->getParam('id');
        if (!$id) {
            return $this->error('Account ID required', 400);
        }
        
        $this->logApiAccess('GET_ACCOUNT', "ID: {$id}");
        
        try {
            $account = $this->accountService->getAccount($id);
            if (!$account) {
                return $this->error('Account not found', 404);
            }
            
            return $this->success($account, 'Account retrieved successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to retrieve account: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /api/v1/accounts
     * Create new account
     */
    public function create()
    {
        $this->requirePermission('zw.accounts.manage');
        $this->logApiAccess('CREATE_ACCOUNT');
        
        try {
            $this->validateRequired(['account_name', 'api_key', 'reseller_id']);
            
            $accountData = [
                'account_name' => $this->getParam('account_name'),
                'api_key' => $this->getParam('api_key'),
                'reseller_id' => $this->getParam('reseller_id'),
                'sandbox_mode' => $this->getParam('sandbox_mode', false),
                'enabled' => $this->getParam('enabled', true),
                'product_groups' => $this->getParam('product_groups', ''),
                'notes' => $this->getParam('notes', '')
            ];
            
            $accountId = $this->accountService->createAccount($accountData);
            
            return $this->success([
                'id' => $accountId,
                'message' => 'Account created successfully'
            ], 'Account created successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to create account: ' . $e->getMessage());
        }
    }
    
    /**
     * PUT /api/v1/accounts/{id}
     * Update existing account
     */
    public function update()
    {
        $this->requirePermission('zw.accounts.manage');
        
        $id = $this->getParam('id');
        if (!$id) {
            return $this->error('Account ID required', 400);
        }
        
        $this->logApiAccess('UPDATE_ACCOUNT', "ID: {$id}");
        
        try {
            $accountData = [];
            
            // Only include provided fields
            $updatableFields = ['account_name', 'api_key', 'reseller_id', 'sandbox_mode', 'enabled', 'product_groups', 'notes'];
            foreach ($updatableFields as $field) {
                if (isset($this->requestData[$field])) {
                    $accountData[$field] = $this->requestData[$field];
                }
            }
            
            if (empty($accountData)) {
                return $this->error('No data provided for update', 400);
            }
            
            $success = $this->accountService->updateAccount($id, $accountData);
            
            if (!$success) {
                return $this->error('Account not found or update failed', 404);
            }
            
            return $this->success(null, 'Account updated successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to update account: ' . $e->getMessage());
        }
    }
    
    /**
     * DELETE /api/v1/accounts/{id}
     * Delete account
     */
    public function delete()
    {
        $this->requirePermission('zw.accounts.manage');
        
        $id = $this->getParam('id');
        if (!$id) {
            return $this->error('Account ID required', 400);
        }
        
        $this->logApiAccess('DELETE_ACCOUNT', "ID: {$id}");
        
        try {
            $success = $this->accountService->deleteAccount($id);
            
            if (!$success) {
                return $this->error('Account not found or delete failed', 404);
            }
            
            return $this->success(null, 'Account deleted successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to delete account: ' . $e->getMessage());
        }
    }
    
    /**
     * POST /api/v1/accounts/{id}/test
     * Test account connection
     */
    public function testConnection()
    {
        $this->requirePermission('zw.accounts.view');
        
        $id = $this->getParam('id');
        if (!$id) {
            return $this->error('Account ID required', 400);
        }
        
        $this->logApiAccess('TEST_CONNECTION', "ID: {$id}");
        
        try {
            $result = $this->accountService->testConnectivity($id);
            
            return $this->success($result, 'Connection test completed');
            
        } catch (Exception $e) {
            return $this->error('Connection test failed: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/v1/accounts/{id}/egress-ip
     * Update account egress IP
     */
    public function updateEgressIP()
    {
        $this->requirePermission('zw.accounts.manage');
        
        $id = $this->getParam('id');
        if (!$id) {
            return $this->error('Account ID required', 400);
        }

        $ip = $this->getParam('ip', 'required');
        if (!$ip) {
            return $this->error('IP address required', 400);
        }
        
        $this->logApiAccess('UPDATE_EGRESS_IP', "ID: {$id}, IP: {$ip}");
        
        try {
            $result = $this->accountService->updateEgressIP($id, $ip);
            
            return $this->success(['updated' => $result], 'Egress IP updated successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to update egress IP: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/accounts/by-group/{group}
     * Get accounts by product group
     */
    public function getByProductGroup()
    {
        $this->requirePermission('zw.accounts.view');
        
        $group = $this->getParam('group');
        if (!$group) {
            return $this->error('Product group required', 400);
        }
        
        $this->logApiAccess('GET_ACCOUNTS_BY_GROUP', "Group: {$group}");
        
        try {
            $accounts = $this->accountService->getAccountsByProductGroup($group);
            
            return $this->success($accounts, 'Accounts retrieved successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to retrieve accounts: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/v1/accounts/connectivity-stats
     * Get connectivity statistics
     */
    public function getConnectivityStats()
    {
        $this->requirePermission('zw.accounts.view');
        
        $this->logApiAccess('GET_CONNECTIVITY_STATS');
        
        try {
            $stats = $this->accountService->getConnectivityStats();
            
            return $this->success($stats, 'Connectivity statistics retrieved successfully');
            
        } catch (Exception $e) {
            return $this->error('Failed to retrieve connectivity stats: ' . $e->getMessage());
        }
    }
}
