<?php

namespace Zeeway\Controllers\Admin;

use Zeeway\Models\License;
use Zeeway\Services\LicenseStatusService;
use Zeeway\Services\LicenseDiagnosticsService;
use Zeeway\Services\NotificationService;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * License Management Controller
 * 
 * Provides comprehensive license management interface for administrators
 * including bulk operations, diagnostics, and advanced management tools.
 */
class LicenseManagementController
{
    private LicenseStatusService $statusService;
    private LicenseDiagnosticsService $diagnosticsService;
    private NotificationService $notificationService;

    // Available bulk actions
    private array $bulkActions = [
        'validate_all' => 'Validate All Selected',
        'reset_failures' => 'Reset Failure Counters',
        'force_grace' => 'Force Grace Period',
        'suspend' => 'Suspend Licenses',
        'reactivate' => 'Reactivate Licenses',
        'delete' => 'Delete Selected'
    ];

    // License filters
    private array $availableFilters = [
        'status' => ['valid', 'invalid', 'grace', 'suspended'],
        'service_type' => [], // Will be populated dynamically
        'validation_status' => ['recent', 'overdue', 'never'],
        'has_failures' => ['yes', 'no'],
        'in_grace' => ['yes', 'no']
    ];

    public function __construct()
    {
        $this->statusService = new LicenseStatusService();
        $this->diagnosticsService = new LicenseDiagnosticsService();
        $this->notificationService = new NotificationService();
        $this->populateServiceTypes();
    }

