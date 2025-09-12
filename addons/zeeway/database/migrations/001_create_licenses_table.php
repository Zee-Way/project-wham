<?php
/**
 * Migration: Create mod_zw_licenses table
 * 
 * This migration creates the licenses table for storing per-service
 * licensing information with IP binding and grace period tracking.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

/**
 * Create the mod_zw_licenses table
 */
function zeeway_migration_001_up() {
    $pdo = Capsule::connection()->getPdo();
    
    $sql = "
        CREATE TABLE IF NOT EXISTS `mod_zw_licenses` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `service_type` varchar(50) NOT NULL COMMENT 'wp, dedicated, vps, domain, shared',
            `license_code` varchar(50) NOT NULL COMMENT 'Expected license code from Zee-Way (e.g., ZW-WHAM, ZW-WORDPRESS)',
            `bound_ip` varchar(45) NOT NULL COMMENT 'WHMCS egress IP address',
            `status` enum('valid','grace','expired','invalid') NOT NULL DEFAULT 'invalid',
            `last_validated_at` timestamp NULL DEFAULT NULL,
            `next_check_at` timestamp NULL DEFAULT NULL,
            `grace_expires_at` timestamp NULL DEFAULT NULL COMMENT '72 hours from last valid check',
            `validation_failures` int(10) unsigned NOT NULL DEFAULT 0,
            `last_validation_response` text NULL COMMENT 'Last validation response for debugging',
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_service_type` (`service_type`),
            KEY `idx_status` (`status`),
            KEY `idx_next_check` (`next_check_at`),
            KEY `idx_bound_ip` (`bound_ip`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='IP-based license validation tracking per service type'
    ";
    
    $pdo->exec($sql);
    
    // Log the migration
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 001: Created mod_zw_licenses table");
    }
    
    return true;
}

/**
 * Rollback the mod_zw_licenses table creation
 */
function zeeway_migration_001_down() {
    $pdo = Capsule::connection()->getPdo();
    
    $sql = "DROP TABLE IF EXISTS `mod_zw_licenses`";
    $pdo->exec($sql);
    
    // Log the rollback
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 001: Dropped mod_zw_licenses table (rollback)");
    }
    
    return true;
}

/**
 * Check if this migration has already been applied
 */
function zeeway_migration_001_is_applied() {
    try {
        $pdo = Capsule::connection()->getPdo();
        $result = $pdo->query("SHOW TABLES LIKE 'mod_zw_licenses'");
        return $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get migration metadata
 */
function zeeway_migration_001_info() {
    return [
        'version' => '001',
        'name' => 'Create mod_zw_licenses table',
        'description' => 'Creates table for per-service licensing with IP binding and grace periods',
        'author' => 'Zee-Way Development Team',
        'date' => '2025-09-11'
    ];
}
