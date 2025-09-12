<?php

namespace ZeeWay\Services;

use ZeeWay\Models\AclRole;
use Exception;

class AclService
{
    private $db;
    
    public function __construct()
    {
        if (class_exists('\WHMCS\Database\Capsule')) {
            $this->db = '\WHMCS\Database\Capsule';
        } else {
            throw new Exception('WHMCS Database not available');
        }
    }
    
    /**
     * Initialize ACL system with default permissions
     */
    public function initialize()
    {
        try {
            // Install default permissions
            AclRole::installDefaultPermissions();
            
            // Set up default role permissions
            $this->setupDefaultRolePermissions();
            
            return true;
        } catch (Exception $e) {
            error_log('ACL Service initialization error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Set up default permissions for WHMCS roles
     */
    private function setupDefaultRolePermissions()
    {
        // Get WHMCS admin roles
        $roles = $this->db::table('tbladminroles')->get();
        
        foreach ($roles as $role) {
            switch ($role->name) {
                case 'Full Administrator':
                    // Full admins get all permissions
                    $this->grantAllPermissions($role->id);
                    break;
                    
                case 'Support Staff':
                case 'Support Operator':
                    // Support staff get view-only permissions
                    $this->grantSupportPermissions($role->id);
                    break;
                    
                default:
                    // Other roles get minimal permissions
                    $this->grantBasicPermissions($role->id);
                    break;
            }
        }
    }
    
    /**
     * Grant all permissions to a specific admin user
     */
    public function grantAllPermissionsToAdmin($adminId)
    {
        $permissions = array_keys(AclRole::$defaultPermissions);
        $grantedCount = 0;
        
        foreach ($permissions as $permKey) {
            try {
                AclRole::grantPermission($permKey, $adminId);
                $grantedCount++;
            } catch (Exception $e) {
                // Continue with other permissions
                error_log("Failed to grant permission {$permKey} to admin {$adminId}: " . $e->getMessage());
            }
        }
        
        return $grantedCount;
    }
    
    /**
     * Set up module access for Full Administrator and Support Operator roles
     */
    public function setupModuleAccess()
    {
        try {
            // Get Full Administrator role admins (role ID 1 is typically Full Administrator)
            $fullAdmins = $this->db::table('tbladmins')
                ->where('roleid', 1)
                ->where('disabled', 0)
                ->get();
            
            foreach ($fullAdmins as $admin) {
                $this->grantAllPermissionsToAdmin($admin->id);
            }
            
            // Also check for admins with "Full Administrator" role name
            $fullAdminRole = $this->db::table('tbladminroles')
                ->where('name', 'Full Administrator')
                ->first();
            
            if ($fullAdminRole) {
                $admins = $this->db::table('tbladmins')
                    ->where('roleid', $fullAdminRole->id)
                    ->where('disabled', 0)
                    ->get();
                    
                foreach ($admins as $admin) {
                    $this->grantAllPermissionsToAdmin($admin->id);
                }
            }
            
            // Grant permissions to Support Operator role
            $supportRole = $this->db::table('tbladminroles')
                ->whereIn('name', ['Support Operator', 'Support Staff'])
                ->first();
            
            if ($supportRole) {
                $this->grantSupportPermissions($supportRole->id);
            }
            
            // Also grant to primary admin (ID 1) regardless of role
            $primaryAdmin = $this->db::table('tbladmins')
                ->where('id', 1)
                ->where('disabled', 0)
                ->first();
                
            if ($primaryAdmin) {
                $this->grantAllPermissionsToAdmin(1);
            }
            
            return true;
        } catch (Exception $e) {
            error_log('Failed to setup module access: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Grant all permissions to a role
     */
    private function grantAllPermissions($roleId)
    {
        $permissions = array_keys(AclRole::$defaultPermissions);
        return AclRole::bulkGrantPermissions($roleId, $permissions);
    }
    
    /**
     * Grant support staff permissions
     */
    private function grantSupportPermissions($roleId)
    {
        $permissions = [
            'zw.settings.view',
            'zw.diagnostics.view',
            'zw.diagnostics.run',
            'zw.backups.view',
            'zw.snippets.view',
            'zw.snippets.use',
            'zw.wp.view',
            'zw.sso.access'
        ];
        
        return AclRole::bulkGrantPermissions($roleId, $permissions);
    }
    
    /**
     * Grant basic permissions to other roles
     */
    private function grantBasicPermissions($roleId)
    {
        $permissions = [
            'zw.settings.view',
            'zw.diagnostics.view'
        ];
        
        return AclRole::bulkGrantPermissions($roleId, $permissions);
    }
    
    /**
     * Check if current admin has permission
     */
    public function hasPermission($permission)
    {
        return AclRole::checkPermission($permission);
    }
    
    /**
     * Require permission or throw exception
     */
    public function requirePermission($permission)
    {
        AclRole::requirePermission($permission);
    }
    
    /**
     * Get all permissions for admin interface
     */
    public function getPermissionsForAdmin($adminId = null)
    {
        $adminId = $adminId ?: ($_SESSION['adminid'] ?? 0);
        
        if (!$adminId) {
            return [];
        }
        
        return AclRole::getAdminPermissions($adminId);
    }
    
    /**
     * Get permissions organized by category for UI display
     */
    public function getPermissionsByCategory()
    {
        return AclRole::getPermissionsByCategory();
    }
    
    /**
     * Update admin permissions
     */
    public function updateAdminPermissions($adminId, $permissions)
    {
        try {
            $grantedBy = $_SESSION['adminid'] ?? null;
            $updated = 0;
            
            // Get all available permissions
            $allPermissions = array_keys(AclRole::$defaultPermissions);
            
            foreach ($allPermissions as $permKey) {
                if (in_array($permKey, $permissions)) {
                    // Grant permission
                    AclRole::grantPermission($permKey, $adminId, $grantedBy);
                    $updated++;
                } else {
                    // Revoke permission
                    AclRole::revokePermission($permKey, $adminId, $grantedBy);
                }
            }
            
            return $updated;
        } catch (Exception $e) {
            throw new Exception('Failed to update permissions: ' . $e->getMessage());
        }
    }
    
    /**
     * Get permission audit log
     */
    public function getAuditLog($adminId = null, $limit = 50)
    {
        return AclRole::getPermissionAuditLog($adminId, $limit);
    }
    
    /**
     * Validate permission exists
     */
    public function permissionExists($permKey)
    {
        return isset(AclRole::$defaultPermissions[$permKey]);
    }
    
    /**
     * Debug function to check and grant permissions to a specific admin
     */
    public function debugPermissionsForAdmin($adminId)
    {
        $admin = $this->db::table('tbladmins')->where('id', $adminId)->first();
        if (!$admin) {
            return ['error' => "Admin with ID {$adminId} not found"];
        }
        
        $role = null;
        if ($admin->roleid) {
            $role = $this->db::table('tbladminroles')->where('id', $admin->roleid)->first();
        }
        
        $permissions = array_keys(AclRole::$defaultPermissions);
        $granted = 0;
        $failed = [];
        
        foreach ($permissions as $permKey) {
            try {
                AclRole::grantPermission($permKey, $adminId);
                $granted++;
            } catch (Exception $e) {
                $failed[] = ['permission' => $permKey, 'error' => $e->getMessage()];
            }
        }
        
        return [
            'admin_id' => $adminId,
            'admin_username' => $admin->username ?? 'unknown',
            'role_id' => $admin->roleid,
            'role_name' => $role->name ?? 'No role assigned',
            'permissions_granted' => $granted,
            'permissions_failed' => count($failed),
            'failed_permissions' => $failed,
            'total_permissions' => count($permissions)
        ];
    }
    
    /**
     * Get admin role information for debugging
     */
    public function getAdminRoleInfo()
    {
        $roles = $this->db::table('tbladminroles')->get();
        $admins = $this->db::table('tbladmins')->where('disabled', 0)->get();
        
        return [
            'roles' => $roles,
            'admins' => $admins->map(function($admin) {
                $role = null;
                if ($admin->roleid) {
                    $role = $this->db::table('tbladminroles')->where('id', $admin->roleid)->first();
                }
                return [
                    'id' => $admin->id,
                    'username' => $admin->username,
                    'role_id' => $admin->roleid,
                    'role_name' => $role->name ?? 'No role assigned',
                    'disabled' => $admin->disabled
                ];
            })
        ];
    }
    
    /**
     * Check if admin can manage permissions (super admin only)
     */
    public function canManagePermissions($adminId = null)
    {
        $adminId = $adminId ?: ($_SESSION['adminid'] ?? 0);
        
        if (!$adminId) {
            return false;
        }
        
        // Only super admins can manage permissions
        $admin = $this->db::table('tbladmins')->where('id', $adminId)->first();
        return $admin && $admin->roleid == 1;
    }
    
    /**
     * Get statistics about permission usage
     */
    public function getPermissionStats()
    {
        $stats = [
            'total_permissions' => count(AclRole::$defaultPermissions),
            'enabled_by_default' => 0,
            'require_super_admin' => 0,
            'categories' => []
        ];
        
        foreach (AclRole::$defaultPermissions as $permKey => $permData) {
            if ($permData['default_enabled']) {
                $stats['enabled_by_default']++;
            }
            
            if ($permData['requires_super_admin']) {
                $stats['require_super_admin']++;
            }
            
            $category = $permData['category'];
            if (!isset($stats['categories'][$category])) {
                $stats['categories'][$category] = 0;
            }
            $stats['categories'][$category]++;
        }
        
        return $stats;
    }
}
