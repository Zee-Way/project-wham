<?php

namespace ZeeWay\Models;

use ZeeWay\Models\AbstractModel;
use WHMCS\Database\Capsule;

class SsoToken extends AbstractModel
{
    protected static $table = 'mod_zw_sso_tokens';
    
    protected $fillable = [
        'service_id',
        'order_id',
        'token_hash',
        'generated_by',
        'admin_id',
        'client_id',
        'expires_at',
        'used_at',
        'revoked_at'
    ];
    
    protected $dates = [
        'expires_at',
        'used_at',
        'revoked_at',
        'created_at',
        'updated_at'
    ];
    
    const GENERATED_BY_CLIENT = 'client';
    const GENERATED_BY_ADMIN = 'admin';
    
    /**
     * Create a new SSO token
     */
    public static function createToken($serviceId, $orderId, $tokenHash, $generatedBy, $clientId, $adminId = null, $expiresAt = null)
    {
        if (!$expiresAt) {
            $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour default
        }
        
        return static::create([
            'service_id' => $serviceId,
            'order_id' => $orderId,
            'token_hash' => $tokenHash,
            'generated_by' => $generatedBy,
            'admin_id' => $adminId,
            'client_id' => $clientId,
            'expires_at' => $expiresAt
        ]);
    }
    
    /**
     * Find token by hash
     */
    public static function findByHash($tokenHash)
    {
        return static::where('token_hash', $tokenHash)->first();
    }
    
    /**
     * Check if token is valid (not expired, not used, not revoked)
     */
    public function isValid()
    {
        $now = date('Y-m-d H:i:s');
        
        return !$this->used_at && 
               !$this->revoked_at && 
               $this->expires_at > $now;
    }
    
    /**
     * Mark token as used
     */
    public function markAsUsed()
    {
        $this->used_at = date('Y-m-d H:i:s');
        $this->save();
    }
    
    /**
     * Revoke token
     */
    public function revoke()
    {
        $this->revoked_at = date('Y-m-d H:i:s');
        $this->save();
    }
    
    /**
     * Clean up expired tokens (called by cron)
     */
    public static function cleanupExpiredTokens()
    {
        $now = date('Y-m-d H:i:s');
        
        return Capsule::table(static::$table)
            ->where('expires_at', '<', $now)
            ->delete();
    }
    
    /**
     * Get tokens for audit report
     */
    public static function getAuditReport($days = 30)
    {
        $since = date('Y-m-d H:i:s', time() - ($days * 24 * 3600));
        
        return Capsule::table(static::$table . ' as sso')
            ->leftJoin('tblhosting as h', 'sso.service_id', '=', 'h.id')
            ->leftJoin('tblclients as c', 'sso.client_id', '=', 'c.id')
            ->leftJoin('tbladmins as a', 'sso.admin_id', '=', 'a.id')
            ->select([
                'sso.*',
                'h.domain',
                'c.firstname',
                'c.lastname',
                'c.email',
                'a.username as admin_username'
            ])
            ->where('sso.created_at', '>=', $since)
            ->orderBy('sso.created_at', 'desc')
            ->get();
    }
    
    /**
     * Get active tokens count for service
     */
    public static function getActiveTokensForService($serviceId)
    {
        $now = date('Y-m-d H:i:s');
        
        return static::where('service_id', $serviceId)
            ->where('expires_at', '>', $now)
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->count();
    }
}
