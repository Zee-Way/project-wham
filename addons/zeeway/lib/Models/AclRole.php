<?php

namespace ZeeWay\Models;

use ZeeWay\Models\AbstractModel;
use Exception;

class AclRole extends AbstractModel
{
    protected static $table = 'mod_zw_acl_roles';
    protected static $permissionsTable = 'mod_zw_acl_permissions';

    /**
     * ZeeWay permission definitions
     */
    public static $defaultPermissions = [
        // Settings Management
        'zw.settings.view' => [
            'label' => 'View Settings',
            'category' => 'settings',
            'description' => 'View ZeeWay module settings',
            'default_enabled' => 1,
            'requires_super_admin' => 0
        ],
        'zw.settings.manage' => [
            'label' => 'Manage Settings',
            'category' => 'settings', 
            'description' => 'Modify ZeeWay module settings',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ],
        
        // Diagnostics
        'zw.diagnostics.view' => [
            'label' => 'View Diagnostics',
            'category' => 'diagnostics',
            'description' => 'View system diagnostics and health checks',
            'default_enabled' => 1,
            'requires_super_admin' => 0
        ],
        'zw.diagnostics.run' => [
            'label' => 'Run Diagnostics',
            'category' => 'diagnostics',
            'description' => 'Execute diagnostic tests and health checks',
            'default_enabled' => 0,
            'requires_super_admin' => 0
        ],
        
        // Backup Management
        'zw.backups.view' => [
            'label' => 'View Backups',
            'category' => 'backups',
            'description' => 'View backup status and history',
            'default_enabled' => 1,
            'requires_super_admin' => 0
        ],
        'zw.backups.manage' => [
            'label' => 'Manage Backups',
            'category' => 'backups',
            'description' => 'Trigger backups and manage backup settings',
            'default_enabled' => 0,
            'requires_super_admin' => 0
        ],
        
        // Snippets & Templates
        'zw.snippets.view' => [
            'label' => 'View Snippets',
            'category' => 'snippets',
            'description' => 'View code snippets and templates',
            'default_enabled' => 1,
            'requires_super_admin' => 0
        ],
        'zw.snippets.manage' => [
            'label' => 'Manage Snippets',
            'category' => 'snippets',
            'description' => 'Create and modify code snippets and templates',
            'default_enabled' => 0,
            'requires_super_admin' => 0
        ],
        
        // Secrets Management
        'zw.secrets.view' => [
            'label' => 'View Secrets',
            'category' => 'secrets',
            'description' => 'View encrypted secrets (masked)',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ],
        'zw.secrets.manage' => [
            'label' => 'Manage Secrets',
            'category' => 'secrets',
            'description' => 'Create, modify, and rotate secrets',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ],
        
        // WordPress Connections
        'zw.wp.view' => [
            'label' => 'View WP Connections',
            'category' => 'wordpress',
            'description' => 'View WordPress connection status',
            'default_enabled' => 1,
            'requires_super_admin' => 0
        ],
        'zw.wp.manage' => [
            'label' => 'Manage WP Connections',
            'category' => 'wordpress',
            'description' => 'Configure WordPress connections and settings',
            'default_enabled' => 0,
            'requires_super_admin' => 0
        ],
        
        // Pricing Rules
        'zw.pricing.view' => [
            'label' => 'View Pricing Rules',
            'category' => 'pricing',
            'description' => 'View pricing rules and margin settings',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ],
        'zw.pricing.manage' => [
            'label' => 'Manage Pricing Rules',
            'category' => 'pricing',
            'description' => 'Create and modify pricing rules',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ],
        
        // SSO Management
        'zw.sso.access' => [
            'label' => 'SSO Access',
            'category' => 'sso',
            'description' => 'Generate SSO tokens for LogicBoxes',
            'default_enabled' => 0,
            'requires_super_admin' => 0
        ],
        'zw.sso.audit' => [
            'label' => 'SSO Auditing',
            'category' => 'sso',
            'description' => 'View SSO usage and audit logs',
            'default_enabled' => 0,
            'requires_super_admin' => 1
        ]
    ];

    /**
     * Get database connection
     */
    private static function getDb() {
        if (class_exists('\WHMCS\Database\Capsule')) {
            return '\WHMCS\Database\Capsule';
        }
        throw new Exception('WHMCS Database not available');
    }

