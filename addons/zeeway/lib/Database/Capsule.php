<?php

namespace ZeeWay\Database;

use Illuminate\Database\Capsule\Manager;
use WHMCS\Config;

class Capsule 
{
    private static $instance = null;
    private $connection = null;
    private $config = null;

    private function loadConfig()
    {
        if (!defined('ROOTDIR')) {
            define('ROOTDIR', dirname(dirname(dirname(dirname(__DIR__)))));
        }

        if (!defined('WHMCS')) {
            define('WHMCS', true);
        }

        // Load WHMCS config
        require_once ROOTDIR . '/configuration.php';
        
        $this->config = [
            'driver'    => 'mysql',
            'host'      => $db_host,
            'database'  => $db_name,
            'username'  => $db_username,
            'password'  => $db_password,
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
        ];
    }
    
    private function __construct()
    {
        $this->loadConfig();
        $this->connection = new \PDO(
            "mysql:host={$this->config['host']};dbname={$this->config['database']};charset={$this->config['charset']}",
            $this->config['username'],
            $this->config['password']
        );
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function table($table)
    {
        return new \ZeeWay\Database\QueryBuilder($this->connection, $table);
    }
    
    public function raw($expression) 
    {
        return $expression;
    }
    
    public function getQueryBuilder()
    {
        return new \ZeeWay\Database\QueryBuilder($this->connection, '');
    }
    
    public function getConnection()
    {
        return $this->connection;
    }
}
