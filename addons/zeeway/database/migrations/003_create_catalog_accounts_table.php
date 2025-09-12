<?php
/**
 * Migration: Extend mod_zw_lb_accounts for service-specific defaults
 * 
 * This migration adds service type mapping to existing LogicBoxes accounts
 * and creates service defaults table rather than duplicating account storage.
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use WHMCS\Database\Capsule;

/**
 * Extend existing mod_zw_lb_accounts table and create service defaults
 */
function zeeway_migration_003_up() {
    $pdo = Capsule::connection()->getPdo();
    
    // Add service_types column to existing accounts table
    try {
        $sql = "
            ALTER TABLE `mod_zw_lb_accounts` 
            ADD COLUMN `service_types` json NULL COMMENT 'Supported service types: wp, dedicated, vps, domain'
            AFTER `status`
        ";
        $pdo->exec($sql);
    } catch (Exception $e) {
        // Column might already exist - only fail if it's not a duplicate column error
        if (strpos($e->getMessage(), "Duplicate column name") === false) {
            throw $e;
        }
    }
    
    // Create service type defaults mapping table
    $sql = "
        CREATE TABLE IF NOT EXISTS `mod_zw_service_defaults` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `service_type` varchar(50) NOT NULL COMMENT 'wp, dedicated, vps, domain',
            `account_id` int(10) unsigned NOT NULL COMMENT 'References mod_zw_lb_accounts.id',
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_service_default` (`service_type`),
            KEY `idx_account` (`account_id`),
            FOREIGN KEY (`account_id`) REFERENCES `mod_zw_lb_accounts`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Default LogicBoxes account per service type'
    ";
    $pdo->exec($sql);
    
    // Migrate existing default account to WordPress service type
    $existingDefaultStmt = $pdo->query("
        SELECT id FROM mod_zw_lb_accounts WHERE is_default = 1 LIMIT 1
    ");
    $existingDefault = $existingDefaultStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingDefault) {
        // Check if WordPress default already exists
        $wpDefaultStmt = $pdo->prepare("
            SELECT id FROM mod_zw_service_defaults WHERE service_type = 'wp'
        ");
        $wpDefaultStmt->execute();
        
        if ($wpDefaultStmt->rowCount() === 0) {
            // Create WordPress service default mapping
            $insertStmt = $pdo->prepare("
                INSERT INTO mod_zw_service_defaults (service_type, account_id) 
                VALUES ('wp', ?)
            ");
            $insertStmt->execute([$existingDefault['id']]);
        }
        
        // Update the account to support WordPress if service_types is NULL
        $updateStmt = $pdo->prepare("
            UPDATE mod_zw_lb_accounts 
            SET service_types = JSON_ARRAY('wp') 
            WHERE id = ? AND service_types IS NULL
        ");
        $updateStmt->execute([$existingDefault['id']]);
    }
    
    // Log the migration
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 003: Extended mod_zw_lb_accounts for service-specific defaults");
    }
    
    return true;
}

/**
 * Check if this migration has already been applied
 */
function zeeway_migration_003_is_applied() {
    try {
        $pdo = Capsule::connection()->getPdo();
        // Check for both tables since this migration handles both
        $result1 = $pdo->query("SHOW TABLES LIKE 'mod_zw_service_defaults'");
        $result2 = $pdo->query("SHOW TABLES LIKE 'mod_zw_catalog_accounts'");
        return $result1->rowCount() > 0 || $result2->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Rollback both service defaults extensions and catalog accounts table
 */
function zeeway_migration_003_down() {
    $pdo = Capsule::connection()->getPdo();
    
    // Drop service defaults table
    $sql = "DROP TABLE IF EXISTS `mod_zw_service_defaults`";
    $pdo->exec($sql);
    
    // Drop catalog accounts table
    $sql = "DROP TABLE IF EXISTS `mod_zw_catalog_accounts`";
    $pdo->exec($sql);
    
    // Remove service_types column from accounts table (optional, could leave for safety)
    try {
        $sql = "ALTER TABLE `mod_zw_lb_accounts` DROP COLUMN `service_types`";
        $pdo->exec($sql);
    } catch (Exception $e) {
        // Column might not exist or have dependencies - log but don't fail
        if (function_exists('logActivity')) {
            logActivity("Zeeway Migration 003 Rollback: Could not remove service_types column - " . $e->getMessage());
        }
    }
    
    // Log the rollback
    if (function_exists('logActivity')) {
        logActivity("Zeeway Migration 003: Rolled back all extensions and tables");
    }
    
    return true;
}

/**
 * Get migration metadata
 */
function zeeway_migration_003_info() {
    return [
        'version' => '003',
        'name' => 'Service defaults and catalog accounts', 
        'description' => 'Adds service type support to existing LogicBoxes accounts and creates service defaults mapping and catalog accounts table',
        'author' => 'Zee-Way Development Team',
        'date' => '2025-09-11'
    ];
}
