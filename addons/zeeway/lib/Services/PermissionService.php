<?php

namespace ZeeWay\Services;

use ZeeWay\Compat\WhmcsCompat;

/**
 * Permission Service
 * 
 * Handles admin permissions and access control for ZeeWay module components.
 * Integrates with WHMCS admin role system to control access to various features.
 */
class PermissionService 
{
    private static $instance = null;
    private $compat;
    private $permissions = [];
    private $adminRoles = [];
    
    /**
     * Permission constants
     */
    const PERMISSIONS = [
        'zeeway.admin_access' => 'Access ZeeWay admin interface',
        'zeeway.dashboard_widgets' => 'View dashboard widgets',
        'zeeway.license_view' => 'View license information',
        'zeeway.license_validate' => 'Validate license status',
        'zeeway.health_view' => 'View system health',
        'zeeway.health_test' => 'Run health diagnostics',
        'zeeway.reports_view' => 'View reports and analytics',
        'zeeway.reports_export' => 'Export report data',
        'zeeway.settings_view' => 'View system settings',
        'zeeway.settings_edit' => 'Modify system settings',
        'zeeway.diagnostics_view' => 'View diagnostic information',
        'zeeway.diagnostics_run' => 'Run diagnostic tests',
        'zeeway.logs_view' => 'View system logs',
        'zeeway.cache_manage' => 'Clear and manage caches'
    ];
    
    /**
     * Default role permissions
     */
    const DEFAULT_PERMISSIONS = [
        'Full Administrator' => 'all',
        'Administrator' => [
            'zeeway.admin_access',
            'zeeway.dashboard_widgets', 
            'zeeway.license_view',
            'zeeway.license_validate',
            'zeeway.health_view',
            'zeeway.health_test',
            'zeeway.reports_view',
            'zeeway.reports_export',
            'zeeway.settings_view',
            'zeeway.settings_edit',
            'zeeway.diagnostics_view',
            'zeeway.diagnostics_run',
            'zeeway.logs_view',
            'zeeway.cache_manage'
        ],
        'Support Manager' => [
            'zeeway.admin_access',
            'zeeway.dashboard_widgets',
            'zeeway.license_view',
            'zeeway.health_view',
            'zeeway.reports_view',
            'zeeway.diagnostics_view',
            'zeeway.logs_view'
        ],
        'Support Staff' => [
            'zeeway.license_view',
            'zeeway.health_view',
            'zeeway.diagnostics_view'
        ]
    ];

    private function __construct() 
    {
        $this->compat = WhmcsCompat::getInstance();
        $this->loadPermissions();
    }

    public static function getInstance(): self 
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Check if current admin has specific permission
     */
    public static function hasPermission(string $permission): bool 
    {
        $instance = self::getInstance();
        return $instance->checkPermission($permission);
    }

    /**
     * Check if current admin has any of the specified permissions
     */
    public static function hasAnyPermission(array $permissions): bool 
    {
        foreach ($permissions as $permission) {
            if (self::hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if current admin has all specified permissions
     */
    public static function hasAllPermissions(array $permissions): bool 
    {
        foreach ($permissions as $permission) {
            if (!self::hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Get current admin info
     */
    private function getCurrentAdmin(): ?array 
    {
        if (!isset($_SESSION['adminid']) || !$_SESSION['adminid']) {
            return null;
        }

        try {
            // Get admin details from WHMCS
            $result = $this->compat->localApi('GetAdminDetails', [
                'adminid' => $_SESSION['adminid']
            ]);

            if ($result['result'] === 'success') {
                return $result;
            }
        } catch (\Exception $e) {
            error_log('ZeeWay Permission Service: Error getting admin details - ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Load permissions for current admin
     */
    private function loadPermissions(): void 
    {
        $admin = $this->getCurrentAdmin();
        if (!$admin) {
            $this->permissions = [];
            return;
        }

        $roleName = $admin['rolename'] ?? 'Support Staff';
        
        // Check if role has all permissions
        if (isset(self::DEFAULT_PERMISSIONS[$roleName])) {
            $rolePermissions = self::DEFAULT_PERMISSIONS[$roleName];
            
            if ($rolePermissions === 'all') {
                // Full administrator has all permissions
                $this->permissions = array_keys(self::PERMISSIONS);
            } else {
                $this->permissions = $rolePermissions;
            }
        } else {
            // Default to minimal permissions for unknown roles
            $this->permissions = self::DEFAULT_PERMISSIONS['Support Staff'];
        }

        // Load custom permissions from database if available
        $this->loadCustomPermissions($admin['adminid'], $roleName);
    }

    /**
     * Load custom permissions from database
     */
    private function loadCustomPermissions(int $adminId, string $roleName): void 
    {
        try {
            $db = DatabaseService::getInstance();
            
            // Try to get custom permissions (if implemented later)
            $customPermissions = $db->select(
                'zeeway_admin_permissions',
                ['permission'],
                [
                    'OR' => [
                        'admin_id' => $adminId,
                        'role_name' => $roleName
                    ],
                    'is_active' => 1
                ]
            );

            if ($customPermissions) {
                $additional = array_column($customPermissions, 'permission');
                $this->permissions = array_unique(array_merge($this->permissions, $additional));
            }
        } catch (\Exception $e) {
            // Ignore errors - table might not exist yet
        }
    }

    /**
     * Check specific permission for current admin
     */
    private function checkPermission(string $permission): bool 
    {
        // Reload permissions if needed
        if (empty($this->permissions)) {
            $this->loadPermissions();
        }

        // Check if permission exists
        if (!isset(self::PERMISSIONS[$permission])) {
            return false;
        }

        // Check if admin has this permission
        return in_array($permission, $this->permissions);
    }

    /**
     * Get all permissions for current admin
     */
    public function getAdminPermissions(): array 
    {
        if (empty($this->permissions)) {
            $this->loadPermissions();
        }
        
        return $this->permissions;
    }

    /**
     * Get all available permissions with descriptions
     */
    public static function getAllPermissions(): array 
    {
        return self::PERMISSIONS;
    }

    /**
     * Get default role permissions
     */
    public static function getDefaultRolePermissions(): array 
    {
        return self::DEFAULT_PERMISSIONS;
    }

    /**
     * Enforce permission requirement (throws exception if not met)
     */
    public static function requirePermission(string $permission): void 
    {
        if (!self::hasPermission($permission)) {
            $admin = self::getInstance()->getCurrentAdmin();
            $adminName = $admin['firstname'] ?? 'Unknown';
            
            throw new \Exception(
                "Access denied: Admin '{$adminName}' does not have permission '{$permission}'"
            );
        }
    }

    /**
     * Create permission-based menu filter
     */
    public static function filterMenuItems(array $menuItems, array $requiredPermissions): array 
    {
        $filtered = [];
        
        foreach ($menuItems as $key => $item) {
            if (isset($requiredPermissions[$key])) {
                if (self::hasPermission($requiredPermissions[$key])) {
                    $filtered[$key] = $item;
                }
            } else {
                // No permission required - include by default
                $filtered[$key] = $item;
            }
        }
        
        return $filtered;
    }

    /**
     * Get admin role name
     */
    public function getAdminRole(): ?string 
    {
        $admin = $this->getCurrentAdmin();
        return $admin['rolename'] ?? null;
    }

    /**
     * Check if current admin is full administrator
     */
    public function isFullAdmin(): bool 
    {
        $role = $this->getAdminRole();
        return $role === 'Full Administrator';
    }

    /**
     * Get permission description
     */
    public static function getPermissionDescription(string $permission): ?string 
    {
        return self::PERMISSIONS[$permission] ?? null;
    }
}
