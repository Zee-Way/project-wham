<?php
/**
 * ZeeWay Service Stubs for IDE Support
 */

namespace ZeeWay\Services;

/**
 * Cron Service Stub
 */
class CronService {
    public static function checkHealthMetrics() {}
    public static function auditPricingRules() {}
    public static function cleanupOldLogs() {}
    public static function executePriceSync() {}
    public static function cleanupOldData() {}
    public static function checkSecretRotation() {}
    public static function probeWordPressConnections() {}
}

/**
 * Secret Service Stub  
 */
class SecretService {
    public static function rotateExpiredSecrets() {}
}

/**
 * Permission Service Stub
 */
class PermissionService {
    public static function hasPermission($permission) { return true; }
}

/**
 * License Service Stub
 */
class LicenseService {
    public static function getInstance() { return new self(); }
    public function validateLicense() { return ['status' => 'valid']; }
    public function getClientServices($clientId) { return []; }
}

/**
 * Health Service Stub
 */
class HealthService {
    public static function getInstance() { return new self(); }
    public function getSystemHealth() { return ['status' => 'healthy']; }
}

/**
 * Snippet Service Stub
 */
class SnippetService {
    // Stub methods
}

/**
 * Margin Guardrails Stub
 */
class MarginGuardrails {
    public function processRules() {}
}

/**
 * Health Monitor Stub
 */
class HealthMonitor {
    public function processChecks() {}
}

/**
 * Diagnostic Service Stub
 */
class DiagnosticService {
    // Stub methods
}

/**
 * Backup Service Stub
 */
class BackupService {
    public function checkBackups() {}
}

/**
 * Hook Manager Stub
 */
class HookManager {
    public static function getInstance() { return new self(); }
}