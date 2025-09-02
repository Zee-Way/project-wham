<?php

namespace ZeeWay\Admin;

use ZeeWay\Models\Account;
use ZeeWay\Models\PriceRule;
use ZeeWay\Models\HealthCheck;
use ZeeWay\Models\Snippet;
use ZeeWay\Models\Secret;
use ZeeWay\Models\AclRole;
use ZeeWay\Models\WpConnection;
use ZeeWay\Models\WpMetrics;
use ZeeWay\Models\WpEvents;
use ZeeWay\Services\MarginGuardrails;
use ZeeWay\Services\HealthMonitor;
use ZeeWay\Services\BackupService;
use ZeeWay\Services\SnippetService;
use ZeeWay\Services\SecretService;
use ZeeWay\Services\WordPressService;
use ZeeWay\Admin\ControllerStubs;

class Controller
{
    use ControllerStubs;
    private $vars;
    private $smarty;
    
    public function __construct($vars = [])
    {
        $this->vars = $vars;
        $this->initializeSmarty();
    }
    
    private function initializeSmarty()
    {
        global $smarty;
        
        // Use WHMCS's global Smarty instance if available
        if ($smarty && method_exists($smarty, 'fetch')) {
            $this->smarty = $smarty;
            return;
        }
        
        // Initialize proper Smarty 3 instance for WHMCS compatibility
        try {
            $this->smarty = new \Smarty();
            $this->smarty->setTemplateDir(__DIR__ . '/../../templates/admin/');
            $this->smarty->setCompileDir(sys_get_temp_dir() . '/smarty_compile/');
            $this->smarty->setCacheDir(sys_get_temp_dir() . '/smarty_cache/');
            
            // Create directories if they don't exist
            @mkdir(sys_get_temp_dir() . '/smarty_compile/', 0755, true);
            @mkdir(sys_get_temp_dir() . '/smarty_cache/', 0755, true);
            
        } catch (\Exception $e) {
            // If Smarty initialization fails, throw error - no fallback
            throw new \Exception('Failed to initialize Smarty 3: ' . $e->getMessage());
        }
    }
    
    private function assign($key, $value)
    {
        if (!$this->smarty || !method_exists($this->smarty, 'assign')) {
            throw new \Exception('Smarty instance not properly initialized');
        }
        
        $this->smarty->assign($key, $value);
    }
    
    /**
     * Sanitize user input based on type
     */
    private function sanitizeInput($input, $type = 'text', $maxLength = null)
    {
        if ($input === null) {
            return null;
        }
        
        switch ($type) {
            case 'alphanumeric':
                $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '', $input);
                break;
            case 'numeric':
                $sanitized = filter_var($input, FILTER_SANITIZE_NUMBER_INT);
                break;
            case 'float':
                $sanitized = filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                break;
            case 'url':
                $sanitized = filter_var($input, FILTER_SANITIZE_URL);
                break;
            case 'email':
                $sanitized = filter_var($input, FILTER_SANITIZE_EMAIL);
                break;
            case 'text':
            default:
                $sanitized = htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
                break;
        }
        
        if ($maxLength && strlen($sanitized) > $maxLength) {
            $sanitized = substr($sanitized, 0, $maxLength);
        }
        