    /**
     * Show license management dashboard
     */
    public function showManagementDashboard(): array
    {
        try {
            $filters = $this->getRequestFilters();
            $licenses = $this->getLicensesWithFilters($filters);
            
            return [
                'page' => 'license_management',
                'title' => 'License Management',
                'licenses' => $licenses,
                'filters' => $this->availableFilters,
                'active_filters' => $filters,
                'bulk_actions' => $this->bulkActions,
                'statistics' => $this->getManagementStatistics(),
                'quick_actions' => $this->getQuickActions()
            ];

        } catch (Exception $e) {
            return [
                'page' => 'license_management',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Show individual license details
     */
    public function showLicenseDetails(int $licenseId): array
    {
        try {
            $license = License::find($licenseId);
            if (!$license) {
                throw new Exception("License not found: {$licenseId}");
            }

            $diagnostics = $this->diagnosticsService->runDiagnostics($license);
            $history = $this->getLicenseHistory($licenseId);
            $relatedLicenses = $this->getRelatedLicenses($license);

            return [
                'page' => 'license_details',
                'title' => "License Details - {$license->license_code}",
                'license' => $license,
                'diagnostics' => $diagnostics,
                'history' => $history,
                'related_licenses' => $relatedLicenses,
                'actions' => $this->getAvailableActions($license),
                'validation_log' => $this->getValidationLog($licenseId)
            ];

        } catch (Exception $e) {
            return [
                'page' => 'license_details',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Perform bulk action on selected licenses
     */
    public function performBulkAction(string $action, array $licenseIds): array
    {
        try {
            if (!isset($this->bulkActions[$action])) {
                throw new Exception("Invalid bulk action: {$action}");
            }

            if (empty($licenseIds)) {
                throw new Exception("No licenses selected for bulk action");
            }

            $results = [];
            $successCount = 0;
            $errorCount = 0;

            foreach ($licenseIds as $licenseId) {
                try {
                    $license = License::find($licenseId);
                    if (!$license) {
                        $results[] = ['id' => $licenseId, 'success' => false, 'error' => 'License not found'];
                        $errorCount++;
                        continue;
                    }

                    $result = $this->performSingleAction($action, $license);
                    $results[] = ['id' => $licenseId, 'success' => $result['success'], 'message' => $result['message']];
                    
                    if ($result['success']) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }

                } catch (Exception $e) {
                    $results[] = ['id' => $licenseId, 'success' => false, 'error' => $e->getMessage()];
                    $errorCount++;
                }
            }

            // Log bulk action
            $this->logBulkAction($action, $licenseIds, $successCount, $errorCount);

            // Show notification
            if ($successCount > 0) {
                $this->notificationService->addSuccess(
                    "Bulk action completed: {$successCount} licenses processed successfully"
                );
            }
            if ($errorCount > 0) {
                $this->notificationService->addWarning(
                    "Bulk action completed with {$errorCount} errors"
                );
            }

            return [
                'success' => true,
                'action' => $action,
                'processed' => count($licenseIds),
                'successful' => $successCount,
                'errors' => $errorCount,
                'results' => $results
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'action' => $action
            ];
        }
    }

    /**
     * Handle individual license action
     */
    public function performLicenseAction(int $licenseId, string $action): array
    {
        try {
            $license = License::find($licenseId);
            if (!$license) {
                throw new Exception("License not found: {$licenseId}");
            }

            $result = $this->performSingleAction($action, $license);
            
            if ($result['success']) {
                $this->notificationService->addSuccess($result['message']);
            } else {
                $this->notificationService->addError($result['message']);
            }

            return $result;

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Handle AJAX requests
     */
    public function handleAjaxRequest(): void
    {
        $action = $_GET['action'] ?? '';
        
        header('Content-Type: application/json');

        try {
            switch ($action) {
                case 'get_license_details':
                    $licenseId = intval($_GET['license_id'] ?? 0);
                    echo json_encode($this->getAjaxLicenseDetails($licenseId));
                    break;

                case 'validate_license':
                    $licenseId = intval($_POST['license_id'] ?? 0);
                    echo json_encode($this->validateSingleLicense($licenseId));
                    break;

                case 'run_diagnostics':
                    $licenseId = intval($_POST['license_id'] ?? 0);
                    echo json_encode($this->runLicenseDiagnostics($licenseId));
                    break;

                case 'update_license':
                    $licenseId = intval($_POST['license_id'] ?? 0);
                    $data = $_POST['data'] ?? [];
                    echo json_encode($this->updateLicense($licenseId, $data));
                    break;

                case 'get_filtered_licenses':
                    $filters = $_GET['filters'] ?? [];
                    echo json_encode($this->getFilteredLicenses($filters));
                    break;

                case 'export_licenses':
                    $filters = $_GET['filters'] ?? [];
                    $format = $_GET['format'] ?? 'csv';
                    $this->exportLicenses($filters, $format);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['error' => 'Invalid action']);
            }

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * Get licenses with applied filters
     */
    private function getLicensesWithFilters(array $filters): array
    {
        try {
            $query = DatabaseCapsule::table('mod_zw_licenses');

            // Apply filters
            if (!empty($filters['status'])) {
                $query->whereIn('status', $filters['status']);
            }

            if (!empty($filters['service_type'])) {
                $query->whereIn('service_type', $filters['service_type']);
            }

            if (!empty($filters['has_failures'])) {
                if ($filters['has_failures'][0] === 'yes') {
                    $query->where('validation_failures', '>', 0);
                } else {
                    $query->where('validation_failures', '=', 0);
                }
            }

            if (!empty($filters['in_grace'])) {
                if ($filters['in_grace'][0] === 'yes') {
                    $query->where('status', License::STATUS_GRACE);
                } else {
                    $query->where('status', '!=', License::STATUS_GRACE);
                }
            }

            if (!empty($filters['validation_status'])) {
                $status = $filters['validation_status'][0];
                switch ($status) {
                    case 'recent':
                        $query->where('last_validated_at', '>=', date('Y-m-d H:i:s', strtotime('-24 hours')));
                        break;
                    case 'overdue':
                        $query->where('last_validated_at', '<', date('Y-m-d H:i:s', strtotime('-24 hours')));
                        break;
                    case 'never':
                        $query->whereNull('last_validated_at');
                        break;
                }
            }

            // Get results with pagination
            $page = intval($_GET['page'] ?? 1);
            $perPage = 50;
            $offset = ($page - 1) * $perPage;

            $total = $query->count();
            $licenses = $query->offset($offset)->limit($perPage)->get();

            $results = [];
            foreach ($licenses as $license) {
                $results[] = [
                    'id' => $license->id,
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'status' => $license->status,
                    'status_label' => $this->getStatusLabel($license->status),
                    'last_validated' => $license->last_validated_at,
                    'validation_failures' => $license->validation_failures,
                    'server_ip' => $license->server_ip,
                    'created_at' => $license->created_at,
                    'needs_attention' => $this->needsAttention($license),
                    'actions' => $this->getRowActions($license)
                ];
            }

            return [
                'licenses' => $results,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'pages' => ceil($total / $perPage)
            ];

        } catch (Exception $e) {
            return [
                'licenses' => [],
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Perform single action on license
     */
    private function performSingleAction(string $action, License $license): array
    {
        switch ($action) {
            case 'validate_all':
                return $this->validateLicense($license);
                
            case 'reset_failures':
                return $this->resetFailures($license);
                
            case 'force_grace':
                return $this->forceGracePeriod($license);
                
            case 'suspend':
                return $this->suspendLicense($license);
                
            case 'reactivate':
                return $this->reactivateLicense($license);
                
            case 'delete':
                return $this->deleteLicense($license);
                
            default:
                return [
                    'success' => false,
                    'message' => "Unknown action: {$action}"
                ];
        }
    }

    /**
     * Individual action methods
     */
    private function validateLicense(License $license): array
    {
        try {
            $result = $license->validateWithZeeWay();
            return [
                'success' => true,
                'message' => "License {$license->license_code} validated successfully"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Validation failed: " . $e->getMessage()
            ];
        }
    }

    private function resetFailures(License $license): array
    {
        try {
            $license->validation_failures = 0;
            $license->save();
            
            return [
                'success' => true,
                'message' => "Failure counter reset for {$license->license_code}"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Failed to reset failures: " . $e->getMessage()
            ];
        }
    }

    private function forceGracePeriod(License $license): array
    {
        try {
            $license->status = License::STATUS_GRACE;
            $license->grace_period_start = date('Y-m-d H:i:s');
            $license->save();
            
            return [
                'success' => true,
                'message' => "Grace period started for {$license->license_code}"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Failed to force grace period: " . $e->getMessage()
            ];
        }
    }

    private function suspendLicense(License $license): array
    {
        try {
            $license->status = License::STATUS_SUSPENDED;
            $license->save();
            
            return [
                'success' => true,
                'message' => "License {$license->license_code} suspended"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Failed to suspend license: " . $e->getMessage()
            ];
        }
    }

    private function reactivateLicense(License $license): array
    {
        try {
            $license->status = License::STATUS_VALID;
            $license->validation_failures = 0;
            $license->grace_period_start = null;
            $license->save();
            
            return [
                'success' => true,
                'message' => "License {$license->license_code} reactivated"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Failed to reactivate license: " . $e->getMessage()
            ];
        }
    }

    private function deleteLicense(License $license): array
    {
        try {
            $licenseCode = $license->license_code;
            $license->delete();
            
            return [
                'success' => true,
                'message' => "License {$licenseCode} deleted"
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => "Failed to delete license: " . $e->getMessage()
            ];
        }
    }

    /**
     * Helper methods
     */
    private function getRequestFilters(): array
    {
        $filters = [];
        
        foreach ($this->availableFilters as $filterName => $options) {
            if (isset($_GET[$filterName]) && !empty($_GET[$filterName])) {
                $values = is_array($_GET[$filterName]) ? $_GET[$filterName] : [$_GET[$filterName]];
                $filters[$filterName] = array_intersect($values, $options);
            }
        }
        
        return $filters;
    }

    private function populateServiceTypes(): void
    {
        try {
            $serviceTypes = DatabaseCapsule::table('mod_zw_licenses')
                ->distinct()
                ->pluck('service_type');
            
            $this->availableFilters['service_type'] = $serviceTypes->toArray();
        } catch (Exception $e) {
            $this->availableFilters['service_type'] = [];
        }
    }

    private function getManagementStatistics(): array
    {
        return $this->statusService->getStatusOverview();
    }

    private function getQuickActions(): array
    {
        return [
            'validate_all_licenses' => 'Validate All Licenses',
            'cleanup_old_logs' => 'Cleanup Old Validation Logs',
            'export_report' => 'Export License Report',
            'system_health_check' => 'Run System Health Check'
        ];
    }

    private function getStatusLabel(string $status): string
    {
        $labels = [
            License::STATUS_VALID => 'Valid',
            License::STATUS_INVALID => 'Invalid',
            License::STATUS_GRACE => 'Grace Period',
            License::STATUS_SUSPENDED => 'Suspended'
        ];
        
        return $labels[$status] ?? 'Unknown';
    }

    private function needsAttention($license): bool
    {
        return $license->status === License::STATUS_GRACE || 
               $license->validation_failures > 3 ||
               (isset($license->last_validated_at) && strtotime($license->last_validated_at) < strtotime('-48 hours'));
    }

    private function getRowActions($license): array
    {
        return [
            'view' => 'View Details',
            'validate' => 'Validate Now',
            'edit' => 'Edit',
            'diagnostics' => 'Run Diagnostics'
        ];
    }

    private function getLicenseHistory(int $licenseId): array
    {
        // Would implement license history tracking
        return [];
    }

    private function getRelatedLicenses(License $license): array
    {
        try {
            return DatabaseCapsule::table('mod_zw_licenses')
                ->where('server_ip', $license->server_ip)
                ->where('id', '!=', $license->id)
                ->limit(5)
                ->get()
                ->toArray();
        } catch (Exception $e) {
            return [];
        }
    }

    private function getAvailableActions(License $license): array
    {
        $actions = ['validate', 'edit', 'diagnostics'];
        
        if ($license->status === License::STATUS_SUSPENDED) {
            $actions[] = 'reactivate';
        } else {
            $actions[] = 'suspend';
        }
        
        $actions[] = 'delete';
        
        return $actions;
    }

    private function getValidationLog(int $licenseId): array
    {
        // Would implement validation log retrieval
        return [];
    }

    private function logBulkAction(string $action, array $licenseIds, int $successCount, int $errorCount): void
    {
        // Would implement bulk action logging
    }

    /**
     * AJAX helper methods
     */
    private function getAjaxLicenseDetails(int $licenseId): array
    {
        try {
            $license = License::find($licenseId);
            if (!$license) {
                return ['error' => 'License not found'];
            }

            return [
                'success' => true,
                'license' => $license->toArray()
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function validateSingleLicense(int $licenseId): array
    {
        return $this->performLicenseAction($licenseId, 'validate_all');
    }

    private function runLicenseDiagnostics(int $licenseId): array
    {
        try {
            $license = License::find($licenseId);
            if (!$license) {
                return ['error' => 'License not found'];
            }

            $diagnostics = $this->diagnosticsService->runDiagnostics($license);
            return [
                'success' => true,
                'diagnostics' => $diagnostics
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function updateLicense(int $licenseId, array $data): array
    {
        try {
            $license = License::find($licenseId);
            if (!$license) {
                return ['error' => 'License not found'];
            }

            // Update allowed fields
            $allowedFields = ['server_ip', 'notes', 'status'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $license->$field = $data[$field];
                }
            }

            $license->save();
            
            return [
                'success' => true,
                'message' => 'License updated successfully'
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function getFilteredLicenses(array $filters): array
    {
        return $this->getLicensesWithFilters($filters);
    }

    private function exportLicenses(array $filters, string $format): void
    {
        // Would implement license export functionality
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="licenses.csv"');
        echo "License export functionality would be implemented here";
        exit;
    }
}
