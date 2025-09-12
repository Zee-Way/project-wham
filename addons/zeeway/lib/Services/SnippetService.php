<?php

namespace ZeeWay\Services;

use ZeeWay\Models\Snippet;

class SnippetService
{
    public function renderSnippet($snippetSlug, $serviceId = null, $customTokens = [])
    {
        $snippet = Snippet::where('slug', $snippetSlug)
                         ->where('enabled', 1)
                         ->first();
        
        if (!$snippet) {
            throw new \Exception('Snippet not found or disabled: ' . $snippetSlug);
        }
        
        $tokens = $customTokens;
        
        // If service ID provided, resolve service-specific tokens
        if ($serviceId) {
            $serviceTokens = $snippet->resolveTokensForService($serviceId);
            $tokens = array_merge($serviceTokens, $tokens);
        }
        
        // Track snippet usage for analytics
        $this->trackSnippetUsage($snippet->id, $serviceId);
        
        return $snippet->render($tokens);
    }
    
    public function injectSnippetToolbar()
    {
        // This would be called from the admin ticket view hook
        $snippets = Snippet::getEnabled();
        
        if ($snippets->isEmpty()) {
            return '';
        }
        
        $toolbar = '<div id="zeeway-snippets-toolbar" style="margin: 10px 0; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">';
        $toolbar .= '<strong>Quick Snippets:</strong> ';
        
        foreach ($snippets as $snippet) {
            $toolbar .= '<button type="button" class="btn btn-sm btn-default zeeway-snippet-btn" ';
            $toolbar .= 'data-snippet-slug="' . htmlspecialchars($snippet->slug) . '" ';
            $toolbar .= 'data-snippet-label="' . htmlspecialchars($snippet->label) . '">';
            $toolbar .= htmlspecialchars($snippet->label);
            $toolbar .= '</button> ';
        }
        
        $toolbar .= '</div>';
        
        // Add modal for snippet preview
        $toolbar .= $this->getSnippetModal();
        
        return $toolbar;
    }
    
    private function getSnippetModal()
    {
        $modal = '
        <div id="zeeway-snippet-modal" class="modal fade" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Preview Snippet</h4>
                    </div>
                    <div class="modal-body">
                        <div id="zeeway-snippet-service-select" style="margin-bottom: 15px;">
                            <label>Select Service (optional):</label>
                            <select id="zeeway-service-selector" class="form-control">
                                <option value="">Generic snippet (no service tokens)</option>
                            </select>
                        </div>
                        <div id="zeeway-snippet-preview" style="background: #f5f5f5; padding: 10px; border: 1px solid #ddd; min-height: 100px;">
                            Loading preview...
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="button" id="zeeway-insert-snippet" class="btn btn-primary">Insert Snippet</button>
                    </div>
                </div>
            </div>
        </div>';
        
        return $modal;
    }
    