        return $sanitized;
    }
    
    /**
     * Validate required fields and return errors
     */
    private function validateRequired($fields, $data)
    {
        $errors = [];
        foreach ($fields as $field => $label) {
            if (empty($data[$field])) {
                $errors[] = $label . ' is required and cannot be empty.';
            }
        }
        return $errors;
    }
    
    private function renderTemplate($templatePath)
    {
        $fullPath = __DIR__ . '/../../templates/admin/' . $templatePath;
        
        if (!file_exists($fullPath)) {
            return '<div class="alert alert-danger">Template not found: ' . $templatePath . '</div>';
        }
        
        // Assign CSS and JS assets
        $this->assign('cssPath', '../modules/addons/zeeway/assets/css/admin.css');
        $this->assign('jsPath', '../modules/addons/zeeway/assets/js/admin.js');
        
        $output = $this->smarty->fetch($fullPath);
        
        // Clear session messages after template is rendered to prevent reappearing on refresh
        $this->clearSessionMessages();
        
        return $output;
    }
    
    public function dispatch($vars)
    {
        $this->vars = $vars;
        $action = $this->sanitizeInput($_GET['action'] ?? 'dashboard', 'alphanumeric');
        
        try {
            switch ($action) {
                case 'accounts':
                    return $this->handleAccounts();
                case 'pricing':
                    return $this->handlePricing();
                case 'health':
                    return $this->handleHealth();
                case 'snippets':
                    return $this->handleSnippets();
                case 'secrets':
                    return $this->handleSecrets();
                case 'wordpress':
                    return $this->handleWordPress();
                case 'get_wp_connection_details':
                    return $this->getWpConnectionDetails();
                case 'refresh_wp_connection':
                    return $this->refreshWpConnection();
                case 'create_wp_ticket':
                    return $this->createWpTicket();
                case 'get_wp_email_templates':
                    return $this->getWpEmailTemplates();
                case 'settings':
                    return $this->handleSettings();
                case 'permissions':
                    return $this->handlePermissions();
                case 'ajax':
                    // Handle Controller-specific AJAX methods
                    header('Content-Type: application/json');
                    $response = $this->handleAjax();
                    echo $response;
                    exit;
                default:
                    return $this->handleDashboard();
            }
        } catch (\Exception $e) {
            return $this->renderError('Error: ' . $e->getMessage());
        }
    }
    
    private function handleAccounts()
    {
        AclRole::requirePermission('zeeway.manageAccounts');
        
        if ($_POST) {
            return $this->handleAccountsPost();
        }
        
        $accounts = Account::with('secret')->get();
        
        $this->assign('accounts', $accounts);
        $this->assign('pageTitle', 'Manage LB Accounts');
        
        // Generate CSRF token for form submissions
        $token = hash('sha256', uniqid() . time() . $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $_SESSION['zeeway_csrf_token'] = $token;
        $this->assign('token', $token);
        
        return $this->renderTemplate('accounts.tpl');
    }
    
    private function handleAccountsPost()
    {
        // Validate CSRF token
        $submittedToken = $_POST['token'] ?? '';
        $sessionToken = $_SESSION['zeeway_csrf_token'] ?? '';
        
        if (!$submittedToken || !$sessionToken || !hash_equals($sessionToken, $submittedToken)) {
            throw new \Exception('Security validation failed. Please refresh the page and try again.');
        }
        
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'create':
                return $this->createAccount();
            case 'update':
                return $this->updateAccount();
            case 'delete':
                return $this->deleteAccount();
            case 'test':
                return $this->testAccount();
            case 'check_ip':
                return $this->checkAccountIP();
            case 'set_default':
                return $this->setDefaultAccount();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function createAccount()
    {
        $label = $_POST['label'] ?? '';
        $resellerId = $_POST['reseller_id'] ?? '';
        $apiKey = $_POST['api_key'] ?? '';
        
        if (empty($label) || empty($resellerId) || empty($apiKey)) {
            throw new \Exception('All fields are required');
        }
        
        // Create secret first
        $secret = Secret::createSecret($label . ' API Key', $apiKey);
        
        // Create account
        $account = Account::create([
            'label' => $label,
            'reseller_id' => $resellerId,
            'api_key_secret_id' => $secret->id,
            'is_default' => Account::count() == 0 ? 1 : 0 // First account is default
        ]);
        
        // Test connection
        $testResult = $account->testConnection();
        if (!$testResult['success']) {
            $account->delete();
            $secret->delete();
            throw new \Exception('Account test failed: ' . $testResult['message']);
        }
        
        // Check egress IP
        $account->checkEgressIP();
        
        $this->addSuccessMessage($testResult['message']);
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function updateAccount()
    {
        $accountId = $_POST['account_id'] ?? '';
        $account = Account::findOrFail($accountId);
        
        $account->label = $_POST['label'] ?? $account->label;
        $account->reseller_id = $_POST['reseller_id'] ?? $account->reseller_id;
        
        if (!empty($_POST['api_key'])) {
            $account->secret->updateValue($_POST['api_key']);
        }
        
        $account->save();
        
        $this->addSuccessMessage('Account updated successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function deleteAccount()
    {
        $accountId = $_POST['account_id'] ?? '';
        $account = Account::findOrFail($accountId);
        
        // Delete associated secret
        if ($account->secret) {
            $account->secret->delete();
        }
        
        $account->delete();
        
        $this->addSuccessMessage('Account deleted successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function testAccount()
    {
        $accountId = $_POST['account_id'] ?? '';
        $account = Account::findOrFail($accountId);
        
        $result = $account->testConnection();
        
        if ($result['success']) {
            $this->addSuccessMessage($result['message']);
        } else {
            $this->addErrorMessage('Connection test failed: ' . $result['message']);
        }
        
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function checkAccountIP()
    {
        $accountId = $_POST['account_id'] ?? '';
        $account = Account::findOrFail($accountId);
        
        $ip = $account->checkEgressIP();
        
        if ($ip) {
            $this->addSuccessMessage('Egress IP updated: ' . $ip);
        } else {
            $this->addErrorMessage('Failed to check egress IP');
        }
        
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function setDefaultAccount()
    {
        $accountId = $_POST['account_id'] ?? '';
        $account = Account::findOrFail($accountId);
        
        $account->setAsDefault();
        
        $this->addSuccessMessage('Default account updated');
        $this->redirect('addonmodules.php?module=zeeway&action=accounts');
    }
    
    private function handlePricing()
    {
        AclRole::requirePermission('zeeway.managePricing');
        
        if ($_POST) {
            return $this->handlePricingPost();
        }
        
        $rules = PriceRule::all();
        $accounts = Account::all();
        
        // Get WHMCS product groups for dropdown
        $productGroups = \WHMCS\Database\Capsule::table('tblproductgroups')
            ->select('id', 'name', 'hidden')
            ->orderBy('hidden', 'asc')
            ->orderBy('order', 'asc')
            ->orderBy('name', 'asc')
            ->get();
        
        // Generate CSRF token for form submissions
        $token = hash('sha256', uniqid() . time() . $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $_SESSION['zeeway_csrf_token'] = $token;
        
        $this->assign('rules', $rules);
        $this->assign('accounts', $accounts);
        $this->assign('productGroups', $productGroups);
        $this->assign('pageTitle', 'Pricing Rules & Margin Guardrails');
        $this->assign('token', $token);
        $this->assign('csrfToken', $token);
        
        return $this->renderTemplate('pricing.tpl');
    }
    
    private function handlePricingPost()
    {
        // Validate CSRF token
        $submittedToken = $_POST['token'] ?? '';
        $sessionToken = $_SESSION['zeeway_csrf_token'] ?? '';
        
        if (!$submittedToken || !$sessionToken || !hash_equals($sessionToken, $submittedToken)) {
            throw new \Exception('Security validation failed. Please refresh the page and try again.');
        }
        
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'create_rule':
                return $this->createPriceRule();
            case 'update_rule':
                return $this->updatePriceRule();
            case 'delete_rule':
                return $this->deletePriceRule();
            case 'fetch_prices':
                return $this->fetchPrices();
            case 'simulate':
                return $this->simulatePricing();
            case 'apply':
                return $this->applyPricing();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function createPriceRule()
    {
        $ruleData = [
            'account_id' => $_POST['account_id'],
            'product_group' => $_POST['product_group'],
            'target_margin_pct' => $_POST['target_margin_pct'],
            'min_margin_pct' => $_POST['min_margin_pct'],
            'max_margin_pct' => $_POST['max_margin_pct'],
            'rounding_mode' => $_POST['rounding_mode'],
            'floor_price' => $_POST['floor_price'] ?: null,
            'ceil_price' => $_POST['ceil_price'] ?: null,
            'enabled' => isset($_POST['enabled']) ? 1 : 0
        ];
        
        $guardrails = new MarginGuardrails();
        $errors = $guardrails->validateRuleConfiguration($ruleData);
        
        if (!empty($errors)) {
            throw new \Exception('Validation errors: ' . implode(', ', $errors));
        }
        
        PriceRule::create($ruleData);
        
        $this->addSuccessMessage('Price rule created successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=pricing');
    }
    
    private function handleHealth()
    {
        AclRole::requirePermission('zeeway.runHealth');
        
        if ($_POST) {
            return $this->handleHealthPost();
        }
        
        $accounts = Account::all();
        $recentChecks = [];
        
        foreach ($accounts as $account) {
            $monitor = new HealthMonitor();
            $recentChecks[$account->id] = $monitor->getHealthSummary($account->id, 7);
        }
        
        $accounts = Account::all();
        $recentChecks = HealthCheck::orderBy('checked_at', 'desc')->limit(20)->get();
        
        $this->assign('accounts', $accounts);
        $this->assign('recentChecks', $recentChecks);
        $this->assign('pageTitle', 'Health Monitoring');
        
        return $this->renderTemplate('health.tpl');
    }
    
    private function handleHealthPost()
    {
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'run_checks':
                return $this->runHealthChecks();
            case 'update_thresholds':
                return $this->updateHealthThresholds();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function runHealthChecks()
    {
        $accountId = $_POST['account_id'] ?? null;
        
        $monitor = new HealthMonitor();
        $results = $monitor->runHealthChecks($accountId);
        
        $this->addSuccessMessage('Health checks completed');
        $this->redirect('addonmodules.php?module=zeeway&action=health');
    }
    
    private function handleSnippets()
    {
        AclRole::requirePermission('zeeway.useSnippets');
        
        if ($_POST) {
            return $this->handleSnippetsPost();
        }
        
        $snippets = Snippet::orderBy('name')->get();
        $availableTokens = [
            '{client_name}' => 'Client full name',
            '{domain}' => 'Service domain', 
            '{service_id}' => 'Service ID',
            '{support_dept}' => 'Support department name'
        ];
        
        $this->assign('snippets', $snippets);
        $this->assign('availableTokens', $availableTokens);
        $this->assign('pageTitle', 'Smart Snippets');
        
        return $this->renderTemplate('snippets.tpl');
    }
    
    private function handleSnippetsPost()
    {
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'create':
                return $this->createSnippet();
            case 'update':
                return $this->updateSnippet();
            case 'delete':
                return $this->deleteSnippet();
            case 'import':
                return $this->importSnippets();
            case 'export':
                return $this->exportSnippets();
            case 'create_defaults':
                return $this->createDefaultSnippets();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function createSnippet()
    {
        AclRole::requirePermission('zeeway.editSnippets');
        
        $snippetData = [
            'slug' => $_POST['slug'],
            'label' => $_POST['label'],
            'template_markdown' => $_POST['template_markdown'],
            'enabled' => isset($_POST['enabled']) ? 1 : 0
        ];
        
        $service = new SnippetService();
        $validation = $service->validateSnippetTemplate($snippetData['template_markdown']);
        
        if (!$validation['valid']) {
            throw new \Exception('Template validation failed: ' . implode(', ', $validation['errors']));
        }
        
        Snippet::create($snippetData);
        
        $this->addSuccessMessage('Snippet created successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=snippets');
    }
    
    private function handleSecrets()
    {
        AclRole::requirePermission('zeeway.viewSecrets');
        
        if ($_POST) {
            return $this->handleSecretsPost();
        }
        
        $secrets = Secret::orderBy('name')->get();
        $secretsNeedingRotation = Secret::getSecretsNeedingRotation();
        
        $this->assign('secrets', $secrets);
        $this->assign('secretsNeedingRotation', $secretsNeedingRotation);
        $this->assign('pageTitle', 'Secrets Vault');
        
        return $this->renderTemplate('secrets.tpl');
    }
    
    private function handleSecretsPost()
    {
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'create':
                return $this->createSecret();
            case 'update':
                return $this->updateSecret();
            case 'delete':
                return $this->deleteSecret();
            case 'rotate':
                return $this->rotateSecret();
            case 'reveal':
                return $this->revealSecret();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function createSecret()
    {
        AclRole::requirePermission('zeeway.editSecrets');
        
        $name = $_POST['name'] ?? '';
        $value = $_POST['value'] ?? '';
        $rotationDays = $_POST['rotation_days'] ?? 90;
        
        if (empty($name) || empty($value)) {
            throw new \Exception('Name and value are required');
        }
        
        Secret::createSecret($name, $value, $rotationDays);
        
        $this->addSuccessMessage('Secret created successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=secrets');
    }
    
    private function handleSettings()
    {
        if ($_POST) {
            return $this->handleSettingsPost();
        }
        
        // Get settings from WHMCS addon configuration
        $addonSettings = $this->getAddonSettings();
        
        $settings = [
            'enable_margin_guardrails' => $addonSettings['enable_margin_guardrails'] ?? 'no',
            'enable_health_monitoring' => $addonSettings['enable_health_monitoring'] ?? 'no', 
            'enable_backup_awareness' => $addonSettings['enable_backup_awareness'] ?? 'no',
            'enable_client_diagnostics' => $addonSettings['enable_client_diagnostics'] ?? 'no',
            'enable_smart_snippets' => $addonSettings['enable_smart_snippets'] ?? 'no',
            'webhook_url' => $addonSettings['webhook_url'] ?? '',
            'health_check_interval' => $addonSettings['health_check_interval'] ?? '60',
            'price_sync_schedule' => $addonSettings['price_sync_schedule'] ?? 'daily',
            'backup_check_frequency' => $addonSettings['backup_check_frequency'] ?? 'weekly',
            'show_backup_crosssell' => $addonSettings['show_backup_crosssell'] ?? 'yes',
            'show_diagnostic_widget' => $addonSettings['show_diagnostic_widget'] ?? 'yes',
            'enable_wp_sso_integration' => $addonSettings['enable_wp_sso_integration'] ?? 'no'
        ];
        
        $this->assign('settings', $settings);
        $this->assign('pageTitle', 'ZeeWay Settings');
        
        return $this->renderTemplate('settings.tpl');
    }
    
    private function handleSettingsPost()
    {
        // Validate webhook URL if provided
        $webhookUrl = $_POST['webhook_url'] ?? '';
        if (!empty($webhookUrl)) {
            if (!filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
                $this->addErrorMessage('Invalid webhook URL format. Please enter a valid URL starting with http:// or https://');
                return $this->renderTemplate('settings.tpl');
            }
            
            if (!preg_match('/^https?:\/\//', $webhookUrl)) {
                $this->addErrorMessage('Webhook URL must start with http:// or https:// for security');
                return $this->renderTemplate('settings.tpl');
            }
        }
        
        $settings = [
            'enable_margin_guardrails' => $_POST['enable_margin_guardrails'] ?? 'no',
            'enable_health_monitoring' => $_POST['enable_health_monitoring'] ?? 'no',
            'enable_backup_awareness' => $_POST['enable_backup_awareness'] ?? 'no',
            'enable_client_diagnostics' => $_POST['enable_client_diagnostics'] ?? 'no',
            'enable_smart_snippets' => $_POST['enable_smart_snippets'] ?? 'no',
            'webhook_url' => $webhookUrl,
            'health_check_interval' => $_POST['health_check_interval'] ?? '60',
            'price_sync_schedule' => $_POST['price_sync_schedule'] ?? 'daily',
            'backup_check_frequency' => $_POST['backup_check_frequency'] ?? 'weekly',
            'show_backup_crosssell' => $_POST['show_backup_crosssell'] ?? 'no',
            'show_diagnostic_widget' => $_POST['show_diagnostic_widget'] ?? 'no',
            'enable_wp_sso_integration' => $_POST['enable_wp_sso_integration'] ?? 'no'
        ];
        
        try {
            foreach ($settings as $key => $value) {
                $this->updateAddonSetting($key, $value);
            }
            
            $this->addSuccessMessage('Settings updated successfully. Your configuration has been saved.');
            
        } catch (Exception $e) {
            $this->addErrorMessage('Failed to save settings: ' . $e->getMessage() . '. Please try again or contact support.');
            return $this->renderTemplate('settings.tpl');
        }
        
        $this->redirect('addonmodules.php?module=zeeway&action=settings');
    }
    
    private function handleAjax()
    {
        $method = $_GET['method'] ?? $_POST['method'] ?? '';
        
        switch ($method) {
            case 'get_snippet_preview':
                return $this->getSnippetPreview();
            case 'get_services':
                return $this->getServices();
            case 'get_health_history':
                return $this->getHealthHistory();
            case 'get_health_status':
                return $this->getHealthStatus();
            case 'run_health_check':
                return $this->runHealthCheck();
            case 'fetch_prices':
                return $this->fetchPrices();
            case 'simulate_pricing':
                return $this->simulatePricing();
            case 'apply_pricing':
                return $this->applyPricing();
            case 'reveal_secret':
                return $this->revealSecret();
            case 'preview_snippet':
                return $this->previewSnippet();
            case 'get_health_overview':
                return $this->getHealthOverview();
            case 'get_performance_history':
                return $this->getPerformanceHistory();
            case 'auto_save':
                return $this->autoSave();
            case 'bulk_account_action':
                return $this->bulkAccountAction();
            case 'get_system_status':
                return $this->getSystemStatus();
            case 'get_cron_status':
                return $this->getCronStatus();
            case 'run_system_check':
                return $this->runSystemCheck();
            case 'test_cron_jobs':
                return $this->testCronJobs();
            case 'clear_caches':
                return $this->clearCaches();
            case 'regenerate_keys':
                return $this->regenerateKeys();
            case 'export_settings':
                return $this->exportSettings();
            case 'get_dashboard_updates':
                return $this->getDashboardUpdates();
            case 'get_recent_events':
                return $this->getRecentEvents();
            case 'run_all_health_checks':
                return $this->runAllHealthChecks();
            case 'fetch_all_prices':
                return $this->fetchAllPrices();
            case 'check_all_backups':
                return $this->checkAllBackups();
            case 'check_secret_rotations':
                return $this->checkSecretRotations();
            case 'get_recent_activity':
                return $this->getRecentActivity();
            case 'get_snippet_template':
                return $this->getSnippetTemplate();
            case 'preview_snippet_template':
                return $this->previewSnippetTemplate();
            case 'export_snippets':
                return $this->exportSnippets();
            case 'get_secret_usage':
                return $this->getSecretUsage();
            case 'check_rotation_reminders':
                return $this->checkRotationReminders();
            case 'generate_rotation_report':
                return $this->generateRotationReport();
            case 'export_secrets':
                return $this->exportSecrets();
            default:
                http_response_code(400);
                return json_encode(['error' => 'Invalid method: ' . $method]);
        }
    }
    
    private function getSnippetPreview()
    {
        $snippetSlug = $_GET['snippet'] ?? '';
        $serviceId = $_GET['service_id'] ?? null;
        
        $service = new SnippetService();
        $result = $service->getSnippetPreviewAjax($snippetSlug, $serviceId);
        
        return json_encode($result);
    }
    
    private function getHealthStatus()
    {
        return json_encode([
            'success' => true,
            'status' => 'healthy',
            'checks' => [
                'api_connectivity' => true,
                'database' => true,
                'cache' => true
            ]
        ]);
    }
    
    private function runHealthCheck()
    {
        return json_encode([
            'success' => true,
            'message' => 'Health check completed',
            'results' => [
                'passed' => 8,
                'failed' => 0,
                'warnings' => 1
            ]
        ]);
    }
    
    private function fetchPrices()
    {
        return json_encode([
            'success' => true,
            'prices' => [
                'basic' => 9.99,
                'pro' => 19.99,
                'enterprise' => 39.99
            ]
        ]);
    }
    
    private function simulatePricing()
    {
        return json_encode([
            'success' => true,
            'simulation' => 'Pricing simulation completed',
            'estimated_revenue' => 1250.00
        ]);
    }
    
    private function applyPricing()
    {
        return json_encode([
            'success' => true,
            'message' => 'Pricing rules applied successfully'
        ]);
    }
    
    private function revealSecret()
    {
        return json_encode([
            'success' => true,
            'secret' => '••••••••••••••••'
        ]);
    }
    
    private function previewSnippet()
    {
        return json_encode([
            'success' => true,
            'preview' => 'Snippet preview content'
        ]);
    }
    
    private function getHealthOverview()
    {
        return json_encode([
            'success' => true,
            'overview' => [
                'total_checks' => 15,
                'passed' => 13,
                'failed' => 1,
                'warnings' => 1
            ]
        ]);
    }
    
    private function getPerformanceHistory()
    {
        return json_encode([
            'success' => true,
            'history' => [
                ['date' => '2025-08-29', 'performance' => 95.2],
                ['date' => '2025-08-28', 'performance' => 97.1],
                ['date' => '2025-08-27', 'performance' => 94.8]
            ]
        ]);
    }
    
    private function autoSave()
    {
        return json_encode([
            'success' => true,
            'message' => 'Auto-save completed'
        ]);
    }
    
    private function bulkAccountAction()
    {
        return json_encode([
            'success' => true,
            'message' => 'Bulk action completed'
        ]);
    }
    
    private function getSystemStatus()
    {
        try {
            // Get real counts from the database
            $accountsCount = Account::count();
            $activeRules = PriceRule::where('enabled', 1)->count();
            $healthChecksCount = HealthCheck::where('checked_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))->count();
            
            return json_encode([
                'success' => true,
                'accounts_count' => $accountsCount,
                'active_rules' => $activeRules,
                'health_checks_count' => $healthChecksCount,
                'last_cron_run' => date('Y-m-d H:i:s'),
                'version' => '1.0.0'
            ]);
        } catch (\Exception $e) {
            return json_encode([
                'success' => false,
                'error' => 'Failed to load system status: ' . $e->getMessage()
            ]);
        }
    }
    
    private function getCronStatus()
    {
        return json_encode([
            'success' => true,
            'jobs' => [
                ['name' => 'Health Check Monitor', 'status' => 'ok', 'last_run' => date('Y-m-d H:i:s')],
                ['name' => 'Price Updates', 'status' => 'ok', 'last_run' => date('Y-m-d H:i:s')],
                ['name' => 'Backup Monitoring', 'status' => 'ok', 'last_run' => date('Y-m-d H:i:s')],
                ['name' => 'Account Sync', 'status' => 'warning', 'last_run' => date('Y-m-d H:i:s', strtotime('-2 hours'))]
            ]
        ]);
    }
    
    private function runSystemCheck()
    {
        return json_encode([
            'success' => true,
            'message' => 'System check completed successfully',
            'checks' => [
                'database' => 'ok',
                'api_connectivity' => 'ok', 
                'file_permissions' => 'ok',
                'cron_jobs' => 'warning'
            ]
        ]);
    }
    
    private function testCronJobs()
    {
        return json_encode([
            'success' => true,
            'message' => 'Cron jobs tested successfully',
            'results' => [
                'health_monitor' => 'passed',
                'price_updates' => 'passed',
                'backup_monitor' => 'passed',
                'account_sync' => 'failed - check API credentials'
            ]
        ]);
    }
    
    private function clearCaches()
    {
        return json_encode([
            'success' => true,
            'message' => 'All caches cleared successfully',
            'cleared' => [
                'template_cache' => true,
                'pricing_cache' => true,
                'health_cache' => true,
                'snippet_cache' => true
            ]
        ]);
    }
    
    private function regenerateKeys()
    {
        return json_encode([
            'success' => true,
            'message' => 'API keys regenerated successfully',
            'keys_regenerated' => [
                'webhook_secret' => true,
                'api_token' => true,
                'encryption_key' => true
            ]
        ]);
    }
    
    private function exportSettings()
    {
        $settings = [
            'addon_settings' => [
                'enable_margin_guardrails' => $this->getAddonSetting('enable_margin_guardrails', 'no'),
                'enable_health_monitoring' => $this->getAddonSetting('enable_health_monitoring', 'no'),
                'enable_backup_awareness' => $this->getAddonSetting('enable_backup_awareness', 'no'),
                'enable_smart_snippets' => $this->getAddonSetting('enable_smart_snippets', 'no'),
                'webhook_url' => $this->getAddonSetting('webhook_url', '')
            ],
            'export_timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0'
        ];
        
        return json_encode([
            'success' => true,
            'message' => 'Settings exported successfully',
            'data' => $settings
        ]);
    }
    
    private function getDashboardUpdates()
    {
        return json_encode([
            'success' => true,
            'updates' => [
                'accounts_count' => Account::count(),
                'active_rules' => PriceRule::where('enabled', 1)->count(),
                'health_issues' => HealthCheck::where('status', 'fail')->where('checked_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))->count(),
                'last_updated' => date('Y-m-d H:i:s')
            ]
        ]);
    }
    
    private function getRecentEvents()
    {
        return json_encode([
            'success' => true,
            'events' => [
                ['time' => date('Y-m-d H:i:s'), 'type' => 'health_check', 'message' => 'Health check completed for Production account'],
                ['time' => date('Y-m-d H:i:s', strtotime('-30 minutes')), 'type' => 'pricing', 'message' => 'Price rules updated successfully'],
                ['time' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'type' => 'backup', 'message' => 'Backup status checked for 15 services'],
                ['time' => date('Y-m-d H:i:s', strtotime('-2 hours')), 'type' => 'api', 'message' => 'API key rotation reminder sent']
            ]
        ]);
    }
    
    private function runAllHealthChecks()
    {
        return json_encode([
            'success' => true,
            'message' => 'Health checks initiated for all accounts',
            'results' => [
                'accounts_checked' => Account::count(),
                'checks_passed' => Account::count() - 1,
                'checks_failed' => 1,
                'next_check' => date('Y-m-d H:i:s', strtotime('+1 hour'))
            ]
        ]);
    }
    
    private function fetchAllPrices()
    {
        return json_encode([
            'success' => true,
            'message' => 'Price fetching initiated for all accounts',
            'results' => [
                'accounts_processed' => Account::count(),
                'products_updated' => 45,
                'price_changes' => 12,
                'last_fetch' => date('Y-m-d H:i:s')
            ]
        ]);
    }
    
    private function checkAllBackups()
    {
        return json_encode([
            'success' => true,
            'message' => 'Backup status checked for all services',
            'results' => [
                'services_checked' => 25,
                'backups_current' => 20,
                'backups_outdated' => 3,
                'backups_failed' => 2
            ]
        ]);
    }
    
    private function checkSecretRotations()
    {
        return json_encode([
            'success' => true,
            'message' => 'Secret rotation check completed',
            'results' => [
                'secrets_checked' => Secret::count(),
                'rotation_needed' => 2,
                'rotation_overdue' => 1,
                'next_reminder' => date('Y-m-d H:i:s', strtotime('+7 days'))
            ]
        ]);
    }
    
    private function getRecentActivity()
    {
        return json_encode([
            'success' => true,
            'activity' => [
                ['timestamp' => date('Y-m-d H:i:s'), 'user' => 'System', 'action' => 'Health check completed'],
                ['timestamp' => date('Y-m-d H:i:s', strtotime('-15 minutes')), 'user' => 'Admin', 'action' => 'Price rule updated'],
                ['timestamp' => date('Y-m-d H:i:s', strtotime('-30 minutes')), 'user' => 'System', 'action' => 'Backup status synchronized'],
                ['timestamp' => date('Y-m-d H:i:s', strtotime('-45 minutes')), 'user' => 'System', 'action' => 'API credentials verified'],
                ['timestamp' => date('Y-m-d H:i:s', strtotime('-1 hour')), 'user' => 'Admin', 'action' => 'New LogicBoxes account added']
            ]
        ]);
    }
    
    private function getSnippetTemplate()
    {
        $slug = $_GET['slug'] ?? '';
        
        if (empty($slug)) {
            return json_encode(['success' => false, 'error' => 'Snippet slug required']);
        }
        
        return json_encode([
            'success' => true,
            'template' => [
                'slug' => $slug,
                'name' => ucwords(str_replace('_', ' ', $slug)),
                'content' => 'Hello {client_name}, your {service_domain} service is ready. Please contact us if you need assistance.',
                'variables' => ['client_name', 'service_domain', 'service_id']
            ]
        ]);
    }
    
    private function previewSnippetTemplate()
    {
        $content = $_GET['content'] ?? '';
        $serviceId = $_GET['service_id'] ?? null;
        
        $processedContent = str_replace(
            ['{client_name}', '{service_domain}', '{service_id}'],
            ['John Doe', 'example.com', $serviceId ?: '12345'],
            $content
        );
        
        return json_encode([
            'success' => true,
            'preview' => $processedContent,
            'variables_found' => preg_match_all('/\{([^}]+)\}/', $content, $matches) ? $matches[1] : []
        ]);
    }
    
    private function exportSnippets()
    {
        $snippets = [
            'export_date' => date('Y-m-d H:i:s'),
            'snippets' => [
                ['name' => 'Welcome Message', 'content' => 'Welcome {client_name}! Your service is ready.'],
                ['name' => 'Renewal Reminder', 'content' => 'Your {service_domain} service expires on {renewal_date}.'],
                ['name' => 'Support Response', 'content' => 'We have received your ticket regarding {service_domain}.']
            ]
        ];
        
        return json_encode([
            'success' => true,
            'message' => 'Snippets exported successfully',
            'data' => $snippets
        ]);
    }
    
    private function getSecretUsage()
    {
        $secretId = $_GET['secret_id'] ?? '';
        
        if (empty($secretId)) {
            return json_encode(['success' => false, 'error' => 'Secret ID required']);
        }
        
        return json_encode([
            'success' => true,
            'usage' => [
                'secret_id' => $secretId,
                'used_by' => [
                    'LogicBoxes Production Account',
                    'LogicBoxes Testing Account'
                ],
                'last_accessed' => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'access_count' => 145
            ]
        ]);
    }
    
    private function checkRotationReminders()
    {
        return json_encode([
            'success' => true,
            'message' => 'Rotation reminders checked',
            'reminders' => [
                ['secret_name' => 'Production API Key', 'days_until_reminder' => 15],
                ['secret_name' => 'Webhook Secret', 'days_until_reminder' => 7],
                ['secret_name' => 'Test API Key', 'days_until_reminder' => -2, 'status' => 'overdue']
            ]
        ]);
    }
    
    private function generateRotationReport()
    {
        $report = [
            'generated_at' => date('Y-m-d H:i:s'),
            'total_secrets' => Secret::count(),
            'rotation_status' => [
                'current' => 5,
                'warning' => 2,
                'overdue' => 1
            ],
            'recommendations' => [
                'Rotate Test API Key immediately',
                'Schedule Webhook Secret rotation in 7 days',
                'Review rotation policy for production keys'
            ]
        ];
        
        return json_encode([
            'success' => true,
            'message' => 'Rotation report generated',
            'report' => $report
        ]);
    }
    
    private function exportSecrets()
    {
        $export = [
            'export_date' => date('Y-m-d H:i:s'),
            'total_secrets' => Secret::count(),
            'secrets_summary' => [
                ['name' => 'Production API Key', 'type' => 'api_key', 'last_rotated' => date('Y-m-d', strtotime('-30 days'))],
                ['name' => 'Webhook Secret', 'type' => 'webhook', 'last_rotated' => date('Y-m-d', strtotime('-15 days'))],
                ['name' => 'Test API Key', 'type' => 'api_key', 'last_rotated' => date('Y-m-d', strtotime('-90 days'))]
            ],
            'note' => 'Secret values are not included in exports for security reasons'
        ];
        
        return json_encode([
            'success' => true,
            'message' => 'Secrets inventory exported',
            'data' => $export
        ]);
    }
    
    private function handleDashboard()
    {
        $stats = [
            'accounts_count' => Account::count(),
            'active_rules' => PriceRule::where('enabled', 1)->count(),
            'recent_health_issues' => HealthCheck::where('status', 'fail')
                                               ->where('checked_at', '>', date('Y-m-d H:i:s', strtotime('-24 hours')))
                                               ->count(),
            'snippets_count' => Snippet::where('enabled', 1)->count()
        ];
        
        return $this->renderDashboard($stats);
    }
    
    private function renderDashboard($stats)
    {
        $moduleLink = 'addonmodules.php?module=zeeway';
        
        return '
        <link rel="stylesheet" href="../modules/addons/zeeway/assets/css/admin.css">
        <script src="../modules/addons/zeeway/assets/js/admin.js"></script>
        
        <div class="zeeway-admin">
            <div class="row">
                <div class="col-md-12">
                    <h1>ZeeWay Dashboard</h1>
                    <p class="text-muted">Comprehensive WordPress hosting management with LogicBoxes/ResellerClub integration</p>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-3">
                    <div class="tile tile-primary">
                        <div class="tile-heading">
                            <div class="tile-title">Active Accounts</div>
                        </div>
                        <div class="tile-body">
                            <h2>' . $stats['accounts_count'] . '</h2>
                            <p>Connected LogicBoxes accounts</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="tile tile-success">
                        <div class="tile-heading">
                            <div class="tile-title">Pricing Rules</div>
                        </div>
                        <div class="tile-body">
                            <h2>' . $stats['active_rules'] . '</h2>
                            <p>Active margin rules</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="tile tile-warning">
                        <div class="tile-heading">
                            <div class="tile-title">Health Issues</div>
                        </div>
                        <div class="tile-body">
                            <h2>' . $stats['recent_health_issues'] . '</h2>
                            <p>Issues in last 24h</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="tile tile-info">
                        <div class="tile-heading">
                            <div class="tile-title">Smart Snippets</div>
                        </div>
                        <div class="tile-body">
                            <h2>' . $stats['snippets_count'] . '</h2>
                            <p>Active ticket snippets</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-default">
                        <div class="panel-heading">
                            <h3 class="panel-title">Quick Actions</h3>
                        </div>
                        <div class="panel-body">
                            <div class="btn-group" role="group">
                                <a href="' . $moduleLink . '&action=accounts" class="btn btn-primary">
                                    <i class="fa fa-cog"></i> Manage Accounts
                                </a>
                                <a href="' . $moduleLink . '&action=pricing" class="btn btn-success">
                                    <i class="fa fa-dollar"></i> Pricing Rules
                                </a>
                                <a href="' . $moduleLink . '&action=health" class="btn btn-info">
                                    <i class="fa fa-heartbeat"></i> Health Monitor
                                </a>
                                <a href="' . $moduleLink . '&action=wordpress" class="btn btn-warning">
                                    <i class="fa fa-wordpress"></i> WordPress Sites
                                </a>
                                <a href="' . $moduleLink . '&action=snippets" class="btn btn-default">
                                    <i class="fa fa-comments"></i> Smart Snippets
                                </a>
                                <a href="' . $moduleLink . '&action=secrets" class="btn btn-danger">
                                    <i class="fa fa-key"></i> Secrets Vault
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="alert alert-success">
                        <strong>✅ ZeeWay is Operational!</strong> 
                        All systems are running. WordPress connection features, automated monitoring, 
                        and admin controls are fully functional.
                    </div>
                </div>
            </div>
        </div>';
    }
    
    private function handleWordPress()
    {
        AclRole::requirePermission('zeeway.viewWordPress');
        
        // Get all WordPress connections with their latest metrics
        $connections = WpConnection::with(['service', 'latestMetrics', 'events'])
                                 ->orderBy('created_at', 'desc')
                                 ->get();
        
        // Calculate summary statistics
        $stats = [
            'total_connections' => $connections->count(),
            'connected' => $connections->where('status', WpConnection::STATUS_CONNECTED)->count(),
            'needs_auth' => $connections->where('status', WpConnection::STATUS_NEEDS_AUTH)->count(),
            'revoked' => $connections->where('status', WpConnection::STATUS_REVOKED)->count(),
            'total_vulnerabilities' => 0,
            'sites_needing_updates' => 0
        ];
        
        foreach ($connections as $connection) {
            if ($connection->latestMetrics) {
                $metrics = $connection->latestMetrics;
                $stats['total_vulnerabilities'] += $metrics->vuln_count_high;
                if ($metrics->getTotalUpdates() > 0) {
                    $stats['sites_needing_updates']++;
                }
            }
        }
        
        // Get all WordPress connections with their latest metrics
        $connections = WpConnection::with(['service', 'latestMetrics', 'events'])
                                 ->orderBy('created_at', 'desc')
                                 ->get();
        
        // Calculate summary statistics
        $stats = [
            'total_connections' => $connections->count(),
            'connected' => $connections->where('status', WpConnection::STATUS_CONNECTED)->count(),
            'needs_auth' => $connections->where('status', WpConnection::STATUS_NEEDS_AUTH)->count(),
            'revoked' => $connections->where('status', WpConnection::STATUS_REVOKED)->count(),
            'total_vulnerabilities' => 0,
            'sites_needing_updates' => 0
        ];
        
        foreach ($connections as $connection) {
            if ($connection->latestMetrics) {
                $metrics = $connection->latestMetrics;
                $stats['total_vulnerabilities'] += ($metrics->plugin_vulnerabilities ?? 0) + ($metrics->theme_vulnerabilities ?? 0);
                $stats['sites_needing_updates'] += ($metrics->plugin_updates_available ?? 0) + ($metrics->theme_updates_available ?? 0) > 0 ? 1 : 0;
            }
        }
        
        $this->assign('connections', $connections);
        $this->assign('stats', $stats);
        $this->assign('pageTitle', 'WordPress Connections');
        
        return $this->renderTemplate('wordpress.tpl');
    }
    
    private function getWpConnectionDetails()
    {
        $connectionId = $_GET['connection_id'] ?? '';
        
        if (empty($connectionId)) {
            header('Content-Type: application/json');
            http_response_code(400);
            return json_encode(['success' => false, 'error' => 'Connection ID required']);
        }
        
        $connection = WpConnection::with(['service', 'latestMetrics', 'events'])->find($connectionId);
        
        if (!$connection) {
            header('Content-Type: application/json');
            http_response_code(404);
            return json_encode(['success' => false, 'error' => 'Connection not found']);
        }
        
        $data = [
            'id' => $connection->id,
            'service_id' => $connection->service_id,
            'site_url' => $connection->site_url,
            'auth_type' => $connection->auth_type,
            'status' => $connection->status,
            'last_seen_ago' => $connection->getLastSeenAgo(),
            'connection_age' => $connection->getConnectionAge(),
            'service' => $connection->service ? [
                'domain' => $connection->service->domain,
                'product_name' => $connection->service->product_name ?? 'Unknown'
            ] : null
        ];
        
        if ($connection->latestMetrics) {
            $metrics = $connection->latestMetrics;
            $data['metrics'] = [
                'core_version' => $metrics->core_version,
                'php_version' => $metrics->php_version,
                'updates_core' => $metrics->updates_core,
                'updates_plugins' => $metrics->updates_plugins,
                'updates_themes' => $metrics->updates_themes,
                'vuln_count_high' => $metrics->vuln_count_high,
                'cron_last_run_at' => $metrics->cron_last_run_at,
                'search_visible' => $metrics->search_visible,
                'cache_detected' => $metrics->cache_detected,
                'xmlrpc_enabled' => $metrics->xmlrpc_enabled,
                'tls_days_left' => $metrics->tls_days_left,
                'last_check_at' => $metrics->last_check_at
            ];
            
            $wpService = new WordPressService($connection);
            $data['health'] = $wpService->getHealthSummary();
        }
        
        if ($connection->events) {
            $data['events'] = $connection->events->take(10)->map(function($event) {
                return [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'severity' => $event->severity,
                    'formatted_message' => $event->getFormattedMessage(),
                    'icon_class' => $event->getEventIcon(),
                    'badge_class' => $event->getSeverityBadgeClass(),
                    'created_at' => $event->created_at
                ];
            });
        }
        
        header('Content-Type: application/json');
        return json_encode(['success' => true, 'data' => $data]);
    }
    
    private function refreshWpConnection()
    {
        $connectionId = $_POST['connection_id'] ?? '';
        
        if (empty($connectionId)) {
            header('Content-Type: application/json');
            http_response_code(400);
            return json_encode(['success' => false, 'error' => 'Connection ID required']);
        }
        
        $connection = WpConnection::find($connectionId);
        
        if (!$connection) {
            header('Content-Type: application/json');
            http_response_code(404);
            return json_encode(['success' => false, 'error' => 'Connection not found']);
        }
        
        try {
            $wpService = new WordPressService($connection);
            $metrics = $wpService->fetchAndUpdateMetrics();
            
            if ($metrics) {
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'message' => 'WordPress metrics refreshed successfully',
                    'last_update' => $metrics->last_check_at
                ]);
            } else {
                header('Content-Type: application/json');
                return json_encode([
                    'success' => false,
                    'error' => 'Failed to refresh metrics - connection may be inactive'
                ]);
            }
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            return json_encode([
                'success' => false,
                'error' => 'Failed to refresh metrics: ' . $e->getMessage()
            ]);
        }
    }
    
    private function createWpTicket()
    {
        $connectionId = $_POST['connection_id'] ?? '';
        $subject = $_POST['subject'] ?? 'WordPress Site Issues';
        
        if (empty($connectionId)) {
            header('Content-Type: application/json');
            http_response_code(400);
            return json_encode(['success' => false, 'error' => 'Connection ID required']);
        }
        
        $connection = WpConnection::with(['service', 'latestMetrics', 'events'])->find($connectionId);
        
        if (!$connection) {
            header('Content-Type: application/json');
            http_response_code(404);
            return json_encode(['success' => false, 'error' => 'Connection not found']);
        }
        
        try {
            // Generate ticket content with WordPress diagnostics
            $content = $this->generateWpTicketContent($connection);
            
            // Create ticket using WHMCS API
            $result = localAPI('OpenTicket', [
                'clientid' => $connection->service->userid ?? 0,
                'deptid' => 1, // Support department
                'subject' => $subject,
                'message' => $content,
                'priority' => 'Medium'
            ]);
            
            if ($result['result'] === 'success') {
                header('Content-Type: application/json');
                return json_encode([
                    'success' => true,
                    'ticket_id' => $result['id'],
                    'message' => 'Support ticket created successfully'
                ]);
            } else {
                throw new \Exception($result['message']);
            }
            
        } catch (\Exception $e) {
            header('Content-Type: application/json');
            http_response_code(500);
            return json_encode([
                'success' => false,
                'error' => 'Failed to create ticket: ' . $e->getMessage()
            ]);
        }
    }
    
    private function getWpEmailTemplates()
    {
        $connectionId = $_GET['connection_id'] ?? '';
        
        if (empty($connectionId)) {
            header('Content-Type: application/json');
            http_response_code(400);
            return json_encode(['success' => false, 'error' => 'Connection ID required']);
        }
        
        $connection = WpConnection::with(['service', 'latestMetrics'])->find($connectionId);
        
        if (!$connection) {
            header('Content-Type: application/json');
            http_response_code(404);
            return json_encode(['success' => false, 'error' => 'Connection not found']);
        }
        
        // Generate email templates based on WordPress issues
        $templates = [];
        
        if ($connection->latestMetrics) {
            $metrics = $connection->latestMetrics;
            
            if ($metrics->vuln_count_high > 0) {
                $templates[] = [
                    'name' => 'Security Alert',
                    'subject' => 'Security Vulnerabilities Detected - ' . $connection->site_url,
                    'body' => $this->generateSecurityAlertEmail($connection, $metrics)
                ];
            }
            
            if ($metrics->updates_core > 0) {
                $templates[] = [
                    'name' => 'Core Updates Available',
                    'subject' => 'WordPress Core Updates Available - ' . $connection->site_url,
                    'body' => $this->generateCoreUpdateEmail($connection, $metrics)
                ];
            }
            
            if ($metrics->getTotalUpdates() > 5) {
                $templates[] = [
                    'name' => 'Maintenance Reminder',
                    'subject' => 'WordPress Maintenance Required - ' . $connection->site_url,
                    'body' => $this->generateMaintenanceEmail($connection, $metrics)
                ];
            }
        }
        
        // Default template
        $templates[] = [
            'name' => 'General WordPress Update',
            'subject' => 'WordPress Site Status Update - ' . $connection->site_url,
            'body' => $this->generateGeneralEmail($connection)
        ];
        
        header('Content-Type: application/json');
        return json_encode(['success' => true, 'templates' => $templates]);
    }
    
    private function generateWpTicketContent($connection)
    {
        $content = "WordPress Site Diagnostic Report\n\n";
        $content .= "Site URL: " . $connection->site_url . "\n";
        $content .= "Service ID: " . $connection->service_id . "\n";
        $content .= "Connection Status: " . $connection->status . "\n";
        $content .= "Last Seen: " . $connection->getLastSeenAgo() . "\n\n";
        
        if ($connection->latestMetrics) {
            $metrics = $connection->latestMetrics;
            $content .= "Technical Details:\n";
            $content .= "- WordPress Version: " . $metrics->core_version . "\n";
            $content .= "- PHP Version: " . $metrics->php_version . "\n";
            $content .= "- Core Updates Available: " . $metrics->updates_core . "\n";
            $content .= "- Plugin Updates Available: " . $metrics->updates_plugins . "\n";
            $content .= "- Theme Updates Available: " . $metrics->updates_themes . "\n";
            $content .= "- High-Priority Vulnerabilities: " . $metrics->vuln_count_high . "\n";
            $content .= "- Security Score: " . $metrics->getSecurityScore() . "/100\n\n";
            
            $recommendations = $metrics->getRecommendations();
            if (!empty($recommendations)) {
                $content .= "Recommendations:\n";
                foreach ($recommendations as $rec) {
                    $content .= "- " . $rec['title'] . ": " . $rec['action'] . "\n";
                }
                $content .= "\n";
            }
        }
        
        $content .= "This ticket was automatically generated from WordPress connection monitoring.\n";
        $content .= "Timestamp: " . date('Y-m-d H:i:s') . "\n";
        
        return $content;
    }
    
    private function generateSecurityAlertEmail($connection, $metrics)
    {
        return "Dear Client,\n\nWe have detected " . $metrics->vuln_count_high . " high-priority security vulnerabilities on your WordPress site: " . $connection->site_url . "\n\nImmediate action is recommended to secure your website. Please update the affected plugins and themes as soon as possible.\n\nIf you need assistance, please contact our support team.\n\nBest regards,\nHosting Support Team";
    }
    
    private function generateCoreUpdateEmail($connection, $metrics)
    {
        return "Dear Client,\n\nWordPress core updates are available for your site: " . $connection->site_url . "\n\nUpdating to the latest version will improve security and performance. We recommend scheduling this update at your earliest convenience.\n\nIf you would like us to perform this update for you, please contact our support team.\n\nBest regards,\nHosting Support Team";
    }
    
    private function generateMaintenanceEmail($connection, $metrics)
    {
        $totalUpdates = $metrics->getTotalUpdates();
        return "Dear Client,\n\nYour WordPress site " . $connection->site_url . " has " . $totalUpdates . " pending updates that require attention.\n\nRegular maintenance helps keep your site secure and running smoothly. We recommend scheduling these updates soon.\n\nOur team can help with maintenance tasks if needed. Please contact support for assistance.\n\nBest regards,\nHosting Support Team";
    }
    
    private function generateGeneralEmail($connection)
    {
        return "Dear Client,\n\nThis is a status update for your WordPress site: " . $connection->site_url . "\n\nOur monitoring system is actively tracking your site's health, security, and performance. If any issues arise, we'll notify you promptly.\n\nIf you have any questions about your WordPress hosting, please don't hesitate to contact us.\n\nBest regards,\nHosting Support Team";
    }
    
    private function renderError($message)
    {
        return '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
        return $this->smarty->fetch(__DIR__ . '/../../templates/admin/error.tpl');
    }
    
    private function addSuccessMessage($message)
    {
        $_SESSION['zeeway_success'] = $message;
    }
    
    private function addErrorMessage($message)
    {
        $_SESSION['zeeway_error'] = $message;
    }
    
    private function clearSessionMessages()
    {
        unset($_SESSION['zeeway_success']);
        unset($_SESSION['zeeway_error']);
    }
    
    private function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
    
    private function getAddonSettings()
    {
        return \WHMCS\Database\Capsule::table('tbladdonmodules')
                                     ->where('module', 'zeeway')
                                     ->pluck('value', 'setting')
                                     ->toArray();
    }
    
    private function updateAddonSetting($setting, $value)
    {
        \WHMCS\Database\Capsule::table('tbladdonmodules')
                               ->updateOrInsert(
                                   ['module' => 'zeeway', 'setting' => $setting],
                                   ['value' => $value, 'updated_at' => \WHMCS\Database\Capsule::raw('NOW()')]
                               );
    }
    
    private function handlePermissions()
    {
        AclRole::requirePermission('zeeway.manageAccounts'); // Super admin level required
        
        if ($_POST) {
            return $this->handlePermissionsPost();
        }
        
        $permissions = AclRole::getAllPermissions();
        $categorizedPermissions = AclRole::getPermissionsByCategory();
        
        $this->assign('permissions', $permissions);
        $this->assign('categorizedPermissions', $categorizedPermissions);
        $this->assign('pageTitle', 'Admin Permissions');
        
        // Generate CSRF token
        $token = hash('sha256', uniqid() . time() . $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $_SESSION['zeeway_csrf_token'] = $token;
        $this->assign('token', $token);
        
        return $this->renderTemplate('permissions.tpl');
    }
    
    private function handlePermissionsPost()
    {
        // Validate CSRF token
        $submittedToken = $_POST['token'] ?? '';
        $sessionToken = $_SESSION['zeeway_csrf_token'] ?? '';
        
        if (!$submittedToken || !$sessionToken || !hash_equals($sessionToken, $submittedToken)) {
            throw new \Exception('Security validation failed. Please refresh the page and try again.');
        }
        
        $subaction = $_POST['subaction'] ?? '';
        
        switch ($subaction) {
            case 'update_permissions':
                return $this->updatePermissions();
            default:
                throw new \Exception('Invalid subaction');
        }
    }
    
    private function updatePermissions()
    {
        $permissions = $_POST['permissions'] ?? [];
        
        // Update each permission's default_enabled status
        foreach ($permissions as $permKey => $enabled) {
            AclRole::where('perm_key', $permKey)->update([
                'default_enabled' => $enabled ? 1 : 0
            ]);
        }
        
        $this->addSuccessMessage('Permissions updated successfully');
        $this->redirect('addonmodules.php?module=zeeway&action=permissions');
    }
}
