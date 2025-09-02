<?php

namespace ZeeWay\Models;

use WHMCS\Database\Capsule;

/**
 * Base model class for ZeeWay models
 * Provides basic ORM functionality for WHMCS integration
 */
abstract class AbstractModel
{
    protected static $table;
    protected static $primaryKey = 'id';
    protected $attributes = [];
    protected $original = [];
    protected $exists = false;
    
    public function __construct($attributes = [])
    {
        $this->fill($attributes);
    }
    
    public function fill($attributes)
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }
        return $this;
    }
    
    public function setAttribute($key, $value)
    {
        $this->attributes[$key] = $value;
        return $this;
    }
    
    public function getAttribute($key)
    {
        return $this->attributes[$key] ?? null;
    }
    
    public function __get($key)
    {
        return $this->getAttribute($key);
    }
    
    public function __set($key, $value)
    {
        $this->setAttribute($key, $value);
    }
    
    public static function all()
    {
        $results = Capsule::table(static::$table)->get();
        return $results->map(function($item) {
            return new static((array)$item);
        });
    }
    
    public static function find($id)
    {
        $result = Capsule::table(static::$table)
            ->where(static::$primaryKey, $id)
            ->first();
            
        return $result ? new static((array)$result) : null;
    }
    
    public static function findOrFail($id)
    {
        $result = static::find($id);
        if (!$result) {
            throw new \Exception("Model not found with ID: {$id}");
        }
        return $result;
    }
    
    public static function where($column, $operator = null, $value = null)
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }
        
        $query = Capsule::table(static::$table)->where($column, $operator, $value);
        return new \ZeeWay\Models\QueryBuilder($query, static::class);
    }
    
    public static function create($attributes)
    {
        $instance = new static($attributes);
        $instance->save();
        return $instance;
    }
    
    public static function updateOrCreate($attributes, $values = [])
    {
        $instance = static::where($attributes)->first();
        
        if ($instance) {
            $instance->fill($values);
            $instance->save();
        } else {
            $instance = static::create(array_merge($attributes, $values));
        }
        
        return $instance;
    }
    
    public function save()
    {
        if ($this->exists) {
            return $this->performUpdate();
        } else {
            return $this->performInsert();
        }
    }
    
    protected function performInsert()
    {
        $attributes = $this->attributes;
        unset($attributes[static::$primaryKey]);
        
        $id = Capsule::table(static::$table)->insertGetId($attributes);
        $this->setAttribute(static::$primaryKey, $id);
        $this->exists = true;
        $this->original = $this->attributes;
        
        return true;
    }
    
    protected function performUpdate()
    {
        $attributes = $this->attributes;
        $id = $attributes[static::$primaryKey];
        unset($attributes[static::$primaryKey]);
        
        Capsule::table(static::$table)
            ->where(static::$primaryKey, $id)
            ->update($attributes);
            
        $this->original = $this->attributes;
        return true;
    }
    
    public function delete()
    {
        if (!$this->exists) {
            return false;
        }
        
        Capsule::table(static::$table)
            ->where(static::$primaryKey, $this->getAttribute(static::$primaryKey))
            ->delete();
            
        $this->exists = false;
        return true;
    }
    
    public static function count()
    {
        return Capsule::table(static::$table)->count();
    }
    
    public static function orderBy($column, $direction = 'asc')
    {
        $query = Capsule::table(static::$table)->orderBy($column, $direction);
        return new \ZeeWay\Models\QueryBuilder($query, static::class);
    }
    
    public function belongsTo($related, $foreignKey = null, $ownerKey = null)
    {
        $foreignKey = $foreignKey ?: $this->getForeignKey($related);
        $ownerKey = $ownerKey ?: (new $related)->getKeyName();
        
        return $related::find($this->getAttribute($foreignKey));
    }
    
    public function hasMany($related, $foreignKey = null, $localKey = null)
    {
        $foreignKey = $foreignKey ?: $this->getForeignKey(static::class);
        $localKey = $localKey ?: static::$primaryKey;
        
        return $related::where($foreignKey, $this->getAttribute($localKey));
    }
    
    public static function with($relations)
    {
        // Basic implementation - in a real ORM this would be more complex
        return static::all();
    }
    
    protected function getForeignKey($class)
    {
        return strtolower(class_basename($class)) . '_id';
    }
    
    public function getKeyName()
    {
        return static::$primaryKey;
    }
    
    public function toArray()
    {
        return $this->attributes;
    }
}

/**
 * Query builder helper class
 */
class QueryBuilder
{
    protected $query;
    protected $model;
    
    public function __construct($query, $model = null)
    {
        $this->query = $query;
        $this->model = $model;
    }
    
    public function get()
    {
        $results = $this->query->get();
        return $results->map(function($item) {
            return new $this->model((array)$item);
        });
    }
    
    public function first()
    {
        $result = $this->query->first();
        return $result ? new $this->model((array)$result) : null;
    }
    
    public function count()
    {
        return $this->query->count();
    }
    
    public function where($column, $operator = null, $value = null)
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }
        
        $this->query->where($column, $operator, $value);
        return $this;
    }
    
    public function orderBy($column, $direction = 'asc')
    {
        $this->query->orderBy($column, $direction);
        return $this;
    }
    
    public function selectRaw($expression)
    {
        $this->query->selectRaw($expression);
        return $this;
    }
    
    public function groupBy(...$columns)
    {
        $this->query->groupBy(...$columns);
        return $this;
    }
    
    public function limit($limit)
    {
        $this->query->limit($limit);
        return $this;
    }
}

// Helper function for now()
if (!function_exists('now')) {
    function now() {
        return date('Y-m-d H:i:s');
    }
}