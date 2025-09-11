<?php

namespace ZeeWay\Database;

use Illuminate\Database\Capsule\Manager as Capsule;
use WHMCS\Database\Capsule as WhmcsCapsule;

class DatabaseServiceProvider
{
    private static $instance;
    private $capsule;
    
    private function __construct()
    {
        $this->capsule = new Capsule;

        $this->capsule->addConnection([
            'driver'    => 'mysql',
            'host'      => WhmcsCapsule::connection()->getPdo()->getAttribute(\PDO::ATTR_CONNECTION_STATUS),
            'database'  => WhmcsCapsule::connection()->getDatabaseName(),
            'username'  => WhmcsCapsule::connection()->getConfig('username'),
            'password'  => WhmcsCapsule::connection()->getConfig('password'),
            'charset'   => 'utf8',
            'collation' => 'utf8_unicode_ci',
            'prefix'    => '',
        ]);

        $this->capsule->setAsGlobal();
        $this->capsule->bootEloquent();
    }
    
    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getCapsule()
    {
        return $this->capsule;
    }
}
