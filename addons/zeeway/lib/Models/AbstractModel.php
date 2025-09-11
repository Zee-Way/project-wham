<?php

namespace ZeeWay\Models;

if (!defined('WHMCS')) {
    if (file_exists(dirname(dirname(dirname(dirname(dirname(__DIR__))))) . '/init.php')) {
        require_once dirname(dirname(dirname(dirname(dirname(__DIR__))))) . '/init.php';
    } else {
        die('This file cannot be accessed directly');
    }
}

use Exception;
use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die('This file cannot be accessed directly');
}

/**
 * Base model class for ZeeWay models
 * Using WHMCS\Database\Capsule for database operations
 * Provides Eloquent-style functionality
 */
abstract class AbstractModel
{
    protected static $table;
    protected $timestamps = true;
    protected $attributes = [];
    protected $fillable = [];
    protected $guarded = ['id'];
    protected $with = [];  // Eager loading relationships
    protected static $eagerLoads = []; // Current eager loads

    public function __construct(array $attributes = [])
    {
        if (empty(static::$table) && empty($this->table)) {
            // Auto-generate table name from class name
            $class = basename(str_replace('\\', '/', static::class));
            $this->table = 'mod_zw_' . strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
        } else if (!empty(static::$table)) {
            $this->table = static::$table;
        }
        
        $this->fill($attributes);
    }

    protected static function getTable()
    {
        return (new static)->table;
    }

    protected static function getCapsule()
    {
        return \WHMCS\Database\Capsule::getInstance();
    }

    public static function query()
    {
        return static::getCapsule()->table(static::getTable());
    }

    public static function all()
    {
        try {
            $results = static::query()->get();
            return array_map(function($row) {
                return new static((array)$row);
            }, (array)$results);
        } catch (Exception $e) {
            error_log('Failed to fetch all models: ' . $e->getMessage());
            return [];
        }
    }

    public static function where($column, $operator = null, $value = null)
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        return static::query()->where($column, $operator, $value);
    }

    public static function count($where = null)
    {
        try {
            $query = static::query();
            if ($where) {
                $query->whereRaw($where);
            }
            return (int)$query->count();
        } catch (Exception $e) {
            error_log('Failed to count models: ' . $e->getMessage());
            return 0;
        }
    }

    public static function create(array $attributes)
    {
        $instance = new static($attributes);
        $instance->save();
        return $instance;
    }

    public static function find($id)
    {
        try {
            $result = static::query()->where('id', $id)->first();
            return $result ? new static((array)$result) : null;
        } catch (Exception $e) {
            error_log('Failed to find model: ' . $e->getMessage());
            return null;
        }
    }

    public static function findOrFail($id)
    {
        $instance = static::find($id);
        if (!$instance) {
            throw new Exception("Model not found");
        }
        return $instance;
    }

    public function getAttribute($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function setAttribute($key, $value)
    {
        $this->attributes[$key] = $value;
        return $this;
    }

    public function __get($key)
    {
        return $this->getAttribute($key);
    }

    public function __set($key, $value)
    {
        return $this->setAttribute($key, $value);
    }

    public function fill(array $attributes)
    {
        foreach ($attributes as $key => $value) {
            if (empty($this->fillable) || in_array($key, $this->fillable)) {
                if (!in_array($key, $this->guarded)) {
                    $this->setAttribute($key, $value);
                }
            }
        }
        return $this;
    }

    public function save()
    {
        try {
            $now = date('Y-m-d H:i:s');
            
            if (empty($this->attributes['id'])) {
                try {
                    $now = date('Y-m-d H:i:s');
                    // Exclude 'table' property from attributes
                    $data = $this->attributes;
                    if (isset($data['table'])) {
                        unset($data['table']);
                    }
                    if (empty($data['id'])) {
                        // Insert
                        if ($this->timestamps) {
                            $data['created_at'] = $now;
                            $data['updated_at'] = $now;
                        }
                        $id = static::query()->insertGetId($data);
                        if ($id) {
                            $this->attributes['id'] = $id;
                            return true;
                        }
                        return false;
                    } else {
                        // Update
                        if ($this->timestamps) {
                            $data['updated_at'] = $now;
                        }
                        return (bool)static::query()->where('id', $data['id'])->update($data);
                    }
                } catch (Exception $e) {
                    error_log('Failed to save model: ' . $e->getMessage());
                    return false;
                }
            return false;
            }
        } catch (Exception $e) {
            error_log('Failed to save model: ' . $e->getMessage());
            return false;
        }
    }

    public function delete()
    {
        if (!empty($this->attributes['id'])) {
            try {
                return static::query()
                    ->where('id', $this->attributes['id'])
                    ->delete();
            } catch (Exception $e) {
                error_log('Failed to delete model: ' . $e->getMessage());
                return false;
            }
        }
        return false;
    }

    public static function orderBy($column, $direction = 'asc')
    {
        return static::query()->orderBy($column, $direction);
    }

    public static function orderByDesc($column)
    {
        return static::orderBy($column, 'desc');
    }

    // Relationship methods
    protected function belongsTo($related, $foreignKey, $ownerKey = 'id')
    {
        $relatedInstance = new $related();
        $relatedTable = method_exists($relatedInstance, 'getTable') ? 
            $relatedInstance->getTable() : 
            static::getTableFromClassName($related);
            
        $query = static::getCapsule()->table($relatedTable)
            ->where($ownerKey, $this->getAttribute($foreignKey))
            ->first();
            
        return $query ? new $related((array)$query) : null;
    }

    protected function hasMany($related, $foreignKey, $localKey = 'id')
    {
        $relatedInstance = new $related();
        $relatedTable = method_exists($relatedInstance, 'getTable') ? 
            $relatedInstance->getTable() : 
            static::getTableFromClassName($related);
            
        $results = static::getCapsule()->table($relatedTable)
            ->where($foreignKey, $this->getAttribute($localKey))
            ->get();
            
        return array_map(function($result) use ($related) {
            return new $related((array)$result);
        }, (array)$results);
    }

    protected function hasOne($related, $foreignKey, $localKey = 'id')
    {
        $relatedInstance = new $related();
        $relatedTable = method_exists($relatedInstance, 'getTable') ? 
            $relatedInstance->getTable() : 
            static::getTableFromClassName($related);
            
        $query = static::getCapsule()->table($relatedTable)
            ->where($foreignKey, $this->getAttribute($localKey))
            ->first();
            
        return $query ? new $related((array)$query) : null;
    }

    private static function getTableFromClassName($className)
    {
        $class = basename(str_replace('\\', '/', $className));
        return 'mod_zw_' . strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $class));
    }

    // Additional query methods
    public static function whereNull($column)
    {
        return static::query()->whereNull($column);
    }

    public static function whereNotNull($column)
    {
        return static::query()->whereNotNull($column);
    }

    public static function whereIn($column, $values)
    {
        return static::query()->whereIn($column, $values);
    }

    public static function avg($column)
    {
        try {
            return static::query()->avg($column);
        } catch (Exception $e) {
            error_log('Failed to calculate average: ' . $e->getMessage());
            return 0;
        }
    }

    public static function first()
    {
        try {
            $result = static::query()->first();
            return $result ? new static((array)$result) : null;
        } catch (Exception $e) {
            error_log('Failed to find first model: ' . $e->getMessage());
            return null;
        }
    }

    public function update(array $attributes)
    {
        foreach ($attributes as $key => $value) {
            if (empty($this->fillable) || in_array($key, $this->fillable)) {
                if (!in_array($key, $this->guarded)) {
                    $this->setAttribute($key, $value);
                }
            }
        }
        return $this->save();
    }
}
