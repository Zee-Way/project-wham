<?php

namespace ZeeWay\Controllers;

use ZeeWay\Services\AclService;
use ZeeWay\Models\AclRole;
use Exception;

class AclController
{
    private $aclService;
    
    public function __construct()
    {
        $this->aclService = new AclService();
    }
    
    /**
     * Display ACL management interface
     */
    public function index()
    {
        try {
            // Check if current admin can manage permissions
            if (!$this->aclService->canManagePermissions()) {
                throw new Exception('Access denied. Only super administrators can manage permissions.');
            }
            
            $data = [
                'permissions_by_category' => $this->aclService->getPermissionsByCategory(),
                'permission_stats' => $this->aclService->getPermissionStats(),
                'audit_log' => $this->aclService->getAuditLog(null, 20),
                'page_title' => 'ZeeWay Access Control Management'
            ];
            
            return $this->renderTemplate('admin/acl/index', $data);
        } catch (Exception $e) {
            return $this->renderError($e->getMessage());
        }
    }
    
    /**
     * Display admin permissions management
     */
    public function manageAdmin($adminId)
    {
        try {
            // Check permissions
            if (!$this->aclService->canManagePermissions()) {
                throw new Exception('Access denied. Only super administrators can manage permissions.');
            }
            
            // Get admin details
            $db = '\WHMCS\Database\Capsule';
            $admin = $db::table('tbladmins')->where('id', $adminId)->first();
            
            if (!$admin) {
                throw new Exception('Admin not found.');
            }
            
            $data = [
                'admin' => $admin,
                'admin_permissions' => $this->aclService->getPermissionsForAdmin($adminId),
                'permissions_by_category' => $this->aclService->getPermissionsByCategory(),
                'audit_log' => $this->aclService->getAuditLog($adminId, 10),
                'page_title' => 'Manage Permissions for ' . $admin->username
            ];
            
            return $this->renderTemplate('admin/acl/manage_admin', $data);
        } catch (Exception $e) {
            return $this->renderError($e->getMessage());
        }
    }
    
    /**
     * Update admin permissions
     */
    public function updatePermissions()
    {
        try {
            // Check permissions
            if (!$this->aclService->canManagePermissions()) {
                throw new Exception('Access denied. Only super administrators can manage permissions.');
            }
            
            $adminId = $_POST['admin_id'] ?? null;
            $permissions = $_POST['permissions'] ?? [];
            
            if (!$adminId) {
                throw new Exception('Admin ID is required.');
            }
            
            // Validate permissions
            foreach ($permissions as $permKey) {
                if (!$this->aclService->permissionExists($permKey)) {
                    throw new Exception('Invalid permission: ' . $permKey);
                }
            }
            
            // Update permissions
            $updated = $this->aclService->updateAdminPermissions($adminId, $permissions);
            
            // Log the change
            if (function_exists('logActivity')) {
                logActivity("ZeeWay ACL: Updated permissions for admin $adminId ($updated permissions)", null, $_SESSION['adminid'] ?? null);
            }
            
            return $this->jsonResponse([
                'success' => true,
                'message' => "Successfully updated $updated permissions.",
                'updated_count' => $updated
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Initialize ACL system
     */
    public function initialize()
    {
        try {
            // Check permissions
            if (!$this->aclService->canManagePermissions()) {
                throw new Exception('Access denied. Only super administrators can initialize ACL.');
            }
            
            $success = $this->aclService->initialize();
            
            if ($success) {
                if (function_exists('logActivity')) {
                    logActivity('ZeeWay ACL System Initialized', null, ['admin_id' => $_SESSION['adminid'] ?? null]);
                }
                
                return $this->jsonResponse([
                    'success' => true,
                    'message' => 'ACL system initialized successfully.'
                ]);
            } else {
                throw new Exception('Failed to initialize ACL system.');
            }
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Get admin list for permission management
     */
    public function getAdminList()
    {
        try {
            // Check permissions
            if (!$this->aclService->canManagePermissions()) {
                throw new Exception('Access denied.');
            }
            
            $db = '\WHMCS\Database\Capsule';
            $admins = $db::table('tbladmins')
                ->select(['id', 'username', 'firstname', 'lastname', 'email', 'roleid', 'disabled'])
                ->where('disabled', 0)
                ->orderBy('username')
                ->get();
            
            // Get role names
            $roles = $db::table('tbladminroles')->pluck('name', 'id');
            
            // Add role names to admin data
            foreach ($admins as $admin) {
                $admin->role_name = $roles[$admin->roleid] ?? 'Unknown';
                $admin->permission_count = count($this->aclService->getPermissionsForAdmin($admin->id));
            }
            
            return $this->jsonResponse([
                'success' => true,
                'admins' => $admins
            ]);
            
        } catch (Exception $e) {
            return $this->jsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Render template with ZeeWay wrapper
     */
    private function renderTemplate($template, $data = [])
    {
        // This would integrate with WHMCS template system
        // For now, return a simple array structure
        return [
            'template' => $template,
            'data' => $data,
            'type' => 'admin_page'
        ];
    }
    
    /**
     * Render error page
     */
    private function renderError($message)
    {
        return [
            'template' => 'admin/error',
            'data' => ['error_message' => $message],
            'type' => 'error_page'
        ];
    }
    
    /**
     * Return JSON response
     */
    private function jsonResponse($data)
    {
        header('Content-Type: application/json');
        return json_encode($data);
    }
    
    /**
     * Middleware to check ZeeWay module access
     */
    public static function checkModuleAccess()
    {
        // Check if admin has access to ZeeWay module
        $adminId = $_SESSION['adminid'] ?? 0;
        
        if (!$adminId) {
            throw new Exception('Admin session required.');
        }
        
        // Check basic module access
        $aclService = new AclService();
        if (!$aclService->hasPermission('zw.settings.view')) {
            throw new Exception('Access denied to ZeeWay module.');
        }
        
        return true;
    }
}
