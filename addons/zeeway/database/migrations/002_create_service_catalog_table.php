<?php
/**
 * Migration: Create mod_zw_service_catalog table
 * 
 * This migration creates the service catalog table for caching
 * LogicBoxes service plans and attributes with enable/disable flags.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

/**
 * Create the mod_zw_service_catalog table
 */
function zeeway_migration_002_up() {
    $pdo = Capsule::connection()->getPdo();
    
    $sql = "
        CREATE TABLE IF NOT EXISTS `mod_zw_service_catalog` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `service_type` varchar(50) NOT NULL COMMENT 'wp, dedicated, vps, domain',
            `plan_code` varchar(100) NOT NULL COMMENT 'LogicBoxes plan identifier',
            `plan_name` varchar(255) NOT NULL,
            `plan_description` text NULL,
            `attributes` longtext NOT NULL COMMENT 'JSON encoded plan attributes (disk, ram, etc)',
            `pricing` text NOT NULL COMMENT 'JSON encoded pricing tiers',
            `is_enabled` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Whether admin has enabled this plan',
            `lb_account_id` int(10) unsigned NOT NULL COMMENT 'Associated LogicBoxes account',
            `last_synced_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_service_plan` (`service_type`, `plan_code`, `lb_account_id`),
            KEY `idx_service_type` (`service_type`),
            KEY `idx_enabled` (`is_enabled`),
            KEY `idx_account` (`lb_account_id`),
            KEY `idx_last_synced` (`last_synced_at`),
            FOREIGN KEY (`lb_account_id`) REFERENCES `mod_zw_lb_accounts`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Cached LogicBoxes service catalog with admin enable/disable flags'
    ";
    
    $pdo->exec($sql);
    
    // Log the migration
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 002: Created mod_zw_service_catalog table");
    }
    
    return true;
}

/**
 * Rollback the mod_zw_service_catalog table creation
 */
function zeeway_migration_002_down() {
    $pdo = Capsule::connection()->getPdo();
    
    $sql = "DROP TABLE IF EXISTS `mod_zw_service_catalog`";
    $pdo->exec($sql);
    
    // Log the rollback
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 002: Dropped mod_zw_service_catalog table (rollback)");
    }
    
    return true;
}

/**
 * Check if this migration has already been applied
 */
function zeeway_migration_002_is_applied() {
    try {
        $pdo = Capsule::connection()->getPdo();
        $result = $pdo->query("SHOW TABLES LIKE 'mod_zw_service_catalog'");
        return $result->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get migration metadata
 */
function zeeway_migration_002_info() {
    return [
        'version' => '002',
        'name' => 'Create mod_zw_service_catalog table',
        'description' => 'Creates table for cached LogicBoxes service catalog with admin controls',
        'author' => 'Zee-Way Development Team',
        'date' => '2025-09-11'
    ];
}
