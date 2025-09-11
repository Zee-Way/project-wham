<?php

namespace ZeeWay\Controllers\Api;

use ZeeWay\Controllers\AbstractController;
use ZeeWay\Services\HealthService;
use ZeeWay\Models\SlaThreshold;
use ZeeWay\Models\SlaViolation;
use ZeeWay\Models\SlaMetric;

class SlaController extends AbstractController
{
    private $healthService;
    
    public function __construct()
    {
        parent::__construct();
        $this->healthService = new HealthService();
    }
    
    /**
     * GET /api/sla/overview
     * Get comprehensive SLA overview for dashboard
     */
    public function overview()
    {
        try {
            $this->requirePermission('zw.health.view');
            
            $accountId = $this->getParam('account_id');
            $overview = $this->healthService->getSlaOverview($accountId);
            
            return $this->success('SLA overview retrieved', $overview);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * GET /api/sla/thresholds
     * Get SLA thresholds
     */
    public function getThresholds()
    {
        try {
            $this->requirePermission('zw.health.view');
            
            $accountId = $this->getParam('account_id');
            $checkType = $this->getParam('check_type');
            
            $query = SlaThreshold::where('enabled', true);
            
            if ($accountId) {
                $query->where('account_id', $accountId);
            }
            
            if ($checkType) {
                $query->where('check_type', $checkType);
            }
            
            $thresholds = $query->get();
            
            return $this->success('SLA thresholds retrieved', $thresholds);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * POST /api/sla/thresholds
     * Create or update SLA threshold
     */
    public function saveThreshold()
    {
        try {
            $this->requirePermission('zw.health.manage');
            
            $data = $this->validateInput([
                'check_type' => 'required|string',
                'name' => 'required|string',
                'ok_threshold' => 'required|numeric',
                'warning_threshold' => 'required|numeric',
                'critical_threshold' => 'required|numeric',
                'uptime_threshold' => 'numeric|nullable',
                'account_id' => 'integer|nullable'
            ]);
            
            $id = $this->getParam('id');
            
            if ($id) {
                // Update existing threshold
                $threshold = SlaThreshold::findOrFail($id);
                $threshold->update($data);
            } else {
                // Create new threshold
                $threshold = SlaThreshold::create($data);
            }
            
            return $this->success('SLA threshold saved', $threshold);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * GET /api/sla/violations
     * Get SLA violations
     */
    public function getViolations()
    {
        try {
            $this->requirePermission('zw.health.view');
            
            $accountId = $this->getParam('account_id');
            $status = $this->getParam('status', 'active');
            $limit = $this->getParam('limit', 50);
            $page = $this->getParam('page', 1);
            
            $query = SlaViolation::where('status', $status);
            
            if ($accountId) {
                $query->where('account_id', $accountId);
            }
            
            $violations = $query->orderBy('started_at', 'desc')
                               ->skip(($page - 1) * $limit)
                               ->take($limit)
                               ->get();
            
            $total = $query->count();
            
            return $this->success('SLA violations retrieved', [
                'violations' => $violations,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * POST /api/sla/violations/{id}/acknowledge
     * Acknowledge SLA violation
     */
    public function acknowledgeViolation()
    {
        try {
            $this->requirePermission('zw.health.manage');
            
            $id = $this->getParam('id');
            $violation = SlaViolation::findOrFail($id);
            
            $userId = $this->getCurrentUserId();
            $violation->acknowledge($userId);
            
            return $this->success('Violation acknowledged', $violation);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * POST /api/sla/violations/{id}/resolve
     * Resolve SLA violation
     */
    public function resolveViolation()
    {
        try {
            $this->requirePermission('zw.health.manage');
            
            $id = $this->getParam('id');
            $violation = SlaViolation::findOrFail($id);
            
            $violation->resolve();
            
            return $this->success('Violation resolved', $violation);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * GET /api/sla/metrics
     * Get SLA metrics for charts and reporting
     */
    public function getMetrics()
    {
        try {
            $this->requirePermission('zw.health.view');
            
            $accountId = $this->getParam('account_id');
            $checkType = $this->getParam('check_type');
            $metricName = $this->getParam('metric_name');
            $periodType = $this->getParam('period_type', 'hourly');
            $hours = $this->getParam('hours', 24);
            
            $since = date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
            
            $query = SlaMetric::where('period_start', '>=', $since)
                              ->where('period_type', $periodType)
                              ->orderBy('period_start', 'asc');
            
            if ($accountId) {
                $query->where('account_id', $accountId);
            }
            
            if ($checkType) {
                $query->where('check_type', $checkType);
            }
            
            if ($metricName) {
                $query->where('metric_name', $metricName);
            }
            
            $metrics = $query->get();
            
            // Format for chart display
            $chartData = [];
            foreach ($metrics as $metric) {
                $key = $metric->check_type . '_' . $metric->metric_name;
                if (!isset($chartData[$key])) {
                    $chartData[$key] = [
                        'check_type' => $metric->check_type,
                        'metric_name' => $metric->metric_name,
                        'data' => []
                    ];
                }
                
                $chartData[$key]['data'][] = [
                    'time' => $metric->period_start,
                    'value' => $metric->metric_value,
                    'samples' => $metric->sample_count
                ];
            }
            
            return $this->success('SLA metrics retrieved', array_values($chartData));
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * GET /api/sla/statistics
     * Get SLA statistics for reporting
     */
    public function getStatistics()
    {
        try {
            $this->requirePermission('zw.health.view');
            
            $accountId = $this->getParam('account_id');
            $days = $this->getParam('days', 30);
            
            $stats = SlaViolation::getStatistics($accountId, $days);
            
            // Add additional metrics
            $checkTypes = ['lb_api', 'panel_sso', 'wordpress'];
            $uptimeStats = [];
            $latencyStats = [];
            
            foreach ($checkTypes as $checkType) {
                $since = date('Y-m-d H:i:s', strtotime("-{$days} days"));
                $now = date('Y-m-d H:i:s');
                
                $uptime = SlaMetric::calculateUptime($checkType, $accountId, $since, $now);
                $avgLatency = SlaMetric::calculateAverageLatency($checkType, $accountId, $since, $now);
                
                $uptimeStats[$checkType] = $uptime;
                $latencyStats[$checkType] = round($avgLatency, 2);
            }
            
            return $this->success('SLA statistics retrieved', [
                'violations' => $stats,
                'uptime' => $uptimeStats,
                'latency' => $latencyStats,
                'period_days' => $days
            ]);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
    
    /**
     * POST /api/sla/generate-metrics
     * Manually trigger metrics generation for a period
     */
    public function generateMetrics()
    {
        try {
            $this->requirePermission('zw.health.manage');
            
            $checkType = $this->getParam('check_type', 'required');
            $accountId = $this->getParam('account_id');
            $periodStart = $this->getParam('period_start', 'required');
            $periodEnd = $this->getParam('period_end', 'required');
            $periodType = $this->getParam('period_type', 'hourly');
            
            $metrics = $this->healthService->generateSlaMetrics(
                $checkType, 
                $accountId, 
                $periodStart, 
                $periodEnd, 
                $periodType
            );
            
            return $this->success('SLA metrics generated', $metrics);
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/sla/threshold/{id}
     * Delete an SLA threshold
     */
    public function delete()
    {
        try {
            $this->requirePermission('zw.health.manage');
            
            $id = $this->getParam('id', 'required');
            
            $threshold = SlaThreshold::find($id);
            if (!$threshold) {
                return $this->error('SLA threshold not found', 404);
            }
            
            // Check if user can manage this threshold (account access)
            if ($threshold->account_id && !$this->hasAccountAccess($threshold->account_id)) {
                return $this->error('Access denied to this account', 403);
            }
            
            // Archive related violations (don't delete historical data)
            SlaViolation::where('sla_threshold_id', $id)
                ->update(['sla_threshold_id' => null, 'archived' => true]);
            
            $threshold->delete();
            
            return $this->success('SLA threshold deleted successfully');
            
        } catch (Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
}
