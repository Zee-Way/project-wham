<?php

namespace ZeeWay\Models;

use ZeeWay\Database\Connection;

class WordPressConnection
{
    private $db;
    
    public function __construct()
    {
        $this->db = Connection::getInstance();
    }
    
    public function create($data)
    {
        $sql = "INSERT INTO mod_zw_wp_connections 
                (service_id, site_url, auth_type, username, auth_token, connection_status) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['service_id'],
            $data['site_url'],
            $data['auth_type'] ?? 'app_password',
            $data['username'] ?? null,
            isset($data['auth_token']) ? $this->encrypt($data['auth_token']) : null,
            'disconnected'
        ];
        
        $this->db->execute($sql, $params);
        return $this->db->lastInsertId();
    }
    
    public function getByServiceId($serviceId)
    {
        $sql = "SELECT * FROM mod_zw_wp_connections WHERE service_id = ?";
        $connection = $this->db->fetch($sql, [$serviceId]);
        
        if ($connection && $connection->auth_token) {
            $connection->auth_token = $this->decrypt($connection->auth_token);
        }
        
        return $connection;
    }
    
    public function getAll()
    {
        $sql = "SELECT * FROM mod_zw_wp_connections ORDER BY created_at DESC";
        return $this->db->fetchAll($sql);
    }
    
    public function getConnected()
    {
        $sql = "SELECT * FROM mod_zw_wp_connections 
                WHERE connection_status = 'connected' 
                ORDER BY last_seen DESC";
        
        return $this->db->fetchAll($sql);
    }
    
    public function update($id, $data)
    {
        $setParts = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            if ($key === 'auth_token') {
                $setParts[] = "auth_token = ?";
                $params[] = $this->encrypt($value);
            } elseif ($key === 'health_data' || $key === 'recommendations') {
                $setParts[] = "{$key} = ?";
                $params[] = is_array($value) ? json_encode($value) : $value;
            } else {
                $setParts[] = "{$key} = ?";
                $params[] = $value;
            }
        }
        
        $setParts[] = "updated_at = CURRENT_TIMESTAMP";
        $params[] = $id;
        
        $sql = "UPDATE mod_zw_wp_connections SET " . implode(', ', $setParts) . " WHERE id = ?";
        return $this->db->execute($sql, $params);
    }
    
    public function updateStatus($serviceId, $status, $lastSeen = null)
    {
        $sql = "UPDATE mod_zw_wp_connections 
                SET connection_status = ?, last_seen = ?, updated_at = CURRENT_TIMESTAMP
                WHERE service_id = ?";
        
        $params = [
            $status,
            $lastSeen ?: date('Y-m-d H:i:s'),
            $serviceId
        ];
        
        return $this->db->execute($sql, $params);
    }
    
    public function updateHealthData($serviceId, $healthData)
    {
        $sql = "UPDATE mod_zw_wp_connections 
                SET health_data = ?, 
                    security_score = ?, 
                    total_updates = ?, 
                    vulnerabilities = ?,
                    recommendations = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE service_id = ?";
        
        $params = [
            json_encode($healthData),
            $healthData['security_score'] ?? null,
            $healthData['total_updates'] ?? 0,
            $healthData['vulnerabilities'] ?? 0,
            isset($healthData['recommendations']) ? json_encode($healthData['recommendations']) : null,
            $serviceId
        ];
        
        return $this->db->execute($sql, $params);
    }
    
    public function delete($id)
    {
        $sql = "DELETE FROM mod_zw_wp_connections WHERE id = ?";
        return $this->db->execute($sql, [$id]);
    }
    
    public function testConnection($serviceId)
    {
        $connection = $this->getByServiceId($serviceId);
        if (!$connection) {
            return ['success' => false, 'error' => 'Connection not found'];
        }
        
        // Mock WordPress API test - in real implementation, this would make actual API calls
        $testResults = [
            'site_reachable' => true,
            'auth_valid' => true,
            'wp_version' => '6.3.1',
            'php_version' => '8.1.12',
            'plugins_count' => 15,
            'themes_count' => 3,
            'last_updated' => date('Y-m-d H:i:s')
        ];
        
        // Update connection status based on test
        $status = ($testResults['site_reachable'] && $testResults['auth_valid']) ? 'connected' : 'needs_auth';
        $this->updateStatus($serviceId, $status);
        
        return ['success' => true, 'data' => $testResults];
    }
    
    public function getHealthMetrics($serviceId)
    {
        $connection = $this->getByServiceId($serviceId);
        if (!$connection) {
            return null;
        }
        
        // Mock health metrics - in real implementation, fetch from WordPress API
        $healthMetrics = [
            'security_score' => rand(75, 95),
            'total_updates' => rand(0, 5),
            'core_updates' => rand(0, 1),
            'plugin_updates' => rand(0, 3),
            'theme_updates' => rand(0, 1),
            'vulnerabilities' => rand(0, 2),
            'ssl_status' => 'valid',
            'ssl_expires' => date('Y-m-d', strtotime('+60 days')),
            'last_backup' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'uptime_percentage' => 99.9,
            'performance_score' => rand(80, 95)
        ];
        
        // Generate recommendations based on metrics
        $recommendations = [];
        if ($healthMetrics['total_updates'] > 0) {
            $recommendations[] = [
                'priority' => 'medium',
                'title' => 'Updates Available',
                'message' => $healthMetrics['total_updates'] . ' updates are available',
                'action' => 'Update plugins and themes from WordPress dashboard'
            ];
        }
        
        if ($healthMetrics['vulnerabilities'] > 0) {
            $recommendations[] = [
                'priority' => 'high',
                'title' => 'Security Vulnerabilities',
                'message' => $healthMetrics['vulnerabilities'] . ' vulnerabilities detected',
                'action' => 'Update vulnerable plugins immediately'
            ];
        }
        
        $healthMetrics['recommendations'] = $recommendations;
        
        // Store updated health data
        $this->updateHealthData($serviceId, $healthMetrics);
        
        return $healthMetrics;
    }
    
    public function getStatistics()
    {
        $sql = "SELECT 
                    COUNT(*) as total_connections,
                    COUNT(CASE WHEN connection_status = 'connected' THEN 1 END) as connected,
                    COUNT(CASE WHEN connection_status = 'needs_auth' THEN 1 END) as needs_auth,
                    COUNT(CASE WHEN vulnerabilities > 0 THEN 1 END) as with_vulnerabilities,
                    COUNT(CASE WHEN total_updates > 0 THEN 1 END) as needs_updates,
                    AVG(security_score) as avg_security_score
                FROM mod_zw_wp_connections";
        
        return $this->db->fetch($sql);
    }
    
    private function encrypt($value)
    {
        return base64_encode($value . '|wp_zeeway_salt');
    }
    
    private function decrypt($value)
    {
        $decoded = base64_decode($value);
        return str_replace('|wp_zeeway_salt', '', $decoded);
    }
}