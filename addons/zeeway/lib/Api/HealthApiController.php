<?php

namespace Zeeway\Api;

use Zeeway\Services\HealthService;
use Zeeway\Models\HealthCheck;
use Zeeway\Models\SlaMetric;

class HealthApiController extends BaseApiController
{
    private $healthService;

    public function __construct()
    {
        parent::__construct();
        $this->healthService = new HealthService();
    }

    /**
     * GET /api/health/status
     * Get overall system health status
     */
    public function getSystemStatus()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $status = $this->healthService->getSystemStatus();
            return $this->successResponse($status);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to get system status: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/checks
     * Get all health checks
     */
    public function getHealthChecks()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $checks = HealthCheck::orderBy('created_at', 'desc')
                ->limit(100)
                ->get();

            $result = [];
            foreach ($checks as $check) {
                $result[] = [
                    'id' => $check->id,
                    'service' => $check->service,
                    'status' => $check->status,
                    'response_time' => $check->response_time,
                    'error_message' => $check->error_message,
                    'checked_at' => $check->checked_at,
                    'created_at' => $check->created_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch health checks: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/checks/{service}
     * Get health checks for specific service
     */
    public function getServiceHealthChecks($params)
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $service = $params['service'] ?? null;
        if (!$service) {
            return $this->errorResponse('Service name required', 400);
        }

        try {
            $checks = HealthCheck::where('service', $service)
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();

            $result = [];
            foreach ($checks as $check) {
                $result[] = [
                    'id' => $check->id,
                    'status' => $check->status,
                    'response_time' => $check->response_time,
                    'error_message' => $check->error_message,
                    'checked_at' => $check->checked_at,
                    'created_at' => $check->created_at
                ];
            }

            return $this->successResponse([
                'service' => $service,
                'checks' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch service health checks: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/health/check/{service}
     * Run health check for specific service
     */
    public function runHealthCheck($params)
    {
        if (!$this->hasPermission('zw.health.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $service = $params['service'] ?? null;
        if (!$service) {
            return $this->errorResponse('Service name required', 400);
        }

        try {
            $result = $this->healthService->runHealthCheck($service);
            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to run health check: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/sla
     * Get SLA metrics
     */
    public function getSlaMetrics()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $period = $params['period'] ?? '24h';
        $service = $params['service'] ?? null;

        try {
            $metrics = $this->healthService->getSlaMetrics($period, $service);
            return $this->successResponse($metrics);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch SLA metrics: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/alerts
     * Get active alerts
     */
    public function getAlerts()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $alerts = $this->healthService->getActiveAlerts();
            return $this->successResponse($alerts);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch alerts: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/health/alerts/{id}/acknowledge
     * Acknowledge an alert
     */
    public function acknowledgeAlert($params)
    {
        if (!$this->hasPermission('zw.health.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $alertId = $params['id'] ?? null;
        if (!$alertId) {
            return $this->errorResponse('Alert ID required', 400);
        }

        try {
            $data = $this->getRequestData();
            $result = $this->healthService->acknowledgeAlert($alertId, $data['comment'] ?? '');
            
            return $this->successResponse([
                'message' => 'Alert acknowledged successfully',
                'alert' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to acknowledge alert: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/uptime
     * Get uptime statistics
     */
    public function getUptimeStats()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $period = $params['period'] ?? '30d';

        try {
            $stats = $this->healthService->getUptimeStats($period);
            return $this->successResponse($stats);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch uptime statistics: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/performance
     * Get performance metrics
     */
    public function getPerformanceMetrics()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $service = $params['service'] ?? null;
        $period = $params['period'] ?? '24h';

        try {
            $metrics = $this->healthService->getPerformanceMetrics($service, $period);
            return $this->successResponse($metrics);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch performance metrics: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/health/test
     * Run comprehensive system test
     */
    public function runSystemTest()
    {
        if (!$this->hasPermission('zw.health.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $result = $this->healthService->runComprehensiveTest();
            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to run system test: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/health/dashboard
     * Get health dashboard data
     */
    public function getDashboardData()
    {
        if (!$this->hasPermission('zw.health.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $dashboard = $this->healthService->getDashboardData();
            return $this->successResponse($dashboard);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch dashboard data: ' . $e->getMessage());
        }
    }
}