    public function getSnippetPreviewAjax($snippetSlug, $serviceId = null)
    {
        try {
            $content = $this->renderSnippet($snippetSlug, $serviceId);
            
            return [
                'success' => true,
                'content' => $content,
                'html' => nl2br(htmlspecialchars($content))
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function getAvailableServices()
    {
        // Get active hosting services for snippet token resolution
        return \WHMCS\Database\Capsule::table('tblhosting as h')
                                     ->join('tblclients as c', 'h.userid', '=', 'c.id')
                                     ->where('h.domainstatus', 'Active')
                                     ->select('h.id', 'h.domain', 'c.firstname', 'c.lastname')
                                     ->orderBy('h.domain')
                                     ->limit(100)
                                     ->get();
    }
    
    public function createDefaultSnippets()
    {
        $defaultSnippets = [
            [
                'slug' => 'welcome',
                'label' => 'Welcome Message',
                'template_markdown' => "Hello {client_name},\n\nThank you for contacting us regarding your WordPress hosting service.\n\nService: {plan_name}\nDomain: {domain}\nService ID: {service_id}\n\nHow can we assist you today?"
            ],
            [
                'slug' => 'login_details',
                'label' => 'Panel Login Details',
                'template_markdown' => "Hi {client_name},\n\nHere are your hosting panel login details:\n\nPanel URL: {panel_login_link}\nDomain: {domain}\nNameservers: {nameservers}\n\nIf you need any assistance accessing your panel, please let us know."
            ],
            [
                'slug' => 'backup_status',
                'label' => 'Backup Status Info',
                'template_markdown' => "Hi {client_name},\n\nRegarding your backup status for {domain}:\n\nBackup Status: {backup_status}\nService: {plan_name} (ID: {service_id})\n\nIf you need to enable backup protection, please let us know and we can help you set it up."
            ],
            [
                'slug' => 'renewal_reminder',
                'label' => 'Renewal Reminder',
                'template_markdown' => "Hi {client_name},\n\nThis is a friendly reminder about your WordPress hosting service renewal:\n\nService: {plan_name}\nDomain: {domain}\nNext Renewal Date: {renewal_date}\n\nPlease ensure your payment details are up to date to avoid any service interruptions."
            ],
            [
                'slug' => 'troubleshooting_steps',
                'label' => 'Basic Troubleshooting',
                'template_markdown' => "Hi {client_name},\n\nHere are some basic troubleshooting steps for your WordPress site ({domain}):\n\n1. Clear your browser cache and cookies\n2. Try accessing your site from a different browser or device\n3. Check if the issue persists in an incognito/private browsing window\n4. Access your WordPress admin panel: {panel_login_link}\n\nIf these steps don't resolve the issue, please provide more details about the problem you're experiencing."
            ],
            [
                'slug' => 'wordpress-update-notice',
                'label' => 'WordPress Update Notice',
                'category' => 'wordpress',
                'tokens' => 'wp_site_url,wp_core_version,wp_updates_core,wp_updates_plugins,wp_updates_themes,wp_security_score,wp_vulnerabilities,wp_last_seen',
                'template_markdown' => "Hello {client_firstname},\n\nWe have detected that your WordPress site **{wp_site_url}** has pending updates:\n\n{if wp_updates_core > 0}- WordPress Core: {wp_updates_core} update(s) available\n{/if}{if wp_updates_plugins > 0}- Plugins: {wp_updates_plugins} update(s) available\n{/if}{if wp_updates_themes > 0}- Themes: {wp_updates_themes} update(s) available\n{/if}\n\nCurrent WordPress version: {wp_core_version}\nSecurity Score: {wp_security_score}/100\n{if wp_vulnerabilities > 0}**Security Alert:** {wp_vulnerabilities} vulnerability(ies) detected that require immediate attention.\n{/if}\n\nWe recommend updating your WordPress installation to maintain security and performance.\n\nBest regards,\nSupport Team"
            ],
            [
                'slug' => 'wordpress-security-alert',
                'label' => 'WordPress Security Alert',
                'category' => 'wordpress',
                'tokens' => 'wp_site_url,wp_vulnerabilities,wp_security_score,wp_core_version,wp_last_seen,service_id',
                'template_markdown' => "URGENT: Security Alert for {wp_site_url}\n\nDear {client_firstname},\n\nWe have detected **{wp_vulnerabilities} security vulnerability(ies)** on your WordPress site {wp_site_url}.\n\nSite Information:\n- WordPress Version: {wp_core_version}\n- Security Score: {wp_security_score}/100\n- Service ID: #{service_id}\n- Last Checked: {wp_last_seen}\n\n**Immediate Action Required:**\nPlease update your WordPress installation, plugins, and themes as soon as possible to address these security concerns.\n\nIf you need assistance with updates, please reply to this ticket and our team will help you secure your website.\n\nBest regards,\nSecurity Team"
            ],
            [
                'slug' => 'wordpress-maintenance',
                'label' => 'WordPress Maintenance Report',
                'category' => 'wordpress',
                'tokens' => 'wp_site_url,wp_core_version,wp_security_score,wp_cache_detected,wp_backup_status,service_domain',
                'template_markdown' => "WordPress Maintenance Report: {wp_site_url}\n\nHello {client_firstname},\n\nWe have completed a health check on your WordPress site **{service_domain}**.\n\nCurrent Status:\n- WordPress Version: {wp_core_version}\n- Security Score: {wp_security_score}/100\n- Caching: {if wp_cache_detected}Enabled{else}Not Detected{/if}\n- Backup Status: {wp_backup_status}\n\nYour site is {if wp_security_score >= 80}in good health{elseif wp_security_score >= 60}showing some areas for improvement{else}requiring immediate attention{/if}.\n\n{if wp_security_score < 80}We recommend scheduling maintenance to improve your site's security and performance.{/if}\n\nIf you have any questions about your WordPress hosting, please don't hesitate to contact us.\n\nBest regards,\nSupport Team"
            ]
        ];
        
        foreach ($defaultSnippets as $snippetData) {
            Snippet::firstOrCreate(
                ['slug' => $snippetData['slug']],
                $snippetData
            );
        }
    }
    
    public function validateSnippetTemplate($template)
    {
        $availableTokens = Snippet::getAvailableTokens();
        $errors = [];
        $warnings = [];
        
        // Find all tokens in the template
        preg_match_all('/\{([^}]+)\}/', $template, $matches);
        $usedTokens = $matches[1];
        
        foreach ($usedTokens as $token) {
            if (!isset($availableTokens[$token])) {
                $errors[] = "Unknown token: {" . $token . "}";
            }
        }
        
        // Check for common mistakes
        if (strpos($template, '{{') !== false) {
            $warnings[] = "Double braces detected - tokens should use single braces like {token}";
        }
        
        if (empty($usedTokens)) {
            $warnings[] = "No tokens found in template - consider using dynamic tokens for personalization";
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'tokens_found' => array_unique($usedTokens)
        ];
    }
    
    public function exportSnippets()
    {
        $snippets = Snippet::all();
        
        $export = [
            'export_date' => date('Y-m-d H:i:s'),
            'version' => '1.0',
            'snippets' => []
        ];
        
        foreach ($snippets as $snippet) {
            $export['snippets'][] = [
                'slug' => $snippet->slug,
                'label' => $snippet->label,
                'template_markdown' => $snippet->template_markdown,
                'enabled' => $snippet->enabled == 1
            ];
        }
        
        return json_encode($export, JSON_PRETTY_PRINT);
    }
    
    public function importSnippets($jsonData, $overwriteExisting = false)
    {
        $data = json_decode($jsonData, true);
        
        if (!$data || !isset($data['snippets'])) {
            throw new \Exception('Invalid snippet export format');
        }
        
        $imported = 0;
        $skipped = 0;
        $errors = [];
        
        foreach ($data['snippets'] as $snippetData) {
            try {
                $existing = Snippet::where('slug', $snippetData['slug'])->first();
                
                if ($existing && !$overwriteExisting) {
                    $skipped++;
                    continue;
                }
                
                Snippet::updateOrCreate(
                    ['slug' => $snippetData['slug']],
                    [
                        'label' => $snippetData['label'],
                        'template_markdown' => $snippetData['template_markdown'],
                        'enabled' => $snippetData['enabled'] ? 1 : 0
                    ]
                );
                
                $imported++;
            } catch (Exception $e) {
                $errors[] = "Failed to import snippet '{$snippetData['slug']}': " . $e->getMessage();
            }
        }
        
        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors
        ];
    }
    
    private function trackSnippetUsage($snippetId, $serviceId = null)
    {
        $adminId = $_SESSION['adminid'] ?? 0;
        $clientId = null;
        
        if ($serviceId) {
            $service = \WHMCS\Database\Capsule::table('tblhosting')->where('id', $serviceId)->first();
            $clientId = $service ? $service->userid : null;
        }
        
        // Log usage in WHMCS activity log for tracking
        $logMessage = 'ZeeWay Snippet Used: ID ' . $snippetId;
        if ($serviceId) {
            $logMessage .= ', Service ' . $serviceId;
        }
        
        logActivity($logMessage, $clientId, ['admin_id' => $adminId]);
    }
    
    public function getSnippetUsageAnalytics($days = 30)
    {
        $startDate = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        // Get usage data from activity log
        $usage = \WHMCS\Database\Capsule::table('tblactivitylog')
                                       ->where('description', 'like', 'ZeeWay Snippet Used: ID %')
                                       ->where('date', '>=', $startDate)
                                       ->get();
        
        $analytics = [];
        $totalUsage = 0;
        
        foreach ($usage as $log) {
            $totalUsage++;
            
            // Extract snippet ID from log message
            if (preg_match('/ID (\d+)/', $log->description, $matches)) {
                $snippetId = $matches[1];
                
                if (!isset($analytics[$snippetId])) {
                    $analytics[$snippetId] = [
                        'snippet_id' => $snippetId,
                        'usage_count' => 0,
                        'last_used' => null,
                        'unique_services' => [],
                        'unique_admins' => []
                    ];
                }
                
                $analytics[$snippetId]['usage_count']++;
                $analytics[$snippetId]['last_used'] = $log->date;
                
                // Track unique services and admins
                if (preg_match('/Service (\d+)/', $log->description, $serviceMatches)) {
                    $analytics[$snippetId]['unique_services'][] = $serviceMatches[1];
                }
                
                if ($log->adminid) {
                    $analytics[$snippetId]['unique_admins'][] = $log->adminid;
                }
            }
        }
        
        // Clean up unique arrays and get snippet details
        foreach ($analytics as $snippetId => &$data) {
            $data['unique_services'] = array_unique($data['unique_services']);
            $data['unique_admins'] = array_unique($data['unique_admins']);
            $data['service_count'] = count($data['unique_services']);
            $data['admin_count'] = count($data['unique_admins']);
            
            // Get snippet details
            $snippet = Snippet::find($snippetId);
            if ($snippet) {
                $data['snippet_slug'] = $snippet->slug;
                $data['snippet_label'] = $snippet->label;
                $data['snippet_category'] = $snippet->category ?? 'general';
            }
        }
        
        // Sort by usage count
        uasort($analytics, function($a, $b) {
            return $b['usage_count'] - $a['usage_count'];
        });
        
        return [
            'period_days' => $days,
            'total_usage' => $totalUsage,
            'unique_snippets' => count($analytics),
            'analytics' => array_values($analytics)
        ];
    }
    
    public function getSnippetsByCategory()
    {
        $snippets = Snippet::all();
        $categories = [];
        
        foreach ($snippets as $snippet) {
            $category = $snippet->category ?? 'general';
            
            if (!isset($categories[$category])) {
                $categories[$category] = [
                    'category' => $category,
                    'count' => 0,
                    'snippets' => []
                ];
            }
            
            $categories[$category]['count']++;
            $categories[$category]['snippets'][] = [
                'id' => $snippet->id,
                'slug' => $snippet->slug,
                'label' => $snippet->label,
                'enabled' => $snippet->enabled == 1
            ];
        }
        
        return $categories;
    }
    
    public function getPopularSnippets($limit = 10, $days = 30)
    {
        $analytics = $this->getSnippetUsageAnalytics($days);
        
        return array_slice($analytics['analytics'], 0, $limit);
    }
    
    public function generateUsageReport($days = 30)
    {
        $analytics = $this->getSnippetUsageAnalytics($days);
        $categories = $this->getSnippetsByCategory();
        
        return [
            'report_date' => date('Y-m-d H:i:s'),
            'period_days' => $days,
            'summary' => [
                'total_snippets' => Snippet::count(),
                'enabled_snippets' => Snippet::where('enabled', 1)->count(),
                'total_usage' => $analytics['total_usage'],
                'active_snippets' => $analytics['unique_snippets'],
                'categories' => count($categories)
            ],
            'top_snippets' => $this->getPopularSnippets(10, $days),
            'category_breakdown' => $categories,
            'usage_trend' => $this->getUsageTrend($days)
        ];
    }
    
    private function getUsageTrend($days = 30)
    {
        $trend = [];
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        
        for ($i = 0; $i < $days; $i++) {
            $date = date('Y-m-d', strtotime($startDate . " +{$i} days"));
            $nextDate = date('Y-m-d', strtotime($date . " +1 day"));
            
            $count = \WHMCS\Database\Capsule::table('tblactivitylog')
                                           ->where('description', 'like', 'ZeeWay Snippet Used: ID %')
                                           ->where('date', '>=', $date . ' 00:00:00')
                                           ->where('date', '<', $nextDate . ' 00:00:00')
                                           ->count();
            
            $trend[] = [
                'date' => $date,
                'usage_count' => $count
            ];
        }
        
        return $trend;
    }
}
