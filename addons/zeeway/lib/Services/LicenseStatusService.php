<?php

namespace Zeeway\Services;

use Zeeway\Models\License;
use WHMCS\Database\Capsule as DatabaseCapsule;
use Exception;

/**
 * License Status Service
 * 
 * Provides real-time licensing status information for admin dashboard
 * and reporting systems. Aggregates license data and calculates
 * status indicators for comprehensive monitoring.
 */
class LicenseStatusService
{
    private License $licenseModel;
    
    // Status constants
    const STATUS_HEALTHY = 'healthy';
    const STATUS_WARNING = 'warning';
    const STATUS_CRITICAL = 'critical';
    const STATUS_UNKNOWN = 'unknown';
    
    // Time constants
    const GRACE_WARNING_HOURS = 24; // Warn when less than 24 hours left in grace
    const VALIDATION_STALE_HOURS = 48; // Consider validation stale after 48 hours

    public function __construct()
    {
        $this->licenseModel = new License();
    }

    /**
     * Get comprehensive license status overview
     */
    public function getStatusOverview(): array
    {
        try {
            $licenses = $this->getAllLicenses();
            $overview = [
                'total_services' => count($licenses),
                'healthy' => 0,
                'warning' => 0,
                'critical' => 0,
                'unknown' => 0,
                'in_grace' => 0,
                'expired' => 0,
                'overall_status' => self::STATUS_HEALTHY,
                'last_updated' => date('Y-m-d H:i:s'),
                'services' => []
            ];

            foreach ($licenses as $license) {
                $status = $this->getLicenseStatus($license);
                $overview['services'][] = [
                    'service_type' => $license->service_type,
                    'license_code' => $license->license_code,
                    'status' => $status['status'],
                    'status_label' => $status['label'],
                    'last_validated' => $license->last_validated_at,
                    'grace_until' => $status['grace_until'],
                    'days_in_grace' => $status['days_in_grace'],
                    'validation_count' => $status['validation_count'],
                    'needs_attention' => $status['needs_attention']
                ];

                // Count by status
                $overview[$status['status']]++;
                
                if ($license->status === License::STATUS_GRACE) {
                    $overview['in_grace']++;
                }
                if ($license->status === License::STATUS_EXPIRED) {
                    $overview['expired']++;
                }
            }

            // Determine overall status
            $overview['overall_status'] = $this->calculateOverallStatus($overview);

            return $overview;

        } catch (Exception $e) {
            return $this->getEmptyOverview($e->getMessage());
        }
    }

    /**
     * Get detailed status for a specific license
     */
    public function getLicenseStatus($license): array
    {
        if (!$license) {
            return [
                'status' => self::STATUS_UNKNOWN,
                'label' => 'Unknown',
                'message' => 'License not found',
                'needs_attention' => true,
                'grace_until' => null,
                'days_in_grace' => 0,
                'validation_count' => 0
            ];
        }

        $status = [
            'license_id' => $license->id,
            'service_type' => $license->service_type,
            'license_code' => $license->license_code,
            'server_ip' => $license->server_ip,
            'current_status' => $license->status,
            'last_validated' => $license->last_validated_at,
            'validation_failures' => $license->validation_failures,
            'grace_until' => null,
            'days_in_grace' => 0,
            'hours_in_grace' => 0,
            'validation_count' => $this->getValidationCount($license->id),
            'needs_attention' => false
        ];

        // Calculate status and warnings
        switch ($license->status) {
            case License::STATUS_VALID:
                $status['status'] = self::STATUS_HEALTHY;
                $status['label'] = 'Valid';
                $status['message'] = 'License is valid and active';
                break;

            case License::STATUS_GRACE:
                $graceInfo = $this->calculateGraceInfo($license);
                $status['grace_until'] = $graceInfo['grace_until'];
                $status['days_in_grace'] = $graceInfo['days_remaining'];
                $status['hours_in_grace'] = $graceInfo['hours_remaining'];
                
                if ($graceInfo['hours_remaining'] <= self::GRACE_WARNING_HOURS) {
                    $status['status'] = self::STATUS_CRITICAL;
                    $status['label'] = 'Critical - Grace Expiring';
                    $status['message'] = 'Grace period expires in ' . $graceInfo['hours_remaining'] . ' hours';
                    $status['needs_attention'] = true;
                } else {
                    $status['status'] = self::STATUS_WARNING;
                    $status['label'] = 'Grace Period';
                    $status['message'] = 'In grace period for ' . $graceInfo['days_remaining'] . ' days';
                    $status['needs_attention'] = true;
                }
                break;

            case License::STATUS_EXPIRED:
                $status['status'] = self::STATUS_CRITICAL;
                $status['label'] = 'Expired';
                $status['message'] = 'License has expired';
                $status['needs_attention'] = true;
                break;

            case License::STATUS_INVALID:
                $status['status'] = self::STATUS_CRITICAL;
                $status['label'] = 'Invalid';
                $status['message'] = 'License validation failed';
                $status['needs_attention'] = true;
                break;

            default:
                $status['status'] = self::STATUS_UNKNOWN;
                $status['label'] = 'Unknown';
                $status['message'] = 'License status unknown';
                $status['needs_attention'] = true;
        }

        // Check for stale validations
        if ($this->isValidationStale($license)) {
            $status['validation_stale'] = true;
            $status['stale_hours'] = $this->getHoursSinceValidation($license);
            if ($status['status'] === self::STATUS_HEALTHY) {
                $status['status'] = self::STATUS_WARNING;
                $status['label'] = 'Needs Validation';
                $status['message'] = 'License validation is overdue';
                $status['needs_attention'] = true;
            }
        }

        return $status;
    }

