<?php

namespace Zeeway\Api;

use Zeeway\Services\WordPressService;
use Zeeway\Services\WordPressMetricsService;
use Zeeway\Services\WordPressEventsService;
use Zeeway\Models\WordPressInstance;
use Zeeway\Models\WordPressMetric;

class WordPressApiController extends BaseApiController
{
    private $wpService;
    private $metricsService;
    private $eventsService;

    public function __construct()
    {
        parent::__construct();
        $this->wpService = new WordPressService();
        $this->metricsService = new WordPressMetricsService();
        $this->eventsService = new WordPressEventsService();
    }

    /**
     * GET /api/wordpress/instances
     * List all WordPress instances
     */
    public function getInstances()
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $instances = WordPressInstance::where('active', 1)->get();
            $result = [];

            foreach ($instances as $instance) {
                $result[] = [
                    'id' => $instance->id,
                    'domain' => $instance->domain,
                    'status' => $instance->status,
                    'wp_version' => $instance->wp_version,
                    'php_version' => $instance->php_version,
                    'last_sync' => $instance->last_sync,
                    'health_score' => $instance->health_score,
                    'created_at' => $instance->created_at,
                    'updated_at' => $instance->updated_at
                ];
            }

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch WordPress instances: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/instances/{id}
     * Get specific WordPress instance
     */
    public function getInstance($params)
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $instance = WordPressInstance::find($instanceId);
            if (!$instance) {
                return $this->errorResponse('WordPress instance not found', 404);
            }

            $result = [
                'id' => $instance->id,
                'domain' => $instance->domain,
                'status' => $instance->status,
                'wp_version' => $instance->wp_version,
                'php_version' => $instance->php_version,
                'last_sync' => $instance->last_sync,
                'health_score' => $instance->health_score,
                'settings' => $instance->settings,
                'plugins' => $instance->plugins,
                'themes' => $instance->themes,
                'created_at' => $instance->created_at,
                'updated_at' => $instance->updated_at
            ];

            return $this->successResponse($result);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch WordPress instance: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/wordpress/instances/{id}/sync
     * Sync WordPress instance data
     */
    public function syncInstance($params)
    {
        if (!$this->hasPermission('zw.wordpress.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $result = $this->wpService->syncInstance($instanceId);
            return $this->successResponse([
                'message' => 'WordPress instance synced successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to sync WordPress instance: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/metrics
     * Get WordPress metrics
     */
    public function getMetrics()
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $instanceId = $params['instance_id'] ?? null;
        $period = $params['period'] ?? '24h';
        $metric = $params['metric'] ?? null;

        try {
            $metrics = $this->metricsService->getMetrics($instanceId, $period, $metric);
            return $this->successResponse($metrics);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch metrics: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/wordpress/metrics
     * Record WordPress metric
     */
    public function recordMetric()
    {
        if (!$this->hasPermission('zw.wordpress.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['instance_id', 'metric_type', 'value'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $result = $this->metricsService->recordMetric($data);
            return $this->successResponse([
                'message' => 'Metric recorded successfully',
                'metric_id' => $result
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to record metric: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/events
     * Get WordPress events
     */
    public function getEvents()
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $params = $this->getRequestParams();
        $instanceId = $params['instance_id'] ?? null;
        $eventType = $params['event_type'] ?? null;
        $limit = min((int)($params['limit'] ?? 50), 100);

        try {
            $events = $this->eventsService->getEvents($instanceId, $eventType, $limit);
            return $this->successResponse($events);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch events: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/wordpress/events
     * Record WordPress event
     */
    public function recordEvent()
    {
        if (!$this->hasPermission('zw.wordpress.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $data = $this->getRequestData();
            
            $required = ['instance_id', 'event_type'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->errorResponse("Field '$field' is required", 400);
                }
            }

            $result = $this->eventsService->recordEvent($data);
            return $this->successResponse([
                'message' => 'Event recorded successfully',
                'event_id' => $result
            ], 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to record event: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/health/{id}
     * Get WordPress instance health
     */
    public function getInstanceHealth($params)
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $health = $this->wpService->getInstanceHealth($instanceId);
            return $this->successResponse($health);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch instance health: ' . $e->getMessage());
        }
    }

    /**
     * POST /api/wordpress/health/{id}/check
     * Run health check on WordPress instance
     */
    public function runHealthCheck($params)
    {
        if (!$this->hasPermission('zw.wordpress.manage')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $result = $this->wpService->runHealthCheck($instanceId);
            return $this->successResponse([
                'message' => 'Health check completed',
                'health' => $result
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to run health check: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/plugins/{id}
     * Get WordPress instance plugins
     */
    public function getInstancePlugins($params)
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $plugins = $this->wpService->getInstancePlugins($instanceId);
            return $this->successResponse($plugins);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch plugins: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/themes/{id}
     * Get WordPress instance themes
     */
    public function getInstanceThemes($params)
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        $instanceId = $params['id'] ?? null;
        if (!$instanceId) {
            return $this->errorResponse('Instance ID required', 400);
        }

        try {
            $themes = $this->wpService->getInstanceThemes($instanceId);
            return $this->successResponse($themes);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch themes: ' . $e->getMessage());
        }
    }

    /**
     * GET /api/wordpress/dashboard
     * Get WordPress dashboard data
     */
    public function getDashboardData()
    {
        if (!$this->hasPermission('zw.wordpress.view')) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            $dashboard = $this->wpService->getDashboardData();
            return $this->successResponse($dashboard);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to fetch dashboard data: ' . $e->getMessage());
        }
    }
}
