<?php

namespace Zeeway\Api;

use Zeeway\Services\SecretsService;
use Zeeway\Models\Secret;

class SecretsApiController extends BaseApiController
{
    private $secretsService;

    public function __construct()
    {
        parent::__construct();
        $this->secretsService = new SecretsService();
    }

    /**
     * GET /api/secrets
     * List all secrets (metadata only)
     */
    public function getSecrets()
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $secrets = Secret::where('active', 1)->get();
            $result = [];

            foreach ($secrets as $secret) {
                $result[] = [
                    'id' => $secret->id,
                    'name' => $secret->name,
                    'description' => $secret->description,
                    'type' => $secret->type,
                    'environment' => $secret->environment,
                    'is_encrypted' => $secret->is_encrypted,
                    'last_rotated' => $secret->last_rotated,
                    'expires_at' => $secret->expires_at,
                    'created_at' => $secret->created_at,
                    'updated_at' => $secret->updated_at
                    // Note: actual secret value is never returned
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch secrets: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/secrets/{id}
     * Get specific secret metadata
     */
    public function getSecret($params)
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $secretId = $params['id'] ?? null;
        if (!$secretId) {
            return $this->errorResponse('Secret ID required', 400);
        }

        try {
            $secret = Secret::find($secretId);
            if (!$secret) {
                return $this->errorResponse('Secret not found', 404);
            }

            $result = [
                'id' => $secret->id,
                'name' => $secret->name,
                'description' => $secret->description,
                'type' => $secret->type,
                'environment' => $secret->environment,
                'is_encrypted' => $secret->is_encrypted,
                'last_rotated' => $secret->last_rotated,
                'expires_at' => $secret->expires_at,
                'metadata' => $secret->metadata,
                'created_at' => $secret->created_at,
                'updated_at' => $secret->updated_at
                // Note: actual secret value is never returned via API
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch secret: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/secrets
     * Create new secret
     */
    public function createSecret()
    {
        if (!$this->hasPermission('zw.secrets.create')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['name', 'value', 'type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $secretId = $this->secretsService->createSecret($data);
            
            return $this->successResponse([
                'id' => $secretId,
                'message' => 'Secret created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create secret: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/secrets/{id}
     * Update secret
     */
    public function updateSecret($params)
    {
        if (!$this->hasPermission('zw.secrets.edit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $secretId = $params['id'] ?? null;
        if (!$secretId) {
            return $this->errorResponse('Secret ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            $this->secretsService->updateSecret($secretId, $data);

            return $this->successResponse(['message' => 'Secret updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update secret: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/secrets/{id}
     * Delete secret
     */
    public function deleteSecret($params)
    {
        if (!$this->hasPermission('zw.secrets.delete')) {
            return $this->errorResponse('Access denied', 403);
        }

        $secretId = $params['id'] ?? null;
        if (!$secretId) {
            return $this->errorResponse('Secret ID required', 400);
        }

        try {
            $this->secretsService->deleteSecret($secretId);

            return $this->successResponse(['message' => 'Secret deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete secret: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/secrets/{id}/rotate
     * Rotate secret value
     */
    public function rotateSecret($params)
    {
        if (!$this->hasPermission('zw.secrets.rotate')) {
            return $this->errorResponse('Access denied', 403);
        }

        $secretId = $params['id'] ?? null;
        if (!$secretId) {
            return $this->errorResponse('Secret ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            $result = $this->secretsService->rotateSecret($secretId, $data);

            return $this->successResponse([
                'message' => 'Secret rotated successfully',
                'rotation_id' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to rotate secret: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/secrets/environments
     * List available environments
     */
    public function getEnvironments()
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $environments = $this->secretsService->getEnvironments();
            return $this->successResponse($environments);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch environments: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/secrets/types
     * List available secret types
     */
    public function getSecretTypes()
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $types = $this->secretsService->getSecretTypes();
            return $this->successResponse($types);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch secret types: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/secrets/validate
     * Validate secret configuration
     */
    public function validateSecret()
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            $validation = $this->secretsService->validateSecret($data);
            
            return $this->successResponse($validation);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to validate secret: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/secrets/audit
     * Get secret access audit log
     */
    public function getAuditLog()
    {
        if (!$this->hasPermission('zw.secrets.audit')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $secretId = $params['secret_id'] ?? null;
        $limit = min((int)($params['limit'] ?? 50), 200);

        try {
            $auditLog = $this->secretsService->getAuditLog($secretId, $limit);
            return $this->successResponse($auditLog);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch audit log: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/secrets/expiring
     * Get secrets that are expiring soon
     */
    public function getExpiringSecrets()
    {
        if (!$this->hasPermission('zw.secrets.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $days = (int)($params['days'] ?? 30);

        try {
            $expiring = $this->secretsService->getExpiringSecrets($days);
            return $this->successResponse($expiring);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch expiring secrets: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/secrets/bulk-rotate
     * Rotate multiple secrets
     */
    public function bulkRotateSecrets()
    {
        if (!$this->hasPermission('zw.secrets.rotate')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            if (!isset($data['secret_ids']) || !is_array($data['secret_ids'])) {
                return $this->errorResponse('Array of secret IDs required', 400);
            }

            $result = $this->secretsService->bulkRotateSecrets($data['secret_ids']);
            
            return $this->successResponse([
                'message' => 'Bulk rotation initiated',
                'results' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to rotate secrets: ' . $e->getMessage());
        }
    }
}
