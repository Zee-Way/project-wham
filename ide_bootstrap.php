<?php
/**
 * IDE Bootstrap for ZeeWay
 * Include this file at the top of your IDE configuration or in a bootstrap file
 * to ensure all symbols are available during static analysis.
 */

// Load all stubs
require_once __DIR__ . '/stubs/constants.php';
require_once __DIR__ . '/stubs/whmcs.php';
require_once __DIR__ . '/stubs/whmcs_database.php';
require_once __DIR__ . '/stubs/zeeway_services.php';  
require_once __DIR__ . '/stubs/zeeway_helpers.php';

// Generate class map if needed
require_once __DIR__ . '/ide_autoload.php';