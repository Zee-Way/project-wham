<?php
// Test script to verify PathHelper class loading
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Testing PathHelper class loading...\n";

// Set up the same autoloader as zeeway.php
spl_autoload_register(function ($class) {
    if (strpos($class, 'ZeeWay\\') === 0) {
        $file = __DIR__ . '/lib/' . str_replace('\\', '/', substr($class, 7)) . '.php';
        echo "Attempting to load: $class from $file\n";
        if (file_exists($file)) {
            require_once $file;
            echo "Successfully loaded: $file\n";
            return true;
        } else {
            echo "File not found: $file\n";
        }
    }
    return false;
});

try {
    // Try to use PathHelper
    $config = \ZeeWay\Helpers\PathHelper::getJavaScriptConfig();
    echo "Success! PathHelper::getJavaScriptConfig() returned: " . json_encode($config) . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
