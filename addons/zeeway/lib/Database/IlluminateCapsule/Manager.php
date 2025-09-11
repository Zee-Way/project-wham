<?php

namespace Illuminate\Database\Capsule;

class Manager 
{
    protected $connection = null;
    
    public function addConnection(array $config)
    {
        $this->connection = $this->createPDO($config);
    }
    
    public function setAsGlobal()
    {
        // No-op in our simplified version
    }
    
    public function bootEloquent()
    {
        // No-op in our simplified version
    }
    
    public function table($table)
    {
        return new \ZeeWay\Database\QueryBuilder($this->connection, $table);
    }
    
    public function raw($expression)
    {
        return new \ZeeWay\Database\Expression($expression);
    }
    
    protected function createPDO(array $config)
    {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['database'],
            $config['charset']
        );
        
        return new \PDO($dsn, $config['username'], $config['password'], [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
        ]);
    }
}
