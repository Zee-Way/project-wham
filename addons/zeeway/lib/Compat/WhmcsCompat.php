<?php

namespace ZeeWay\Compat;

use WHMCS\Database\Capsule;
use ZeeWay\Services\DatabaseService;

class WhmcsCompat
{
    protected static $instance = null;
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Core WHMCS function names that should be available
     */
    private $coreFunctions = [
        'add_hook',
        'localAPI',
        'sendMessage'
    ];

    /**
     * Send a client email message
     */
    public function sendMessage($template, $userid, $extra = [], $emailVars = [])
    {
        if (defined('WHMCS') && function_exists('sendMessage')) {
            $func = '\sendMessage';
            return $func($template, $userid, $extra, $emailVars);
        }
    }

    /**
     * Execute a WHMCS API command
     */
    public function localAPI($command, $postData = [], $adminUser = null)
    {
        if (defined('WHMCS') && function_exists('localAPI')) {
            $func = '\localAPI';
            return $func($command, $postData, $adminUser);
        }
    }

    /**
     * Log an activity to WHMCS activity log
     */
    public function logActivity($message)
    {
        // Try using WHMCS's native function first if available
        if (defined('WHMCS') && function_exists('logActivity')) {
            $func = '\logActivity';
            return $func($message);
        }
        
        // Fallback to direct database insert
        try {
            $db = DatabaseService::getInstance();
            return $db->table('tblactivitylog')->insert([
                'date' => date('Y-m-d H:i:s'),
                'description' => $message,
                'user' => isset($_SESSION['adminid']) ? $_SESSION['adminid'] : '',
                'ipaddr' => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''
            ]);
        } catch (\Exception $e) {
            // Log to PHP error log as last resort
            error_log('ZeeWay Error: ' . $message);
        }
    }

    /**
     * Initialize WHMCS compatibility layer
     */
    public function initialize()
    {
        try {
            // Set up WHMCS environment
            $this->setupWhmcsEnvironment();
            
            // Load WHMCS files
            $this->loadWhmcsFiles();
            
            // Ensure functions are available
            $this->ensureCoreFunctions();
            
            // Set up database
            $this->initializeDatabase();
            
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to initialize WHMCS compatibility: ' . $e->getMessage());
        }
    }
    
    /**
     * Set up WHMCS environment variables
     */
    private function setupWhmcsEnvironment()
    {
        if (!defined('ROOTDIR')) {
            $whmcsPath = dirname(dirname(dirname(dirname(__DIR__))));
            define('ROOTDIR', $whmcsPath);
            define('WHMCS_MAIN_DIR', $whmcsPath);
            define('WHMCS', true);
        }
    }
    
    /**
     * Load required WHMCS files
     */
    private function loadWhmcsFiles()
    {
        // First, we need the WHMCS autoloader
        $autoloader = ROOTDIR . '/vendor/autoload.php';
        if (file_exists($autoloader)) {
            require_once $autoloader;
        }
        
        // Then load init.php which sets up the environment (conditional)
        $initFile = ROOTDIR . '/init.php';
        if (!function_exists('getclientsdetails') && file_exists($initFile)) {
            require_once $initFile;
        }
        
        // Now load core files in the correct order with conditional loading
        $conditionalFiles = [
            'configuration.php' => null, // Always load config if exists
            'includes/functions.php' => 'logActivity',
            'includes/adminfunctions.php' => 'getadminpermsarray', 
            'includes/dbfunctions.php' => 'db_connect'
        ];
        
        foreach ($conditionalFiles as $file => $checkFunction) {
            $path = ROOTDIR . '/' . $file;
            if (file_exists($path)) {
                // If no check function specified, always include
                if ($checkFunction === null) {
                    require_once $path;
                } else {
                    // Only include if the function doesn't exist
                    if (!function_exists($checkFunction)) {
                        require_once $path;
                    }
                }
            }
        }
    }
    
    /**
     * Ensure core WHMCS functions are available
     */
    private function ensureCoreFunctions()
    {
        foreach ($this->coreFunctions as $function) {
            $globalFunction = "\\{$function}";
            if (!function_exists($function) && function_exists($globalFunction)) {
                $this->createFunctionProxy($function, $globalFunction);
            }
        }
    }
    
    /**
     * Create a proxy function in the current namespace
     */
    private function createFunctionProxy($localName, $globalName)
    {
        if (!function_exists($localName)) {
            $code = "namespace " . __NAMESPACE__ . " { function $localName() { return call_user_func_array('$globalName', func_get_args()); } }";
            eval($code);
        }
    }
    
    /**
     * Initialize database connection
     */
    private function initializeDatabase()
    {
        try {
            // Use WHMCS's built-in database interface
            if (!defined('WHMCS_MAIN_DIR')) {
                define('WHMCS_MAIN_DIR', ROOTDIR);
            }
            
            // Load database configuration
            require_once WHMCS_MAIN_DIR . '/configuration.php';
            
            // Initialize database connection via WHMCS
            require_once WHMCS_MAIN_DIR . '/vendor/whmcs/whmcs-foundation/lib/Database/Capsule.php';
            
            // Ensure database connection is available
            if (!class_exists('WHMCS\\Database\\Capsule')) {
                throw new \RuntimeException('WHMCS Database not initialized');
            }
            
            // Create Capsule class alias for compatibility
            if (!class_exists('Capsule')) {
                class_alias('WHMCS\\Database\\Capsule', 'Capsule');
            }
            
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to initialize database: ' . $e->getMessage());
        }
    }
}
