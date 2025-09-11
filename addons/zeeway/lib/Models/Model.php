<?php

namespace ZeeWay\Models;

if (!defined('WHMCS')) {
    if (file_exists(dirname(dirname(dirname(dirname(dirname(__DIR__))))) . '/init.php')) {
        require_once dirname(dirname(dirname(dirname(dirname(__DIR__))))) . '/init.php';
    } else {
        die('This file cannot be accessed directly');
    }
}

class Model 
{
    protected $table;
    protected $primaryKey = 'id';
    protected $with = [];
    protected $attributes = [];
    protected $original = [];
    protected $relations = [];
    protected static $instance;
    protected $eagerLoad = [];

    protected static function getCapsule()
    {
        return \WHMCS\Database\Capsule::getInstance();
    }

    public function __construct(array $attributes = []) 
    {
        $this->fill($attributes);
    }

    public static function with($relations)
    {
        $instance = new static();
        $instance->eagerLoad = is_string($relations) ? func_get_args() : $relations;
        return $instance;
    }

    public static function find($id)
    {
        $instance = new static();
        $result = static::getCapsule()->table($instance->getTable())
            ->where($instance->primaryKey, $id)
            ->first();
        if (!$result) {
            return null;
        }
        $model = new static((array)$result);
        // Eager load relationships if requested
        if (!empty($instance->eagerLoad)) {
            foreach ($instance->eagerLoad as $relation) {
                if (method_exists($model, $relation)) {
                    $model->relations[$relation] = $model->$relation();
                }
            }
        }
        return $model;
    }

    protected function belongsTo($related, $foreignKey, $ownerKey = 'id')
    {
        $instance = new $related();
        $query = static::getCapsule()->table($instance->getTable())
            ->where($ownerKey, $this->getAttribute($foreignKey))
            ->first();
            
        return $query ? new $related((array)$query) : null;
    }

    protected function hasMany($related, $foreignKey, $localKey = 'id')
    {
        $instance = new $related();
        $results = static::getCapsule()->table($instance->getTable())
            ->where($foreignKey, $this->getAttribute($localKey))
            ->get();
            
        return array_map(function($result) use ($related) {
            return new $related((array)$result);
        }, (array)$results);
    }

    public function getAttribute($key)
    {
        return $this->attributes[$key] ?? null;
    }

    protected function setAttribute($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    public function __get($key)
    {
        if (array_key_exists($key, $this->relations)) {
            return $this->relations[$key];
        }
        
        if (method_exists($this, $key)) {
            $this->relations[$key] = $this->$key();
            return $this->relations[$key];
        }
        
        return $this->getAttribute($key);
    }

    public function __set($key, $value)
    {
        $this->setAttribute($key, $value);
    }

    public static function where($column, $operator = null, $value = null)
    {
        $instance = new static();
        $query = static::getCapsule()->table($instance->getTable());

        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        return $query->where($column, $operator, $value);
    }

    public function save()
    {
        if (isset($this->attributes[$this->primaryKey])) {
            // Update
            return static::getCapsule()->table($this->getTable())
                ->where($this->primaryKey, $this->attributes[$this->primaryKey])
                ->update($this->attributes);
        } else {
            // Insert
            $id = static::getCapsule()->table($this->getTable())
                ->insertGetId($this->attributes);
            $this->attributes[$this->primaryKey] = $id;
            return true;
        }
    }

    public static function first()
    {
        $instance = new static();
        $result = static::getCapsule()->table($instance->getTable())
            ->first();
        return $result ? new static((array)$result) : null;
    }

    public function fill(array $attributes)
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }
    }

    public function getTable()
    {
        if (!$this->table) {
            // Generate table name from class name
            $className = basename(str_replace('\\', '/', static::class));
            return 'mod_zw_' . strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className));
        }
        return $this->table;
    }

    public static function all()
    {
        $instance = new static();
        $results = static::getCapsule()->table($instance->getTable())->get();
        return array_map(function($result) {
            return new static((array)$result);
        }, (array)$results);
    }
}
