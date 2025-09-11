<?php
// Simple migration runner for ZeeWay
require_once 'lib/Database/Migration.php';

try {
    $migration = new \ZeeWay\Database\Migration();
    
    echo "Creating SSO tokens table...\n";
    $migration->createSsoTokensTable();
    echo "SSO tokens table created successfully.\n";
    
    echo "Creating cron jobs table...\n";
    $migration->createCronJobsTable();
    echo "Cron jobs table created successfully.\n";
    
    echo "Creating cron logs table...\n";
    $migration->createCronLogsTable();
    echo "Cron logs table created successfully.\n";
    
    echo "Creating ACL roles table...\n";
    $migration->createAclRolesTable();
    echo "ACL roles table created successfully.\n";
    
    echo "Creating ACL permissions table...\n";
    $migration->createAclPermissionsTable();
    echo "ACL permissions table created successfully.\n";
    
    echo "All migrations completed successfully!\n";
    
    // Initialize ACL system with default permissions
    echo "Initializing ACL system...\n";
    require_once 'lib/Services/AclService.php';
    require_once 'lib/Models/AclRole.php';
    require_once 'lib/Models/AbstractModel.php';
    
    $aclService = new \ZeeWay\Services\AclService();
    if ($aclService->initialize()) {
        echo "ACL system initialized with default permissions.\n";
    } else {
        echo "Warning: ACL initialization had some issues.\n";
    }
    
} catch (Exception $e) {
    echo "Migration error: " . $e->getMessage() . "\n";
}
