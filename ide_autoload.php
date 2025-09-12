<?php
/**
 * IDE Autoloader for ZeeWay WHMCS Addon
 * 
 * This file provides autoloading support for IDE static analysis.
 * It should NOT be included in production runtime.
 * 
 * Usage: Configure your IDE to include this file for better IntelliSense
 * 
 * @package ZeeWay
 * @version 1.0.0
 */

// Only load in development/IDE context
if (php_sapi_name() === 'cli' || !defined('WHMCS')) {
    
    // Define base paths
    $projectRoot = __DIR__;
    $zeewayRoot = $projectRoot . '/addons/zeeway';
    $libPath = $zeewayRoot . '/lib';
    $stubsPath = $projectRoot . '/stubs';
    
    // Load all stub files for IDE support
    $stubFiles = [
        $stubsPath . '/constants.php',
        $stubsPath . '/whmcs.php', 
        $stubsPath . '/whmcs_database.php',
        $stubsPath . '/zeeway_services.php',
        $stubsPath . '/zeeway_helpers.php',
        $stubsPath . '/collection.php'
    ];
    
    foreach ($stubFiles as $stubFile) {
        if (file_exists($stubFile)) {
            require_once $stubFile;
        }
    }
    
    // PSR-4 autoloader for ZeeWay namespace
    spl_autoload_register(function ($className) use ($libPath) {
        // Only handle ZeeWay namespace
        if (strpos($className, 'ZeeWay\\') !== 0) {
            return;
        }
        
        // Convert namespace to file path
        $relativePath = str_replace('ZeeWay\\', '', $className);
        $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, $relativePath);
        $filePath = $libPath . DIRECTORY_SEPARATOR . $relativePath . '.php';
        
        // Load the file if it exists
        if (file_exists($filePath)) {
            require_once $filePath;
        }
    });
    
    // Generate and cache class map for faster IDE resolution
    $classMapFile = $zeewayRoot . '/classmap.php';
    
    if (!file_exists($classMapFile)) {
        $classMap = [];
        
        // Scan lib directory for PHP files
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($libPath),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'php') {
                $relativePath = str_replace($libPath . DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relativePath = str_replace(DIRECTORY_SEPARATOR, '\\', $relativePath);
                $className = 'ZeeWay\\' . str_replace('.php', '', $relativePath);
                
                $classMap[$className] = $file->getPathname();
            }
        }
        
        // Write class map
        $classMapContent = "<?php\n// Auto-generated class map for IDE\nreturn " . var_export($classMap, true) . ";\n";
        file_put_contents($classMapFile, $classMapContent);
    }
}