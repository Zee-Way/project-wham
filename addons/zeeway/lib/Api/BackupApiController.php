<?php

namespace Zeeway\Api;

use Zeeway\Services\BackupService;
use Zeeway\Models\Backup;
use Zeeway\Models\BackupSchedule;

class BackupApiController extends BaseApiController
{
    private $backupService;

    public function __construct()
    {
        parent::__construct();
        $this->backupService = new BackupService();
    }

    /**
     * GET /api/backups
     * List all backups
     */
    public function getBackups()
    {
        if (!$this->hasPermission('zw.backups.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $instanceId = $params['instance_id'] ?? null;
        $limit = min((int)($params['limit'] ?? 50), 100);

        try {
            $query = Backup::orderBy('created_at', 'desc');
            
            if ($instanceId) {
                $query->where('instance_id', $instanceId);
            }
            
            $backups = $query->limit($limit)->get();
            $result = [];

            foreach ($backups as $backup) {
                $result[] = [
                    'id' => $backup->id,
                    'instance_id' => $backup->instance_id,
                    'type' => $backup->type,
                    'status' => $backup->status,
                    'size' => $backup->size,
                    'location' => $backup->location,
                    'started_at' => $backup->started_at,
                    'completed_at' => $backup->completed_at,
                    'error_message' => $backup->error_message,
                    'created_at' => $backup->created_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch backups: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/backups/{id}
     * Get specific backup
     */
    public function getBackup($params)
    {
        if (!$this->hasPermission('zw.backups.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $backupId = $params['id'] ?? null;
        if (!$backupId) {
            return $this->errorResponse('Backup ID required', 400);
        }

        try {
            $backup = Backup::find($backupId);
            if (!$backup) {
                return $this->errorResponse('Backup not found', 404);
            }

            $result = [
                'id' => $backup->id,
                'instance_id' => $backup->instance_id,
                'type' => $backup->type,
                'status' => $backup->status,
                'size' => $backup->size,
                'location' => $backup->location,
                'metadata' => $backup->metadata,
                'started_at' => $backup->started_at,
                'completed_at' => $backup->completed_at,
                'error_message' => $backup->error_message,
                'created_at' => $backup->created_at,
                'updated_at' => $backup->updated_at
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch backup: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/backups
     * Create new backup
     */
    public function createBackup()
    {
        if (!$this->hasPermission('zw.backups.create')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['instance_id', 'type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $backupId = $this->backupService->createBackup($data);
            
            return $this->successResponse([
                'id' => $backupId,
                'message' => 'Backup initiated successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create backup: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/backups/{id}/restore
     * Restore from backup
     */
    public function restoreBackup($params)
    {
        if (!$this->hasPermission('zw.backups.restore')) {
            return $this->errorResponse('Access denied', 403);
        }

        $backupId = $params['id'] ?? null;
        if (!$backupId) {
            return $this->errorResponse('Backup ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            $result = $this->backupService->restoreBackup($backupId, $data);
            
            return $this->successResponse([
                'message' => 'Restore initiated successfully',
                'restore_id' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to restore backup: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/backups/{id}
     * Delete backup
     */
    public function deleteBackup($params)
    {
        if (!$this->hasPermission('zw.backups.delete')) {
            return $this->errorResponse('Access denied', 403);
        }

        $backupId = $params['id'] ?? null;
        if (!$backupId) {
            return $this->errorResponse('Backup ID required', 400);
        }

        try {
            $result = $this->backupService->deleteBackup($backupId);
            
            return $this->successResponse([
                'message' => 'Backup deleted successfully'
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete backup: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/backups/schedules
     * List backup schedules
     */
    public function getSchedules()
    {
        if (!$this->hasPermission('zw.backups.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $schedules = BackupSchedule::where('active', 1)->get();
            $result = [];

            foreach ($schedules as $schedule) {
                $result[] = [
                    'id' => $schedule->id,
                    'instance_id' => $schedule->instance_id,
                    'name' => $schedule->name,
                    'frequency' => $schedule->frequency,
                    'backup_type' => $schedule->backup_type,
                    'retention_days' => $schedule->retention_days,
                    'next_run' => $schedule->next_run,
                    'active' => $schedule->active,
                    'created_at' => $schedule->created_at,
                    'updated_at' => $schedule->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch backup schedules: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/backups/schedules
     * Create backup schedule
     */
    public function createSchedule()
    {
        if (!$this->hasPermission('zw.backups.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['instance_id', 'name', 'frequency', 'backup_type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $schedule = new BackupSchedule();
            $schedule->instance_id = $data['instance_id'];
            $schedule->name = $data['name'];
            $schedule->frequency = $data['frequency'];
            $schedule->backup_type = $data['backup_type'];
            $schedule->retention_days = $data['retention_days'] ?? 30;
            $schedule->active = $data['active'] ?? 1;
            $schedule->next_run = $this->backupService->calculateNextRun($data['frequency']);
            $schedule->save();

            return $this->successResponse([
                'id' => $schedule->id,
                'message' => 'Backup schedule created successfully'
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create backup schedule: ' . $e->getMessage());
        }
    }

    /**
     * PUT /api/backups/schedules/{id}
     * Update backup schedule
     */
    public function updateSchedule($params)
    {
        if (!$this->hasPermission('zw.backups.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $scheduleId = $params['id'] ?? null;
        if (!$scheduleId) {
            return $this->errorResponse('Schedule ID required', 400);
        }

        try {
            $schedule = BackupSchedule::find($scheduleId);
            if (!$schedule) {
                return $this->errorResponse('Backup schedule not found', 404);
            }

            $data = $this->getRequestData();
            
            if (isset($data['name'])) $schedule->name = $data['name'];
            if (isset($data['frequency'])) {
                $schedule->frequency = $data['frequency'];
                $schedule->next_run = $this->backupService->calculateNextRun($data['frequency']);
            }
            if (isset($data['backup_type'])) $schedule->backup_type = $data['backup_type'];
            if (isset($data['retention_days'])) $schedule->retention_days = $data['retention_days'];
            if (isset($data['active'])) $schedule->active = $data['active'];
            
            $schedule->save();

            return $this->successResponse(['message' => 'Backup schedule updated successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update backup schedule: ' . $e->getMessage());
        }
    }

    /**
     * DELETE /api/backups/schedules/{id}
     * Delete backup schedule
     */
    public function deleteSchedule($params)
    {
        if (!$this->hasPermission('zw.backups.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $scheduleId = $params['id'] ?? null;
        if (!$scheduleId) {
            return $this->errorResponse('Schedule ID required', 400);
        }

        try {
            $schedule = BackupSchedule::find($scheduleId);
            if (!$schedule) {
                return $this->errorResponse('Backup schedule not found', 404);
            }

            $schedule->delete();

            return $this->successResponse(['message' => 'Backup schedule deleted successfully']);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete backup schedule: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/backups/storage
     * Get backup storage statistics
     */
    public function getStorageStats()
    {
        if (!$this->hasPermission('zw.backups.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $stats = $this->backupService->getStorageStats();
            return $this->successResponse($stats);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch storage statistics: ' . $e->getMessage());
        }
    }
}
