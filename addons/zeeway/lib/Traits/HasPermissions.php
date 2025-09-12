<?php

namespace ZeeWay\Traits;

use ZeeWay\Services\AclService;
use Exception;

trait HasPermissions
{
    /**
     * @var AclService
     */
    private $aclService;
    
    /**
     * Get ACL service instance
     */
    protected function getAclService()
    {
        if (!$this->aclService) {
            $this->aclService = new AclService();
        }
        return $this->aclService;
    }
    
    /**
     * Check if current admin has permission
     */
    protected function hasPermission($permission)
    {
        return $this->getAclService()->hasPermission($permission);
    }
    
    /**
     * Require permission or throw exception
     */
    protected function requirePermission($permission)
    {
        if (!$this->hasPermission($permission)) {
            throw new Exception("Access denied. Required permission: $permission");
        }
    }
    
    /**
     * Check if current admin can view settings
     */
    protected function canViewSettings()
    {
        return $this->hasPermission('zw.settings.view');
    }
    
    /**
     * Check if current admin can manage settings
     */
    protected function canManageSettings()
    {
        return $this->hasPermission('zw.settings.manage');
    }
    
    /**
     * Check if current admin can view diagnostics
     */
    protected function canViewDiagnostics()
    {
        return $this->hasPermission('zw.diagnostics.view');
    }
    
    /**
     * Check if current admin can run diagnostics
     */
    protected function canRunDiagnostics()
    {
        return $this->hasPermission('zw.diagnostics.run');
    }
    
    /**
     * Check if current admin can view backups
     */
    protected function canViewBackups()
    {
        return $this->hasPermission('zw.backups.view');
    }
    
    /**
     * Check if current admin can manage backups
     */
    protected function canManageBackups()
    {
        return $this->hasPermission('zw.backups.manage');
    }
    
    /**
     * Check if current admin can view snippets
     */
    protected function canViewSnippets()
    {
        return $this->hasPermission('zw.snippets.view');
    }
    
    /**
     * Check if current admin can manage snippets
     */
    protected function canManageSnippets()
    {
        return $this->hasPermission('zw.snippets.manage');
    }
    
    /**
     * Check if current admin can view secrets
     */
    protected function canViewSecrets()
    {
        return $this->hasPermission('zw.secrets.view');
    }
    
    /**
     * Check if current admin can manage secrets
     */
    protected function canManageSecrets()
    {
        return $this->hasPermission('zw.secrets.manage');
    }
    
    /**
     * Check if current admin can view WordPress connections
     */
    protected function canViewWpConnections()
    {
        return $this->hasPermission('zw.wp.view');
    }
    
    /**
     * Check if current admin can manage WordPress connections
     */
    protected function canManageWpConnections()
    {
        return $this->hasPermission('zw.wp.manage');
    }
    
    /**
     * Check if current admin can view pricing rules
     */
    protected function canViewPricingRules()
    {
        return $this->hasPermission('zw.pricing.view');
    }
    
    /**
     * Check if current admin can manage pricing rules
     */
    protected function canManagePricingRules()
    {
        return $this->hasPermission('zw.pricing.manage');
    }
    
    /**
     * Check if current admin can access SSO
     */
    protected function canAccessSso()
    {
        return $this->hasPermission('zw.sso.access');
    }
    
    /**
     * Check if current admin can audit SSO
     */
    protected function canAuditSso()
    {
        return $this->hasPermission('zw.sso.audit');
    }
    
    /**
     * Get current admin ID
     */
    protected function getCurrentAdminId()
    {
        return $_SESSION['adminid'] ?? 0;
    }
    
    /**
     * Check if current admin is super admin
     */
    protected function isSuperAdmin()
    {
        $adminId = $this->getCurrentAdminId();
        if (!$adminId) {
            return false;
        }
        
        try {
            $db = '\WHMCS\Database\Capsule';
            $admin = $db::table('tbladmins')->where('id', $adminId)->first();
            return $admin && $admin->roleid == 1;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get permissions for current admin (for UI purposes)
     */
    protected function getCurrentAdminPermissions()
    {
        return $this->getAclService()->getPermissionsForAdmin($this->getCurrentAdminId());
    }
    
    /**
     * Filter array based on permission requirements
     */
    protected function filterByPermission($items, $permissionField)
    {
        return array_filter($items, function($item) use ($permissionField) {
            if (isset($item[$permissionField])) {
                return $this->hasPermission($item[$permissionField]);
            }
            return true;
        });
    }
    
    /**
     * Get navigation items filtered by permissions
     */
    protected function getFilteredNavigation($navigationItems)
    {
        return array_filter($navigationItems, function($item) {
            if (isset($item['permission'])) {
                return $this->hasPermission($item['permission']);
            }
            return true;
        });
    }
    
    /**
     * Log security event
     */
    protected function logSecurityEvent($action, $details = null)
    {
        $message = "ZeeWay Security: $action";
        if ($details) {
            $message .= " - $details";
        }
        
        if (function_exists('logActivity')) {
            logActivity($message, null, ['admin_id' => $this->getCurrentAdminId()]);
        }
    }
    
    /**
     * Validate action permission and log attempt
     */
    protected function validateAndLogAction($permission, $action)
    {
        if (!$this->hasPermission($permission)) {
            $this->logSecurityEvent("Access denied for action: $action", "Required permission: $permission");
            throw new Exception("Access denied. Required permission: $permission");
        }
        
        $this->logSecurityEvent("Authorized action: $action");
        return true;
    }
}
