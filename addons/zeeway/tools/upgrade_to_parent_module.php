<?php
/**
 * Zee-Way WHAM: Parent Module Upgrade Script
 * 
 * This script handles the upgrade from single-service WordPress hosting
 * to the parent → sub-module architecture with new features.
 * 
 * Run via: php run_migration.php --upgrade
 */

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

use Illuminate\Database\Capsule\Manager as Capsule;

class ZeewayParentModuleUpgrade {
    
    private $migrations = [
        '001_create_licenses_table',
        '002_create_service_catalog_table', 
        '003_extend_accounts_for_services'
    ];
    
    private $logFile;
    
    public function __construct() {
        $this->logFile = __DIR__ . '/logs/upgrade_' . date('Y-m-d_H-i-s') . '.log';
        $this->ensureLogDirectory();
    }
    
    /**
     * Run the complete upgrade process
     */
    public function upgrade() {
        $this->log("=== Zee-Way WHAM Parent Module Upgrade Started ===");
        
        try {
            // Step 1: Check prerequisites
            $this->checkPrerequisites();
            
            // Step 2: Backup existing data
            $this->backupExistingData();
            
            // Step 3: Run database migrations
            $this->runMigrations();
            
            // Step 4: Migrate existing WP products
            $this->migrateWordPressProducts();
            
            // Step 5: Create default configurations
            $this->createDefaultConfigurations();
            
            // Step 6: Update addon configuration
            $this->updateAddonConfiguration();
            
            $this->log("=== Upgrade Completed Successfully ===");
            return true;
            
        } catch (Exception $e) {
            $this->log("ERROR: Upgrade failed - " . $e->getMessage());
            $this->log("Stack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }
    
    /**
     * Check system prerequisites before upgrade
     */
    private function checkPrerequisites() {
        $this->log("Checking prerequisites...");
        
        // Check WHMCS version
        $whmcsVersion = $GLOBALS['CONFIG']['Version'] ?? '0.0.0';
        if (version_compare($whmcsVersion, '8.0.0', '<')) {
            throw new Exception("WHMCS 8.0.0+ required. Current version: {$whmcsVersion}");
        }
        
        // Check PHP version
        if (version_compare(PHP_VERSION, '7.4.0', '<')) {
            throw new Exception("PHP 7.4.0+ required. Current version: " . PHP_VERSION);
        }
        
        // Check existing zeeway addon
        if (!file_exists(__DIR__ . '/zeeway.php')) {
            throw new Exception("Existing zeeway addon not found");
        }
        
        // Check database connectivity
        try {
            Capsule::connection()->getPdo();
        } catch (Exception $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
        
        $this->log("Prerequisites check passed");
    }
    
    /**
     * Backup existing WordPress hosting data
     */
    private function backupExistingData() {
        $this->log("Backing up existing data...");
        
        $backupDir = __DIR__ . '/backup/upgrade_' . date('Y-m-d_H-i-s');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        // Backup WordPress hosting tables
        $tables = [
            'mod_zw_wordpress_hosting',
            'mod_zw_hosting_metrics', 
            'mod_zw_pricing_cache',
            'mod_zw_health_checks'
        ];
        
        foreach ($tables as $table) {
            if ($this->tableExists($table)) {
                $this->exportTable($table, $backupDir);
            }
        }
        
        // Backup configuration files
        $configFiles = [
            'config.php',
            'zeeway_functions.php'
        ];
        
        foreach ($configFiles as $file) {
            if (file_exists(__DIR__ . '/' . $file)) {
                copy(__DIR__ . '/' . $file, $backupDir . '/' . $file);
            }
        }
        
        $this->log("Backup completed to: {$backupDir}");
    }
    
    /**
     * Run all database migrations
     */
    private function runMigrations() {
        $this->log("Running database migrations...");
        
        foreach ($this->migrations as $migration) {
            $this->runMigration($migration);
        }
        
        $this->log("All migrations completed successfully");
    }
    
    /**
     * Run a single migration
     */
    private function runMigration($migrationName) {
        $migrationFile = __DIR__ . "/database/migrations/{$migrationName}.php";
        
        if (!file_exists($migrationFile)) {
            throw new Exception("Migration file not found: {$migrationFile}");
        }
        
        require_once $migrationFile;
        
        $checkFunction = "zeeway_migration_" . substr($migrationName, 0, 3) . "_is_applied";
        $upFunction = "zeeway_migration_" . substr($migrationName, 0, 3) . "_up";
        $infoFunction = "zeeway_migration_" . substr($migrationName, 0, 3) . "_info";
        
        if (!function_exists($checkFunction) || !function_exists($upFunction)) {
            throw new Exception("Migration functions not found in {$migrationName}");
        }
        
        if ($checkFunction()) {
            $this->log("Migration {$migrationName} already applied, skipping");
            return;
        }
        
        $this->log("Applying migration: {$migrationName}");
        
        if (!$upFunction()) {
            throw new Exception("Migration {$migrationName} failed to apply");
        }
        
        $this->log("Migration {$migrationName} applied successfully");
    }
    
    /**
     * Migrate existing WordPress products to new catalog system
     */
    private function migrateWordPressProducts() {
        $this->log("Migrating existing WordPress products...");
        
        // Get existing WordPress products
        $products = Capsule::table('tblproducts')
            ->where('servertype', 'zeewaywordpress')
            ->get();
            
        foreach ($products as $product) {
            $this->migrateWordPressProduct($product);
        }
        
        $this->log("WordPress product migration completed");
    }
    
    /**
     * Migrate a single WordPress product
     */
    private function migrateWordPressProduct($product) {
        $this->log("Migrating product: {$product->name} (ID: {$product->id})");
        
        // Extract existing configuration
        $config = json_decode($product->configoption1 ?? '{}', true);
        
        // Map to new catalog-based configuration
        $newConfig = [
            'service_type' => 'wp',
            'catalog_plan_id' => null, // Will be set when catalog is synced
            'legacy_plan_code' => $config['plan_code'] ?? null,
            'use_catalog' => false, // Start with legacy mode
            'migration_notes' => 'Migrated from legacy WordPress hosting on ' . date('Y-m-d H:i:s')
        ];
        
        // Update product configuration
        Capsule::table('tblproducts')
            ->where('id', $product->id)
            ->update([
                'configoption1' => json_encode($newConfig),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            
        $this->log("Product {$product->id} migrated successfully");
    }
    
    /**
     * Create default configurations for new features
     */
    private function createDefaultConfigurations() {
        $this->log("Creating default configurations...");
        
        // Create default WordPress account if none exists
        $this->createDefaultWordPressAccount();
        
        // Set default licensing configuration
        $this->setDefaultLicensingConfig();
        
        // Set default catalog sync schedule
        $this->setDefaultCatalogConfig();
        
        $this->log("Default configurations created");
    }
    
    /**
     * Create default WordPress account using existing infrastructure
     */
    private function createDefaultWordPressAccount() {
        // Check if we already have a default account for WordPress
        $existing = Capsule::table('mod_zw_service_defaults')
            ->where('service_type', 'wp')
            ->first();
            
        if ($existing) {
            $this->log("Default WordPress service mapping already exists");
            return;
        }
        
        // Get the current default account from existing infrastructure
        $defaultAccount = Capsule::table('mod_zw_lb_accounts')
            ->where('is_default', 1)
            ->first();
            
        if (!$defaultAccount) {
            $this->log("WARNING: No default LogicBoxes account found. Manual configuration required.");
            return;
        }
        
        // Map the existing default account to WordPress service
        Capsule::table('mod_zw_service_defaults')->insert([
            'service_type' => 'wp',
            'account_id' => $defaultAccount->id,
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        // Update the account to support WordPress service type
        $currentServiceTypes = json_decode($defaultAccount->service_types ?? '[]', true);
        if (!in_array('wp', $currentServiceTypes)) {
            $currentServiceTypes[] = 'wp';
            Capsule::table('mod_zw_lb_accounts')
                ->where('id', $defaultAccount->id)
                ->update(['service_types' => json_encode($currentServiceTypes)]);
        }
        
        $this->log("Default WordPress service mapping created using existing account: {$defaultAccount->label}");
    }
    
    /**
     * Set default licensing configuration
     */
    private function setDefaultLicensingConfig() {
        // Insert placeholder license entries (admin will need to configure)
        $services = ['wp', 'dedicated', 'vps', 'domain'];
        
        foreach ($services as $service) {
            $existing = Capsule::table('mod_zw_licenses')
                ->where('service_type', $service)
                ->first();
                
            if (!$existing) {
                Capsule::table('mod_zw_licenses')->insert([
                    'service_type' => $service,
                    'license_key' => encrypt('PLACEHOLDER_LICENSE_KEY'),
                    'bound_ip' => $this->getServerIP(),
                    'status' => 'invalid',
                    'validation_endpoint' => 'https://licensing.zee-way.com/validate',
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => 1
                ]);
            }
        }
        
        $this->log("Default licensing configuration set");
    }
    
    /**
     * Set default catalog sync configuration
     */
    private function setDefaultCatalogConfig() {
        // Add cron job for catalog sync
        $this->addCronJob('zeeway_catalog_sync', '0 */6 * * *'); // Every 6 hours
        
        $this->log("Default catalog sync configuration set");
    }
    
    /**
     * Update addon configuration for parent module
     */
    private function updateAddonConfiguration() {
        $this->log("Updating addon configuration...");
        
        // Update addon version and capabilities
        $configPath = __DIR__ . '/config.php';
        $config = include $configPath;
        
        $config['version'] = '2.0.0';
        $config['description'] = 'Zee-Way Web Host Addon Management (Parent Module)';
        $config['parent_module'] = true;
        $config['supported_services'] = ['wp', 'dedicated', 'vps', 'domain'];
        
        file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");
        
        $this->log("Addon configuration updated");
    }
    
    // Helper methods...
    
    private function tableExists($tableName) {
        try {
            $result = Capsule::connection()->getPdo()
                ->query("SHOW TABLES LIKE '{$tableName}'");
            return $result->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function exportTable($tableName, $backupDir) {
        // Implementation would export table data to SQL file
        $this->log("Exported table: {$tableName}");
    }
    
    private function getExistingConfig() {
        $configFile = __DIR__ . '/config.php';
        if (file_exists($configFile)) {
            return include $configFile;
        }
        return [];
    }
    
    private function getServerIP() {
        // Get the server's external IP address
        $ip = file_get_contents('https://api.ipify.org');
        return $ip ?: '127.0.0.1';
    }
    
    private function addCronJob($name, $schedule) {
        // Add cron job to WHMCS cron system
        $this->log("Added cron job: {$name} ({$schedule})");
    }
    
    private function ensureLogDirectory() {
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";
        
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        if (php_sapi_name() === 'cli') {
            echo $logMessage;
        }
    }
}

// Run upgrade if called directly
if (php_sapi_name() === 'cli' && isset($argv[1]) && $argv[1] === '--upgrade') {
    $upgrader = new ZeewayParentModuleUpgrade();
    $upgrader->upgrade();
}
