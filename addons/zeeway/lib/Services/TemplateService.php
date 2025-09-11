<?php

namespace ZeeWay\Services;

use ZeeWay\Models\User;
use ZeeWay\Services\SecurityService;
use Exception;

/**
 * Template Service for WHMCS Smarty 3 template rendering
 * Handles both admin area (returns arrays) and client area (returns HTML) templates
 */
class TemplateService
{
    private $smarty;
    private $securityService;
    private $isAdminArea;
    private $templatePaths;
    
    public function __construct($isAdminArea = true)
    {
        $this->isAdminArea = $isAdminArea;
        $this->securityService = new SecurityService();
        $this->initializeSmarty();
        $this->setupTemplatePaths();
    }

    /**
     * Initialize WHMCS Smarty instance
     */
    private function initializeSmarty()
    {
        global $smarty;
        
        if (isset($smarty) && is_object($smarty)) {
            $this->smarty = $smarty;
        } else {
            throw new Exception('WHMCS Smarty instance not available');
        }
    }

    /**
     * Setup template paths for admin/client areas
     */
    private function setupTemplatePaths()
    {
        $basePath = __DIR__ . '/../templates/';
        
        if ($this->isAdminArea) {
            $this->templatePaths = [
                $basePath . 'admin/',
                $basePath
            ];
        } else {
            $this->templatePaths = [
                $basePath . 'client/',
                $basePath
            ];
        }
    }

    /**
     * Render template for admin area (returns array for WHMCS)
     */
    public function renderAdmin($template, $vars = [], $pageTitle = 'ZeeWay')
    {
        if (!$this->isAdminArea) {
            throw new Exception('TemplateService not configured for admin area');
        }

        // Add security and global variables
        $vars = $this->addGlobalVars($vars);
        
        // Find template file
        $templateFile = $this->findTemplate($template);
        if (!$templateFile) {
            return [
                'templatefile' => 'error',
                'vars' => [
                    'error' => "Template not found: {$template}"
                ]
            ];
        }

        return [
            'pagetitle' => $pageTitle,
            'requirelogin' => true,
            'templatefile' => $templateFile,
            'vars' => $vars
        ];
    }

    /**
     * Render template for client area (returns HTML)
     */
    public function renderClient($template, $vars = [])
    {
        if ($this->isAdminArea) {
            throw new Exception('TemplateService not configured for client area');
        }

        // Add security and global variables
        $vars = $this->addGlobalVars($vars);
        
        // Assign variables to Smarty
        foreach ($vars as $key => $value) {
            $this->smarty->assign($key, $value);
        }

        // Find and render template
        $templateFile = $this->findTemplate($template);
        if (!$templateFile) {
            return $this->renderError("Template not found: {$template}");
        }

        try {
            return $this->smarty->fetch($templateFile);
        } catch (Exception $e) {
            return $this->renderError("Template rendering error: " . $e->getMessage());
        }
    }

    /**
     * Find template file in configured paths
     */
    private function findTemplate($template)
    {
        // Add .tpl extension if not present
        if (!str_ends_with($template, '.tpl')) {
            $template .= '.tpl';
        }

        foreach ($this->templatePaths as $path) {
            $fullPath = $path . $template;
            if (file_exists($fullPath)) {
                // Return relative path for WHMCS admin area
                if ($this->isAdminArea) {
                    return str_replace(__DIR__ . '/../templates/', '', $fullPath);
                }
                // Return full path for client area direct rendering
                return $fullPath;
            }
        }

        return null;
    }

    /**
     * Add global variables to template vars
     */
    private function addGlobalVars($vars)
    {
        $globalVars = [
            'css_path' => '../modules/addons/zeeway/assets/css/',
            'js_path' => '../modules/addons/zeeway/assets/js/',
            'module_path' => '../modules/addons/zeeway/',
            'csrf_token' => $this->securityService->generateCsrfToken(),
            'current_user' => $this->getCurrentUser(),
            'timestamp' => time(),
            'date' => date('Y-m-d H:i:s')
        ];

        return array_merge($globalVars, $vars);
    }

    /**
     * Get current logged in user
     */
    private function getCurrentUser()
    {
        if ($this->isAdminArea && isset($_SESSION['adminid'])) {
            return User::find($_SESSION['adminid']);
        } elseif (!$this->isAdminArea && isset($_SESSION['uid'])) {
            // For client area, you might want to create a Client model
            return ['id' => $_SESSION['uid']];
        }
        
        return null;
    }

    /**
     * Render error template
     */
    public function renderError($message, $code = 500)
    {
        if ($this->isAdminArea) {
            return [
                'templatefile' => 'error',
                'vars' => [
                    'error_message' => $message,
                    'error_code' => $code,
                    'back_url' => $_SERVER['HTTP_REFERER'] ?? 'addonmodules.php?module=zeeway'
                ]
            ];
        } else {
            $this->smarty->assign('error_message', $message);
            $this->smarty->assign('error_code', $code);
            $this->smarty->assign('back_url', $_SERVER['HTTP_REFERER'] ?? 'clientarea.php');
            
            $errorTemplate = $this->findTemplate('error');
            if ($errorTemplate) {
                return $this->smarty->fetch($errorTemplate);
            }
            
            // Fallback error display
            return '<div class="alert alert-danger">Error: ' . htmlspecialchars($message) . '</div>';
        }
    }

    /**
     * Render JSON response (for AJAX)
     */
    public function renderJson($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Check if template exists
     */
    public function templateExists($template)
    {
        return $this->findTemplate($template) !== null;
    }

    /**
     * Assign variable to Smarty (for client area)
     */
    public function assign($key, $value)
    {
        if (!$this->isAdminArea) {
            $this->smarty->assign($key, $value);
        } else {
            throw new Exception('Use renderAdmin() with vars array for admin area templates');
        }
    }

    /**
     * Create admin template service instance
     */
    public static function admin()
    {
        return new static(true);
    }

    /**
     * Create client template service instance
     */
    public static function client()
    {
        return new static(false);
    }

    /**
     * Validate CSRF token in template requests
     */
    public function validateCsrfToken($token = null)
    {
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
        }
        
        return $this->securityService->validateCsrfToken($token);
    }

    /**
     * Require valid CSRF token or throw exception
     */
    public function requireCsrfToken($token = null)
    {
        return $this->securityService->requireValidCsrfToken($token);
    }
}
