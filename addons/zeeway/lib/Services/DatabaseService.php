<?php

namespace ZeeWay\Services;

use WHMCS\Database\Capsule as WhmcsCapsule;

/**
 * Database service using WHMCS's Capsule for all database interactions
 */
class DatabaseService
{
    private static $instance = null;
    private $capsule = null;
    
    private function __construct()
    {
        // Initialize WHMCS environment if not already done
        if (!defined('WHMCS') || !class_exists('WHMCS\Database\Capsule')) {
            throw new \RuntimeException('WHMCS environment must be initialized before using DatabaseService');
        }
        
        // Get WHMCS's Capsule instance
        $this->capsule = WhmcsCapsule::getInstance();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Get a query builder for a table
     */
    public function table($table)
    {
        return $this->capsule->table($table);
    }
    
    /**
     * Create a raw SQL expression
     */
    public function raw($value)
    {
        return $this->capsule->raw($value);
    }
    
    /**
     * Get the database connection
     */
    public function connection($connection = null)
    {
        return $this->capsule->getConnection($connection);
    }
    
    /**
     * Begin a new database transaction
     */
    public function beginTransaction()
    {
        $this->connection()->beginTransaction();
    }
    
    /**
     * Commit the active database transaction
     */
    public function commit()
    {
        $this->connection()->commit();
    }
    
    /**
     * Rollback the active database transaction
     */
    public function rollBack()
    {
        $this->connection()->rollBack();
    }
}
