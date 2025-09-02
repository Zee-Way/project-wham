<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;

class WpEvents extends AbstractModel
{
    protected static $table = 'mod_zw_wp_events';
    
    protected $fillable = [
        'connection_id',
        'event_type',
        'severity',
        'payload_json',
        'created_at'
    ];
    
    const SEVERITY_INFO = 'info';
    const SEVERITY_WARN = 'warn';
    const SEVERITY_HIGH = 'high';
    
    // Event types
    const EVENT_CONNECTION_ESTABLISHED = 'connection_established';
    const EVENT_CONNECTION_LOST = 'connection_lost';
    const EVENT_METRICS_UPDATED = 'metrics_updated';
    const EVENT_SECURITY_ALERT = 'security_alert';
    const EVENT_UPDATE_AVAILABLE = 'update_available';
    const EVENT_VULNERABILITY_DETECTED = 'vulnerability_detected';
    const EVENT_TLS_EXPIRING = 'tls_expiring';
    const EVENT_CRON_FAILURE = 'cron_failure';
    
    public function connection()
    {
        return $this->belongsTo('ZeeWay\Models\WpConnection', 'connection_id');
    }
    
    public function getPayload()
    {
        return json_decode($this->payload_json, true) ?? [];
    }
    
    public function setPayload($data)
    {
        $this->payload_json = json_encode($data);
        return $this;
    }
    
    public static function logEvent($connectionId, $eventType, $severity = self::SEVERITY_INFO, $payload = [])
    {
        return static::create([
            'connection_id' => $connectionId,
            'event_type' => $eventType,
            'severity' => $severity,
            'payload_json' => json_encode($payload),
            'created_at' => now()
        ]);
    }
    
    public static function logConnectionEstablished($connectionId, $siteUrl)
    {
        return static::logEvent($connectionId, self::EVENT_CONNECTION_ESTABLISHED, self::SEVERITY_INFO, [
            'site_url' => $siteUrl,
            'message' => 'WordPress connection established successfully'
        ]);
    }
    
    public static function logConnectionLost($connectionId, $reason = null)
    {
        return static::logEvent($connectionId, self::EVENT_CONNECTION_LOST, self::SEVERITY_WARN, [
            'reason' => $reason ?: 'Connection authentication failed',
            'message' => 'WordPress connection lost - requires re-authentication'
        ]);
    }
    
    public static function logSecurityAlert($connectionId, $alertType, $details = [])
    {
        return static::logEvent($connectionId, self::EVENT_SECURITY_ALERT, self::SEVERITY_HIGH, [
            'alert_type' => $alertType,
            'details' => $details,
            'message' => 'Security alert: ' . $alertType
        ]);
    }
    
    public static function logVulnerabilityDetected($connectionId, $vulnerabilities)
    {
        return static::logEvent($connectionId, self::EVENT_VULNERABILITY_DETECTED, self::SEVERITY_HIGH, [
            'vulnerability_count' => count($vulnerabilities),
            'vulnerabilities' => $vulnerabilities,
            'message' => count($vulnerabilities) . ' vulnerabilities detected'
        ]);
    }
    
    public static function logUpdateAvailable($connectionId, $updateType, $count)
    {
        $severity = $updateType === 'core' ? self::SEVERITY_WARN : self::SEVERITY_INFO;
        
        return static::logEvent($connectionId, self::EVENT_UPDATE_AVAILABLE, $severity, [
            'update_type' => $updateType,
            'count' => $count,
            'message' => $count . ' ' . $updateType . ' update(s) available'
        ]);
    }
    
    public static function logTlsExpiring($connectionId, $daysLeft)
    {
        $severity = $daysLeft < 7 ? self::SEVERITY_HIGH : self::SEVERITY_WARN;
        
        return static::logEvent($connectionId, self::EVENT_TLS_EXPIRING, $severity, [
            'days_left' => $daysLeft,
            'message' => 'SSL certificate expires in ' . $daysLeft . ' days'
        ]);
    }
    
    public static function logCronFailure($connectionId, $lastRun)
    {
        return static::logEvent($connectionId, self::EVENT_CRON_FAILURE, self::SEVERITY_WARN, [
            'last_run' => $lastRun,
            'message' => 'WordPress cron has not run recently'
        ]);
    }
    
    public static function getRecentEvents($connectionId, $limit = 10)
    {
        return static::where('connection_id', $connectionId)
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }
    
    public static function getEventsByType($connectionId, $eventType, $limit = 10)
    {
        return static::where('connection_id', $connectionId)
                    ->where('event_type', $eventType)
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }
    
    public static function getSecurityEvents($connectionId, $limit = 10)
    {
        return static::where('connection_id', $connectionId)
                    ->where('severity', self::SEVERITY_HIGH)
                    ->orderBy('created_at', 'desc')
                    ->limit($limit)
                    ->get();
    }
    
    public function getFormattedMessage()
    {
        $payload = $this->getPayload();
        return $payload['message'] ?? 'WordPress event logged';
    }
    
    public function getSeverityBadgeClass()
    {
        switch ($this->severity) {
            case self::SEVERITY_HIGH:
                return 'badge-danger';
            case self::SEVERITY_WARN:
                return 'badge-warning';
            case self::SEVERITY_INFO:
            default:
                return 'badge-info';
        }
    }
    
    public function getEventIcon()
    {
        switch ($this->event_type) {
            case self::EVENT_CONNECTION_ESTABLISHED:
                return 'fa-link';
            case self::EVENT_CONNECTION_LOST:
                return 'fa-unlink';
            case self::EVENT_SECURITY_ALERT:
            case self::EVENT_VULNERABILITY_DETECTED:
                return 'fa-shield-alt';
            case self::EVENT_UPDATE_AVAILABLE:
                return 'fa-download';
            case self::EVENT_TLS_EXPIRING:
                return 'fa-certificate';
            case self::EVENT_CRON_FAILURE:
                return 'fa-clock';
            default:
                return 'fa-info-circle';
        }
    }
    
    public static function cleanup($connectionId, $daysToKeep = 30)
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysToKeep} days"));
        
        return static::where('connection_id', $connectionId)
                    ->where('created_at', '<', $cutoffDate)
                    ->delete();
    }
}