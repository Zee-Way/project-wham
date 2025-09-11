<?php

namespace ZeeWay\Services;

use ZeeWay\Models\WpEvents;

/**
 * WordPress events tracking service (Phase 3 skeleton)
 *
 * Responsibilities:
 * - Record notable events from WordPress instances (plugin updates, failures, backups)
 * - Provide event query APIs for dashboards and alerting
 */
class WordPressEventsService
{
    public function __construct()
    {
    }

    /**
     * Record an event for a given connection
     * @param int $connectionId
     * @param string $type
     * @param array $payload
     * @return bool
     */
    public function recordEvent(int $connectionId, string $type, array $payload = []): bool
    {
        try {
            if (class_exists(WpEvents::class) && method_exists(WpEvents::class, 'record')) {
                WpEvents::record($connectionId, $type, $payload);
                return true;
            }
        } catch (\Exception $e) {
            error_log('WordPressEventsService::recordEvent failed: ' . $e->getMessage());
        }

        return false;
    }

    /**
     * Query recent events for a connection
     */
    public function queryRecent(int $connectionId, int $limit = 50): array
    {
        // Placeholder: real impl should query WpEvents model
        return [];
    }
}
