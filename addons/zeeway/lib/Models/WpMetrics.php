<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class WpMetrics extends AbstractModel
{
    protected static $table = 'mod_zw_wp_metrics';
    
    protected $fillable = [
        'connection_id',
        'core_version',
        'php_version',
        'updates_core',
        'updates_plugins',
        'updates_themes',
        'vuln_count_high',
        'cron_last_run_at',
        'search_visible',
        'cache_detected',
        'xmlrpc_enabled',
        'tls_days_left',
        'last_check_at'
    ];
    
    public function connection()
    {
        return $this->belongsTo('ZeeWay\Models\WpConnection', 'connection_id');
    }
    
    public static function updateMetrics($connectionId, $metrics)
    {
        return static::updateOrCreate(
            ['connection_id' => $connectionId],
            array_merge($metrics, ['last_check_at' => now()])
        );
    }
    
    public function hasSecurityIssues()
    {
        return $this->vuln_count_high > 0 || 
               $this->updates_core > 0 || 
               $this->xmlrpc_enabled == 1 ||
               $this->tls_days_left < 30;
    }
    
    public function getSecurityScore()
    {
        $score = 100;
        
        // Deduct points for security issues
        if ($this->vuln_count_high > 0) {
            $score -= min(50, $this->vuln_count_high * 10);
        }
        
        if ($this->updates_core > 0) {
            $score -= 20;
        }
        
        if ($this->xmlrpc_enabled == 1) {
            $score -= 15;
        }
        
        if ($this->tls_days_left < 30) {
            $score -= 25;
        }
        
        if ($this->search_visible == 1) {
            $score -= 10;
        }
        
        return max(0, $score);
    }
    
    public function getHealthStatus()
    {
        $score = $this->getSecurityScore();
        
        if ($score >= 80) {
            return 'healthy';
        } elseif ($score >= 60) {
            return 'warning';
        } else {
            return 'critical';
        }
    }
    
    public function getTotalUpdates()
    {
        return $this->updates_core + $this->updates_plugins + $this->updates_themes;
    }
    
    public function isCoreOutdated()
    {
        if (!$this->core_version) {
            return false;
        }
        
        // Compare with known current WP version (in real implementation, fetch from WP API)
        $currentVersion = '6.4.2'; // This would be fetched dynamically
        return version_compare($this->core_version, $currentVersion, '<');
    }
    
    public function isPhpOutdated()
    {
        if (!$this->php_version) {
            return false;
        }
        
        $phpVersion = floatval($this->php_version);
        return $phpVersion < 8.0; // PHP versions below 8.0 are considered outdated
    }
    
    public function isCronOverdue()
    {
        if (!$this->cron_last_run_at) {
            return true;
        }
        
        $lastRun = new \DateTime($this->cron_last_run_at);
        $now = new \DateTime();
        $hoursSince = $now->diff($lastRun)->h + ($now->diff($lastRun)->days * 24);
        
        return $hoursSince > 24; // Cron should run at least daily
    }
    
    public function getTlsStatus()
    {
        if ($this->tls_days_left === null) {
            return ['status' => 'unknown', 'message' => 'TLS status unknown'];
        }
        
        if ($this->tls_days_left < 7) {
            return ['status' => 'critical', 'message' => 'SSL certificate expires in ' . $this->tls_days_left . ' days'];
        } elseif ($this->tls_days_left < 30) {
            return ['status' => 'warning', 'message' => 'SSL certificate expires in ' . $this->tls_days_left . ' days'];
        } else {
            return ['status' => 'good', 'message' => 'SSL certificate valid for ' . $this->tls_days_left . ' days'];
        }
    }
    
    public function getRecommendations()
    {
        $recommendations = [];
        
        if ($this->updates_core > 0) {
            $recommendations[] = [
                'type' => 'security',
                'priority' => 'high',
                'title' => 'WordPress Core Updates Available',
                'message' => $this->updates_core . ' core update(s) available',
                'action' => 'Update WordPress core to the latest version'
            ];
        }
        
        if ($this->vuln_count_high > 0) {
            $recommendations[] = [
                'type' => 'security',
                'priority' => 'critical',
                'title' => 'High Severity Vulnerabilities',
                'message' => $this->vuln_count_high . ' high-severity vulnerabilities detected',
                'action' => 'Update affected plugins/themes immediately'
            ];
        }
        
        if ($this->xmlrpc_enabled == 1) {
            $recommendations[] = [
                'type' => 'security',
                'priority' => 'medium',
                'title' => 'XML-RPC Enabled',
                'message' => 'XML-RPC is enabled and can be a security risk',
                'action' => 'Consider disabling XML-RPC if not needed'
            ];
        }
        
        if ($this->isPhpOutdated()) {
            $recommendations[] = [
                'type' => 'performance',
                'priority' => 'medium',
                'title' => 'Outdated PHP Version',
                'message' => 'PHP ' . $this->php_version . ' is outdated',
                'action' => 'Upgrade to PHP 8.0 or higher for better performance and security'
            ];
        }
        
        if ($this->cache_detected == 0) {
            $recommendations[] = [
                'type' => 'performance',
                'priority' => 'low',
                'title' => 'No Caching Detected',
                'message' => 'No caching plugin detected',
                'action' => 'Install a caching plugin to improve site speed'
            ];
        }
        
        if ($this->isCronOverdue()) {
            $recommendations[] = [
                'type' => 'maintenance',
                'priority' => 'medium',
                'title' => 'WordPress Cron Issues',
                'message' => 'WordPress cron hasn\'t run recently',
                'action' => 'Check and fix WordPress cron functionality'
            ];
        }
        
        return $recommendations;
    }
    
    public static function getStatsForConnection($connectionId)
    {
        $metrics = static::where('connection_id', $connectionId)
                        ->orderBy('last_check_at', 'desc')
                        ->first();
        
        if (!$metrics) {
            return null;
        }
        
        return [
            'health_status' => $metrics->getHealthStatus(),
            'security_score' => $metrics->getSecurityScore(),
            'total_updates' => $metrics->getTotalUpdates(),
            'vulnerabilities' => $metrics->vuln_count_high,
            'tls_status' => $metrics->getTlsStatus(),
            'recommendations' => $metrics->getRecommendations()
        ];
    }
}