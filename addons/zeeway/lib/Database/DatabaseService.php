<?php

namespace ZeeWay\Database;

use WHMCS\Database\Capsule;

class DatabaseService 
{
    private static $instance = null;

    /**
     * Get the DatabaseService singleton instance
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get a query builder instance for a table
     */
    public function table($table)
    {
        return Capsule::table($table);
    }

    /**
     * Get a raw query builder instance
     */
    public function getQueryBuilder()
    {
        return Capsule::table('');
    }

    /**
     * Execute a raw SQL query
     */
    public function raw($query, $bindings = [])
    {
        return Capsule::connection()->raw($query, $bindings);
    }
}
