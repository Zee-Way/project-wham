<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class AclRole extends AbstractModel
{
    protected static $table = 'mod_zw_acl_roles';
    
    protected $fillable = [
        'perm_key',
        'label',
        'default_enabled'
    ];
    
    public static function getAllPermissions()
    {
        return static::orderBy('label')->get();
    }
    
    public static function checkPermission($permKey, $adminId = null)
    {
        $adminId = $adminId ?: ($_SESSION['adminid'] ?? 0);
        
        if (!$adminId) {
            return false;
        }
        
        // Check if this permission exists
        $permission = static::where('perm_key', $permKey)->first();
        if (!$permission) {
            return false;
        }
        
        // For now, check against admin role groups
        // In a full implementation, you'd check against admin_role_permissions table
        $admin = \WHMCS\Database\Capsule::table('tbladmins')->where('id', $adminId)->first();
        if (!$admin) {
            return false;
        }
        
        // Super admins have all permissions
        if ($admin->roleid == 1) {
            return true;
        }
        
        // Check specific permissions (simplified - in real implementation check permissions table)
        return $permission->default_enabled == 1;
    }
    
    public static function requirePermission($permKey, $adminId = null)
    {
        if (!static::checkPermission($permKey, $adminId)) {
            throw new \Exception('Access denied. Required permission: ' . $permKey);
        }
    }
    
    public function isDefaultEnabled()
    {
        return $this->default_enabled == 1;
    }
    
    public static function getPermissionsByCategory()
    {
        $permissions = static::all();
        $categories = [];
        
        foreach ($permissions as $perm) {
            $category = explode('.', $perm->perm_key)[1] ?? 'general';
            $categories[$category][] = $perm;
        }
        
        return $categories;
    }
}