    /**
     * Get licenses that need immediate attention
     */
    public function getCriticalIssues(): array
    {
        $licenses = $this->getAllLicenses();
        $critical = [];

        foreach ($licenses as $license) {
            $status = $this->getLicenseStatus($license);
            
            if ($status['needs_attention']) {
                $critical[] = [
                    'service_type' => $license->service_type,
                    'issue_type' => $status['status'],
                    'message' => $status['message'],
                    'priority' => $this->getIssuePriority($status['status']),
                    'action_required' => $this->getRequiredAction($status),
                    'hours_remaining' => $status['hours_in_grace'] ?? null
                ];
            }
        }

        // Sort by priority (critical first, then by hours remaining)
        usort($critical, function($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $b['priority'] - $a['priority']; // Higher priority first
            }
            
            // If same priority, sort by hours remaining (fewer hours first)
            if ($a['hours_remaining'] !== null && $b['hours_remaining'] !== null) {
                return $a['hours_remaining'] - $b['hours_remaining'];
            }
            
            return 0;
        });

        return $critical;
    }

    /**
     * Get licensing statistics for dashboard widgets
     */
    public function getDashboardStats(): array
    {
        $overview = $this->getStatusOverview();
        
        return [
            'total_services' => $overview['total_services'],
            'healthy_percentage' => $overview['total_services'] > 0 
                ? round(($overview['healthy'] / $overview['total_services']) * 100, 1)
                : 0,
            'services_in_grace' => $overview['in_grace'],
            'critical_issues' => $overview['critical'],
            'last_validation' => $this->getLastValidationTime(),
            'next_validation' => $this->getNextValidationTime(),
            'total_validations_today' => $this->getValidationsToday(),
            'average_response_time' => $this->getAverageResponseTime()
        ];
    }

    /**
     * Get recent validation history
     */
    public function getRecentValidations(int $limit = 10): array
    {
        try {
            $validations = DatabaseCapsule::table('mod_zw_licenses')
                ->select([
                    'service_type',
                    'license_code', 
                    'status',
                    'last_validated_at',
                    'last_validation_response',
                    'validation_failures'
                ])
                ->whereNotNull('last_validated_at')
                ->orderBy('last_validated_at', 'desc')
                ->limit($limit)
                ->get();

            $history = [];
            foreach ($validations as $validation) {
                $response = json_decode($validation->last_validation_response, true);
                
                $history[] = [
                    'service_type' => $validation->service_type,
                    'license_code' => $validation->license_code,
                    'status' => $validation->status,
                    'validated_at' => $validation->last_validated_at,
                    'response_time' => $response['response_time'] ?? null,
                    'success' => $validation->status === License::STATUS_VALID,
                    'failures' => $validation->validation_failures
                ];
            }

            return $history;

        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        return [
            'average_response_time' => $this->getAverageResponseTime(),
            'success_rate' => $this->getValidationSuccessRate(),
            'total_validations' => $this->getTotalValidations(),
            'validations_today' => $this->getValidationsToday(),
            'last_validation' => $this->getLastValidationTime(),
            'fastest_validation' => $this->getFastestValidation(),
            'slowest_validation' => $this->getSlowestValidation()
        ];
    }

    /**
     * Trigger validation for all licenses
     */
    public function validateAllLicenses(): array
    {
        $results = [];
        $licenses = $this->getAllLicenses();

        foreach ($licenses as $license) {
            try {
                // This would trigger the validation - implementation depends on LicensingService
                $result = $license->validateLicense();
                $results[] = [
                    'service_type' => $license->service_type,
                    'success' => $result,
                    'message' => $result ? 'Validation successful' : 'Validation failed'
                ];
            } catch (Exception $e) {
                $results[] = [
                    'service_type' => $license->service_type,
                    'success' => false,
                    'message' => 'Error: ' . $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Get all licenses from database
     */
    private function getAllLicenses(): array
    {
        try {
            return DatabaseCapsule::table('mod_zw_licenses')
                ->orderBy('service_type')
                ->get()
                ->map(function($row) {
                    return (object) $row;
                })
                ->toArray();
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Calculate grace period information
     */
    private function calculateGraceInfo($license): array
    {
        $graceStart = new \DateTime($license->grace_period_start);
        $graceEnd = clone $graceStart;
        $graceEnd->add(new \DateInterval('PT' . License::GRACE_PERIOD_HOURS . 'H'));
        $now = new \DateTime();

        $diff = $now->diff($graceEnd);
        $hoursRemaining = ($diff->days * 24) + $diff->h;
        
        if ($diff->invert) {
            $hoursRemaining = 0; // Grace period has expired
        }

        return [
            'grace_until' => $graceEnd->format('Y-m-d H:i:s'),
            'hours_remaining' => $hoursRemaining,
            'days_remaining' => ceil($hoursRemaining / 24)
        ];
    }

    /**
     * Check if validation is stale
     */
    private function isValidationStale($license): bool
    {
        if (!$license->last_validated_at) {
            return true;
        }

        $lastValidation = new \DateTime($license->last_validated_at);
        $now = new \DateTime();
        $diff = $now->diff($lastValidation);
        
        $hoursSince = ($diff->days * 24) + $diff->h;
        return $hoursSince >= self::VALIDATION_STALE_HOURS;
    }

    /**
     * Get hours since last validation
     */
    private function getHoursSinceValidation($license): int
    {
        if (!$license->last_validated_at) {
            return 999; // Very large number for never validated
        }

        $lastValidation = new \DateTime($license->last_validated_at);
        $now = new \DateTime();
        $diff = $now->diff($lastValidation);
        
        return ($diff->days * 24) + $diff->h;
    }

    /**
     * Calculate overall system status
     */
    private function calculateOverallStatus(array $overview): string
    {
        if ($overview['critical'] > 0) {
            return self::STATUS_CRITICAL;
        }
        
        if ($overview['warning'] > 0 || $overview['in_grace'] > 0) {
            return self::STATUS_WARNING;
        }
        
        if ($overview['healthy'] > 0) {
            return self::STATUS_HEALTHY;
        }
        
        return self::STATUS_UNKNOWN;
    }

    /**
     * Get issue priority for sorting
     */
    private function getIssuePriority(string $status): int
    {
        switch ($status) {
            case self::STATUS_CRITICAL: return 3;
            case self::STATUS_WARNING: return 2;
            case self::STATUS_HEALTHY: return 1;
            default: return 0;
        }
    }

    /**
     * Get required action for issue
     */
    private function getRequiredAction(array $status): string
    {
        switch ($status['status']) {
            case self::STATUS_CRITICAL:
                if (strpos($status['message'], 'Grace') !== false) {
                    return 'Contact support immediately - service may be suspended';
                }
                return 'Validate license immediately or contact support';
                
            case self::STATUS_WARNING:
                return 'Validate license or contact support if issues persist';
                
            default:
                return 'Monitor status and validate if needed';
        }
    }

    /**
     * Get validation count for license
     */
    private function getValidationCount(int $licenseId): int
    {
        try {
            // This would query a validation history table if it exists
            // For now, return a placeholder
            return 1;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Get metrics helper methods
     */
    private function getLastValidationTime(): ?string
    {
        try {
            $result = DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->orderBy('last_validated_at', 'desc')
                ->first(['last_validated_at']);
                
            return $result ? $result->last_validated_at : null;
        } catch (Exception $e) {
            return null;
        }
    }

    private function getNextValidationTime(): string
    {
        // Estimate next validation based on cron schedule (every 24 hours for valid, 1 hour for grace/invalid)
        $now = new \DateTime();
        $next = clone $now;
        $next->add(new \DateInterval('PT1H')); // Next hour for safety
        
        return $next->format('Y-m-d H:i:s');
    }

    private function getValidationsToday(): int
    {
        try {
            return DatabaseCapsule::table('mod_zw_licenses')
                ->whereDate('last_validated_at', date('Y-m-d'))
                ->count();
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getAverageResponseTime(): float
    {
        // Placeholder - would calculate from validation history
        return 0.5; // 500ms average
    }

    private function getValidationSuccessRate(): float
    {
        try {
            $total = DatabaseCapsule::table('mod_zw_licenses')->count();
            $valid = DatabaseCapsule::table('mod_zw_licenses')
                ->where('status', License::STATUS_VALID)
                ->count();
                
            return $total > 0 ? round(($valid / $total) * 100, 1) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getTotalValidations(): int
    {
        try {
            return DatabaseCapsule::table('mod_zw_licenses')
                ->whereNotNull('last_validated_at')
                ->count();
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getFastestValidation(): float
    {
        // Placeholder - would query validation history
        return 0.1; // 100ms
    }

    private function getSlowestValidation(): float
    {
        // Placeholder - would query validation history  
        return 2.5; // 2.5 seconds
    }

    /**
     * Get empty overview for error cases
     */
    private function getEmptyOverview(string $error = ''): array
    {
        return [
            'total_services' => 0,
            'healthy' => 0,
            'warning' => 0,
            'critical' => 0,
            'unknown' => 0,
            'in_grace' => 0,
            'expired' => 0,
            'overall_status' => self::STATUS_UNKNOWN,
            'last_updated' => date('Y-m-d H:i:s'),
            'services' => [],
            'error' => $error
        ];
    }
}
