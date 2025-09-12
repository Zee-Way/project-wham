<?php

namespace ZeeWay\Helpers;

/**
 * Path Helper for WHMCS Integration
 * Handles dynamic admin directory paths and other WHMCS-specific paths
 */
class PathHelper
{
    /**
     * Get the actual admin directory name
     * Handles custom admin directory configuration
     * 
     * @return string The admin directory name (e.g., 'admin' or custom path)
     */
    public static function getAdminDir()
    {
        static $adminDir = null;
        
        if ($adminDir === null) {
            // Check for custom admin path in configuration.php
            $configFile = dirname(dirname(dirname(__DIR__))) . '/configuration.php';
            
            if (file_exists($configFile)) {
                include $configFile;
                
                // Check if custom admin path is defined
                if (isset($customadminpath) && !empty($customadminpath)) {
                    $adminDir = $customadminpath;
                } else {
                    $adminDir = 'admin';
                }
            } else {
                // Fallback to default if configuration.php not found
                $adminDir = 'admin';
            }
        }
        
        return $adminDir;
    }
    
    /**
     * Get the admin URL path
     * 
     * @param string $path Additional path after admin directory
     * @return string The full admin path
     */
    public static function getAdminPath($path = '')
    {
        $adminDir = self::getAdminDir();
        $fullPath = '/' . $adminDir . '/';
        
        if (!empty($path)) {
            $fullPath .= ltrim($path, '/');
        }
        
        return $fullPath;
    }
    
    /**
     * Get the admin URL
     * 
     * @param string $path Additional path after admin directory
     * @param bool $includeHost Whether to include the host
     * @return string The full admin URL
     */
    public static function getAdminUrl($path = '', $includeHost = true)
    {
        $adminPath = self::getAdminPath($path);
        
        if ($includeHost) {
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            return $protocol . '://' . $host . $adminPath;
        }
        
        return $adminPath;
    }
    
    /**
     * Get the module template path
     * 
     * @param string $template Template path relative to templates/admin/
     * @return string Full template path
     */
    public static function getAdminTemplatePath($template)
    {
        return dirname(dirname(__DIR__)) . '/templates/admin/' . ltrim($template, '/');
    }
    
    /**
     * Get the module URL for assets
     * 
     * @param string $assetPath Path to asset relative to module root
     * @return string Asset URL
     */
    public static function getModuleAssetUrl($assetPath = '')
    {
        $moduleUrl = '/modules/addons/zeeway/';
        
        if (!empty($assetPath)) {
            $moduleUrl .= ltrim($assetPath, '/');
        }
        
        return $moduleUrl;
    }
    
    /**
     * Detect current admin directory from request
     * This is useful when we need to determine the admin path from JavaScript
     * 
     * @return string The admin directory name
     */
    public static function detectAdminDirFromRequest()
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        
        // Extract the directory from the script name
        if (strpos($scriptName, '/addonmodules.php') !== false) {
            $parts = explode('/', $scriptName);
            
            // Find the directory before addonmodules.php
            for ($i = count($parts) - 1; $i >= 0; $i--) {
                if ($parts[$i] === 'addonmodules.php' && isset($parts[$i - 1])) {
                    return $parts[$i - 1];
                }
            }
        }
        
        // Fallback to configuration method
        return self::getAdminDir();
    }
    
    /**
     * Generate JavaScript configuration for admin paths
     * This provides the correct paths to JavaScript code
     * 
     * @return array Configuration array for JavaScript
     */
    public static function getJavaScriptConfig()
    {
        return [
            'adminDir' => self::getAdminDir(),
            'adminPath' => self::getAdminPath(),
            'moduleUrl' => self::getModuleAssetUrl(),
            'moduleAdminUrl' => self::getAdminPath('addonmodules.php?module=zeeway'),
            'ajaxUrl' => self::getAdminPath('addonmodules.php?module=zeeway&action=ajax')
        ];
    }
}