    /**
     * Install default permissions into database
     */
    public static function installDefaultPermissions()
    {
        $db = static::getDb();
        
        foreach (static::$defaultPermissions as $permKey => $permData) {
            // Check if permission already exists
            $existing = $db::table(static::$table)
                ->where('perm_key', $permKey)
                ->first();
                
            if (!$existing) {
                $db::table(static::$table)->insert([
                    'perm_key' => $permKey,
                    'label' => $permData['label'],
                    'category' => $permData['category'],
                    'description' => $permData['description'],
                    'default_enabled' => $permData['default_enabled'],
                    'requires_super_admin' => $permData['requires_super_admin'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }

    /**
     * Get all permissions ordered by category and label
     */
    public static function getAllPermissions()
    {
        $db = static::getDb();
        return $db::table(static::$table)
            ->orderBy('category')
            ->orderBy('label')
            ->get();
    }

    /**
     * Check if an admin has a specific permission
     */
    public static function checkPermission($permKey, $adminId = null)
    {
        $db = static::getDb();
        $adminId = $adminId ?: ($_SESSION['adminid'] ?? 0);
        
        if (!$adminId) {
            return false;
        }

        // Get permission definition
        $permission = $db::table(static::$table)
            ->where('perm_key', $permKey)
            ->first();
            
        if (!$permission) {
            return false;
        }

        // Get admin details
        $admin = $db::table('tbladmins')->where('id', $adminId)->first();
        if (!$admin) {
            return false;
        }

        // Super admins (role 1) have all permissions
        if ($admin->roleid == 1) {
            return true;
        }

        // Check for explicit permission grant
        $explicitPermission = $db::table(static::$permissionsTable)
            ->where('admin_id', $adminId)
            ->where('perm_key', $permKey)
            ->where('granted', 1)
            ->first();
            
        if ($explicitPermission) {
            return true;
        }

        // Check role-based permissions (if role_id is set)
        if ($admin->roleid) {
            $rolePermission = $db::table(static::$permissionsTable)
                ->where('role_id', $admin->roleid)
                ->where('perm_key', $permKey)
                ->where('granted', 1)
                ->first();
                
            if ($rolePermission) {
                return true;
            }
        }

        // Fall back to default permission setting
        return $permission->default_enabled == 1;
    }

    /**
     * Grant permission to an admin
     */
    public static function grantPermission($permKey, $adminId, $grantedBy = null)
    {
        $db = static::getDb();
        $grantedBy = $grantedBy ?: ($_SESSION['adminid'] ?? null);
        
        // Remove existing permission (if any)
        $db::table(static::$permissionsTable)
            ->where('admin_id', $adminId)
            ->where('perm_key', $permKey)
            ->delete();
            
        // Insert new permission
        $db::table(static::$permissionsTable)->insert([
            'admin_id' => $adminId,
            'perm_key' => $permKey,
            'granted' => 1,
            'granted_by' => $grantedBy,
            'granted_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        // Log the permission grant
        if (function_exists('logActivity')) {
            logActivity("ZeeWay Permission Granted: $permKey to admin $adminId", null, ['admin_id' => $grantedBy]);
        }
        
        return true;
    }

    /**
     * Revoke permission from an admin
     */
    public static function revokePermission($permKey, $adminId, $revokedBy = null)
    {
        $db = static::getDb();
        $revokedBy = $revokedBy ?: ($_SESSION['adminid'] ?? null);
        
        // Delete the permission
        $deleted = $db::table(static::$permissionsTable)
            ->where('admin_id', $adminId)
            ->where('perm_key', $permKey)
            ->delete();
            
        if ($deleted) {
            // Log the permission revocation
            if (function_exists('logActivity')) {
                logActivity("ZeeWay Permission Revoked: $permKey from admin $adminId", null, ['admin_id' => $revokedBy]);
            }
        }
        
        return $deleted > 0;
    }

    /**
     * Get all permissions for an admin
     */
    public static function getAdminPermissions($adminId)
    {
        $db = static::getDb();
        
        // Get admin details
        $admin = $db::table('tbladmins')->where('id', $adminId)->first();
        if (!$admin) {
            return [];
        }

        $permissions = [];
        
        // Get all available permissions
        $allPermissions = static::getAllPermissions();
        
        foreach ($allPermissions as $permission) {
            $hasPermission = static::checkPermission($permission->perm_key, $adminId);
            $permissions[] = [
                'perm_key' => $permission->perm_key,
                'label' => $permission->label,
                'category' => $permission->category,
                'description' => $permission->description,
                'granted' => $hasPermission,
                'default_enabled' => $permission->default_enabled,
                'requires_super_admin' => $permission->requires_super_admin
            ];
        }
        
        return $permissions;
    }

    /**
     * Require a permission, throw exception if not allowed
     */
    public static function requirePermission($permKey, $adminId = null)
    {
        if (!static::checkPermission($permKey, $adminId)) {
            throw new Exception('Access denied. Required permission: ' . $permKey);
        }
    }

    /**
     * Check if permission is default enabled
     */
    public static function isDefaultEnabled($permKey)
    {
        $db = static::getDb();
        $permission = $db::table(static::$table)
            ->where('perm_key', $permKey)
            ->first();
        return $permission && $permission->default_enabled == 1;
    }

    /**
     * Get permissions grouped by category
     */
    public static function getPermissionsByCategory()
    {
        $db = static::getDb();
        $permissions = $db::table(static::$table)->get();
        $categories = [];
        
        foreach ($permissions as $perm) {
            $category = $perm->category;
            if (!isset($categories[$category])) {
                $categories[$category] = [];
            }
            $categories[$category][] = $perm;
        }
        
        return $categories;
    }

    /**
     * Get audit log of permission changes
     */
    public static function getPermissionAuditLog($adminId = null, $limit = 50)
    {
        $db = static::getDb();
        
        $query = $db::table('tblactivitylog')
            ->where('description', 'like', 'ZeeWay Permission%')
            ->orderBy('date', 'desc')
            ->limit($limit);
            
        if ($adminId) {
            $query->where('user', $adminId);
        }
        
        return $query->get();
    }

    /**
     * Bulk grant permissions by role
     */
    public static function bulkGrantPermissions($roleId, $permissions, $grantedBy = null)
    {
        $db = static::getDb();
        $grantedBy = $grantedBy ?: ($_SESSION['adminid'] ?? null);
        
        // Get all admins with this role
        $admins = $db::table('tbladmins')
            ->where('roleid', $roleId)
            ->where('disabled', 0)
            ->get();
            
        $grantedCount = 0;
        
        foreach ($admins as $admin) {
            foreach ($permissions as $permKey) {
                try {
                    static::grantPermission($permKey, $admin->id, $grantedBy);
                    $grantedCount++;
                } catch (Exception $e) {
                    // Continue with other permissions
                }
            }
        }
        
        return $grantedCount;
    }
}
