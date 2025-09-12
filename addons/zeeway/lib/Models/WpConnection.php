<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;
use ZeeWay\Models\AbstractModel;
use WHMCS\Security\Encryption;
use Exception;

class WpConnection extends AbstractModel
{
    protected static $table = 'mod_zw_wp_connections';
    
    protected $fillable = [
        'service_id',
        'site_url',
        'auth_type',
        'token_encrypted',
        'token_hint',
        'status',
        'last_seen_at'
    ];
    
    const AUTH_APP_PASS = 'app_pass';
    const AUTH_CONNECTOR = 'connector';
    
    const STATUS_CONNECTED = 'connected';
    const STATUS_NEEDS_AUTH = 'needs_auth';
    const STATUS_REVOKED = 'revoked';
    
    /**
     * Get all WordPress connections with related data for admin dashboard
     */
    public static function getAllForAdmin()
    {
        // Get all connections ordered by created_at desc
        $connections = Capsule::table(static::$table)
            ->orderBy('created_at', 'desc')
            ->get();
        
        $result = [];
        foreach ($connections as $connection) {
            $connectionArray = (array)$connection;
            
            // Get service information
            $service = Capsule::table('tblhosting')
                ->where('id', $connection->service_id)
                ->first();
            $connectionArray['service'] = $service ? (array)$service : null;
            
            // Get latest metrics
            $latestMetrics = Capsule::table('mod_zw_wp_metrics')
                ->where('connection_id', $connection->id)
                ->orderBy('last_check_at', 'desc')
                ->first();
            $connectionArray['latestMetrics'] = $latestMetrics ? (array)$latestMetrics : null;
            
            // Get recent events (last 10)
            $events = Capsule::table('mod_zw_wp_events')
                ->where('connection_id', $connection->id)
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
            $connectionArray['events'] = array_map(function($event) {
                return (array)$event;
            }, (array)$events);
            
            $result[] = $connectionArray;
        }
        
        return $result;
    }
    
    /**
     * Get count by status
     */
    public static function getCountByStatus($status)
    {
        return Capsule::table(static::$table)
            ->where('status', $status)
            ->count();
    }
    
    public function service()
    {
        return $this->belongsTo('WHMCS\Service\Service', 'service_id');
    }
    
    public function metrics()
    {
        return $this->hasMany('ZeeWay\Models\WpMetrics', 'connection_id');
    }
    
    public function events()
    {
        return $this->hasMany('ZeeWay\Models\WpEvents', 'connection_id');
    }
    
    public function latestMetrics()
    {
        return WpMetrics::where('connection_id', $this->id)
                      ->orderBy('last_check_at', 'desc')
                      ->first();
    }
    
    public static function findByService($serviceId)
    {
        return static::where('service_id', $serviceId)->first();
    }
    
    public function getDecryptedToken()
    {
        if (!$this->token_encrypted) {
            return null;
        }
        
        try {
            // Use WHMCS SafeStorage for secure token decryption
            return decrypt($this->token_encrypted);
        } catch (Exception $e) {
            logActivity('ZeeWay WP Token Decryption Failed: ' . $e->getMessage());
            return null;
        }
    }
    
    public function setEncryptedToken($token)
    {
        // Use WHMCS SafeStorage for secure token encryption
        $this->token_encrypted = encrypt($token);
        $this->token_hint = substr($token, 0, 4) . '...' . substr($token, -4);
        return $this;
    }
    
    public function isConnected()
    {
        return $this->status === self::STATUS_CONNECTED;
    }
    
    public function needsAuth()
    {
        return $this->status === self::STATUS_NEEDS_AUTH;
    }
    
    public function isRevoked()
    {
        return $this->status === self::STATUS_REVOKED;
    }
    
    public function markAsConnected()
    {
        $this->status = self::STATUS_CONNECTED;
        $this->last_seen_at = now();
        $this->save();
        return $this;
    }
    
    public function markAsNeedsAuth()
    {
        $this->status = self::STATUS_NEEDS_AUTH;
        $this->save();
        return $this;
    }
    
    public function markAsRevoked()
    {
        $this->status = self::STATUS_REVOKED;
        $this->save();
        return $this;
    }
    
    public function testConnection()
    {
        // Test the WordPress connection
        $token = $this->getDecryptedToken();
        if (!$token) {
            return false;
        }
        
        $url = rtrim($this->site_url, '/') . '/wp-json/wp/v2/users/me';
        
        $context = stream_context_create([
            'http' => [
                'header' => [
                    'Authorization: Basic ' . $token,
                    'User-Agent: ZeeWay-WHMCS/1.0'
                ],
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            $this->markAsNeedsAuth();
            return false;
        }
        
        $data = json_decode($response, true);
        if (isset($data['id'])) {
            $this->markAsConnected();
            return true;
        }
        
        $this->markAsNeedsAuth();
        return false;
    }
    
    public static function createConnection($serviceId, $siteUrl, $authType, $token)
    {
        $connection = new static([
            'service_id' => $serviceId,
            'site_url' => $siteUrl,
            'auth_type' => $authType,
            'status' => self::STATUS_NEEDS_AUTH
        ]);
        
        $connection->setEncryptedToken($token);
        $connection->save();
        
        // Test the connection immediately
        $connection->testConnection();
        
        return $connection;
    }
    
    public function disconnect()
    {
        $this->markAsRevoked();
        
        // Clear metrics and events
        WpMetrics::where('connection_id', $this->id)->delete();
        WpEvents::where('connection_id', $this->id)->delete();
        
        return true;
    }
    
    public function getConnectionAge()
    {
        $created = new \DateTime($this->created_at ?? now());
        $now = new \DateTime();
        return $now->diff($created)->days;
    }
    
    public function getLastSeenAgo()
    {
        if (!$this->last_seen_at) {
            return 'Never';
        }
        
        $lastSeen = new \DateTime($this->last_seen_at);
        $now = new \DateTime();
        $diff = $now->diff($lastSeen);
        
        if ($diff->days > 0) {
            return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
        } elseif ($diff->h > 0) {
            return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
        } elseif ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        } else {
            return 'Just now';
        }
    }
    
    /**
     * Get a connection with all related data for admin details view
     */
    public static function getWithDetailsForAdmin($connectionId)
    {
        if (empty($connectionId)) {
            return null;
        }
        
        // First get the connection
        $connection = static::find($connectionId);
        if (!$connection) {
            return null;
        }
        
        // Convert to array for template compatibility
        $connectionData = [
            'id' => $connection->id,
            'service_id' => $connection->service_id,
            'site_url' => $connection->site_url,
            'auth_type' => $connection->auth_type,
            'status' => $connection->status,
            'last_seen_at' => $connection->last_seen_at,
            'created_at' => $connection->created_at,
            'updated_at' => $connection->updated_at
        ];
        
        // Get service data
        $service = Capsule::table('tblhosting')
            ->where('id', $connection->service_id)
            ->first();
        if ($service) {
            $connectionData['service'] = [
                'domain' => $service->domain,
                'product_name' => $service->product ?? 'Unknown'
            ];
        }
        
        // Get latest metrics
        $latestMetrics = Capsule::table('mod_zw_wp_metrics')
            ->where('connection_id', $connectionId)
            ->orderBy('last_check_at', 'desc')
            ->first();
        if ($latestMetrics) {
            $connectionData['latest_metrics'] = (array)$latestMetrics;
        }
        
        // Get recent events
        $events = Capsule::table('mod_zw_wp_events')
            ->where('connection_id', $connectionId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        $connectionData['events'] = array_map(function($event) {
            return (array)$event;
        }, (array)$events);
        
        return $connectionData;
    }
}