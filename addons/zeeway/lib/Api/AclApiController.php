<?php

namespace Zeeway\Api;

use Zeeway\Services\AclService;
use Zeeway\Models\AclRole;
use Zeeway\Models\AclPermission;

class AclApiController extends BaseApiController
{
    private $aclService;

    public function __construct()
    {
        parent::__construct();
        $this->aclService = new AclService();
    }

    /**
     * GET /api/acl/roles
     * List all roles
     */
    public function getRoles()
    {
        if (!$this->hasPermission('zw.acl.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $roles = AclRole::where('active', 1)->get();
            $result = [];

            foreach ($roles as $role) {
                $result[] = [
                    'id' => $role->id,
                    'name' => $role->name,
                    'description' => $role->description,
                    'level' => $role->level,
                    'is_system' => $role->is_system,
                    'permission_count' => $role->permissions()->count(),
                    'user_count' => $role->users()->count(),
                    'created_at' => $role->created_at,
                    'updated_at' => $role->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch roles: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/acl/roles/{id}
     * Get specific role
     */
    public function getRole($params)
    {
        if (!$this->hasPermission('zw.acl.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $roleId = $params['id'] ?? null;
        if (!$roleId) {
            return $this->errorResponse('Role ID required', 400);
        }

        try {
            $role = AclRole::find($roleId);
            if (!$role) {
                return $this->errorResponse('Role not found', 404);
            }

            $result = [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'level' => $role->level,
                'is_system' => $role->is_system,
                'permissions' => $role->permissions()->pluck('permission_key')->toArray(),
                'users' => $role->users()->get(['id', 'firstname', 'lastname', 'email'])->toArray(),
                'created_at' => $role->created_at,
                'updated_at' => $role->updated_at
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch role: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/acl/roles
     * Create new role
     */
    public function createRole()
    {
        if (!$this->hasPermission('zw.acl.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['name', 'level'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $role = new AclRole();
            $role->name = $data['name'];
            $role->description = $data['description'] ?? '';
            $role->level = $data['level'];
            $role->is_system = 0; // User-created roles are never system roles
            $role->active = 1;
            $role->save();

            // Assign permissions if provided
            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $this->aclService->assignPermissionsToRole($role->id, $data['permissions']);
            }

            return $this->successResponse([
                'id' => $role->id,
                'message' => 'Role created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create role: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/acl/roles/{id}
     * Update role
     */
    public function updateRole($params)
    {
        if (!$this->hasPermission('zw.acl.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $roleId = $params['id'] ?? null;
        if (!$roleId) {
            return $this->errorResponse('Role ID required', 400);
        }

        try {
            $role = AclRole::find($roleId);
            if (!$role) {
                return $this->errorResponse('Role not found', 404);
            }

            if ($role->is_system) {
                return $this->errorResponse('System roles cannot be modified', 400);
            }

            $data = $this->getRequestData();
            
            if (isset($data['name'])) $role->name = $data['name'];
            if (isset($data['description'])) $role->description = $data['description'];
            if (isset($data['level'])) $role->level = $data['level'];
            if (isset($data['active'])) $role->active = $data['active'];
            
            $role->save();

            // Update permissions if provided
            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $this->aclService->assignPermissionsToRole($role->id, $data['permissions']);
            }

            return $this->successResponse(['message' => 'Role updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update role: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/acl/roles/{id}
     * Delete role
     */
    public function deleteRole($params)
    {
        if (!$this->hasPermission('zw.acl.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $roleId = $params['id'] ?? null;
        if (!$roleId) {
            return $this->errorResponse('Role ID required', 400);
        }

        try {
            $role = AclRole::find($roleId);
            if (!$role) {
                return $this->errorResponse('Role not found', 404);
            }

            if ($role->is_system) {
                return $this->errorResponse('System roles cannot be deleted', 400);
            }

            if ($role->users()->count() > 0) {
                return $this->errorResponse('Cannot delete role: it is assigned to users', 400);
            }

            $role->delete();

            return $this->successResponse(['message' => 'Role deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete role: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/acl/permissions
     * List all permissions
     */
    public function getPermissions()
    {
        if (!$this->hasPermission('zw.acl.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $permissions = $this->aclService->getAllPermissions();
            return $this->successResponse($permissions);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch permissions: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/acl/roles/{id}/users
     * Assign user to role
     */
    public function assignUserToRole($params)
    {
        if (!$this->hasPermission('zw.acl.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $roleId = $params['id'] ?? null;
        if (!$roleId) {
            return $this->errorResponse('Role ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['user_id'])) {
                return $this->errorResponse('User ID required', 400);
            }

            $this->aclService->assignUserToRole($data['user_id'], $roleId);

            return $this->successResponse(['message' => 'User assigned to role successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to assign user to role: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/acl/roles/{id}/users/{user_id}
     * Remove user from role
     */
    public function removeUserFromRole($params)
    {
        if (!$this->hasPermission('zw.acl.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $roleId = $params['id'] ?? null;
        $userId = $params['user_id'] ?? null;

        if (!$roleId || !$userId) {
            return $this->errorResponse('Role ID and User ID required', 400);
        }

        try {
            $this->aclService->removeUserFromRole($userId, $roleId);

            return $this->successResponse(['message' => 'User removed from role successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to remove user from role: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/acl/users/{user_id}/permissions
     * Get user permissions
     */
    public function getUserPermissions($params)
    {
        if (!$this->hasPermission('zw.acl.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $userId = $params['user_id'] ?? null;
        if (!$userId) {
            return $this->errorResponse('User ID required', 400);
        }

        try {
            $permissions = $this->aclService->getUserPermissions($userId);
            return $this->successResponse($permissions);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch user permissions: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/acl/check-permission
     * Check if user has specific permission
     */
    public function checkPermission()
    {
        if (!$this->hasPermission('zw.acl.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['user_id', 'permission'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $hasPermission = $this->aclService->hasPermission($data['user_id'], $data['permission']);

            return $this->successResponse([
                'user_id' => $data['user_id'],
                'permission' => $data['permission'],
                'has_permission' => $hasPermission
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to check permission: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/acl/audit
     * Get ACL audit log
     */
    public function getAuditLog()
    {
        if (!$this->hasPermission('zw.acl.audit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $userId = $params['user_id'] ?? null;
        $action = $params['action'] ?? null;
        $limit = min((int)($params['limit'] ?? 50), 200);

        try {
            $auditLog = $this->aclService->getAuditLog($userId, $action, $limit);
            return $this->successResponse($auditLog);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch audit log: ' . $e->getMessage());
        }
    }
}
