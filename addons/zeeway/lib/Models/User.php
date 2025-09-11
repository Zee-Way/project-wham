<?php

namespace ZeeWay\Models;

use ZeeWay\Database\DatabaseService;
use ZeeWay\Services\AclService;
use ZeeWay\Traits\HasPermissions;

/**
 * User model for ACL integration
 * Represents WHMCS admin users with ZeeWay permissions
 */
class User extends AbstractModel
{
    use HasPermissions;

    protected $table = 'tbladmins';
    protected $primaryKey = 'id';
    
    protected $fillable = [
        'username',
        'firstname', 
        'lastname',
        'email',
        'roleid'
    ];
    
    protected $hidden = [
        'password'
    ];

    /**
     * Get user's full name
     */
    public function getFullNameAttribute()
    {
        return trim($this->firstname . ' ' . $this->lastname);
    }

    /**
     * Get user's display name (full name or username)
     */
    public function getDisplayNameAttribute()
    {
        $fullName = $this->getFullNameAttribute();
        return !empty($fullName) ? $fullName : $this->username;
    }

    /**
     * Get user's role
     */
    public function getRole()
    {
        $db = DatabaseService::getInstance();
        return $db->table('tbladminroles')->where('id', $this->roleid)->first();
    }

    /**
     * Check if user has a specific permission
     */
    public function hasPermission($permission)
    {
        $aclService = new AclService();
        
        // Set the admin context for ACL check
        if (isset($_SESSION['adminid'])) {
            $originalAdminId = $_SESSION['adminid'];
        }
        $_SESSION['adminid'] = $this->id;
        
        $result = $aclService->hasPermission($permission);
        
        // Restore original admin context
        if (isset($originalAdminId)) {
            $_SESSION['adminid'] = $originalAdminId;
        } else {
            unset($_SESSION['adminid']);
        }
        
        return $result;
    }

    /**
     * Check if user has any of the given permissions
     */
    public function hasAnyPermission(array $permissions)
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if user has all of the given permissions
     */
    public function hasAllPermissions(array $permissions)
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get all permissions for this user
     */
    public function getPermissions()
    {
        $aclService = new AclService();
        return $aclService->getPermissionsForAdmin($this->id);
    }

    /**
     * Grant a permission to this user
     */
    public function grantPermission($permission)
    {
        $aclService = new AclService();
        $permissions = $this->getPermissions();
        
        if (!in_array($permission, $permissions)) {
            $permissions[] = $permission;
            return $aclService->updateAdminPermissions($this->id, $permissions);
        }
        
        return true;
    }

    /**
     * Revoke a permission from this user
     */
    public function revokePermission($permission)
    {
        $aclService = new AclService();
        $permissions = $this->getPermissions();
        
        $permissions = array_filter($permissions, function($p) use ($permission) {
            return $p !== $permission;
        });
        
        return $aclService->updateAdminPermissions($this->id, array_values($permissions));
    }

    /**
     * Sync user permissions (replace all permissions with new set)
     */
    public function syncPermissions(array $permissions)
    {
        $aclService = new AclService();
        return $aclService->updateAdminPermissions($this->id, $permissions);
    }

    /**
     * Check if user is active
     */
    public function isActive()
    {
        return $this->disabled == 0;
    }

    /**
     * Check if user is super admin
     */
    public function isSuperAdmin()
    {
        // Check if user has the super admin permission
        return $this->hasPermission('zeeway.super_admin');
    }

    /**
     * Get current logged in user
     */
    public static function current()
    {
        if (!isset($_SESSION['adminid'])) {
            return null;
        }

        return static::find($_SESSION['adminid']);
    }

    /**
     * Scope to active users only
     */
    public function scopeActive($query)
    {
        return $query->where('disabled', 0);
    }

    /**
     * Scope to users with ZeeWay permissions
     */
    public function scopeWithZeeWayAccess($query)
    {
        $db = DatabaseService::getInstance();
        
        // Get user IDs that have any ZeeWay permission
        $userIds = $db->table('zeeway_user_permissions as up')
            ->join('zeeway_permissions as p', 'up.permission_id', '=', 'p.id')
            ->where('p.name', 'like', 'zeeway.%')
            ->pluck('up.user_id')
            ->toArray();

        return $query->whereIn('id', $userIds);
    }

    /**
     * Create a new user with ZeeWay permissions
     */
    public static function createWithPermissions($userData, $permissions = [])
    {
        $user = static::create($userData);
        
        if (!empty($permissions)) {
            $user->syncPermissions($permissions);
        }
        
        return $user;
    }
}
