<?php

namespace ZeeWay\Database;

use \WHMCS\Database\Capsule;
use ZeeWay\Exceptions\DatabaseException;
use \Exception;
use \PDO;

class DB
{
    /**
     * Get a record by ID from a table
     */
    public static function find($table, $id, $columns = ['*'])
    {
        try {
            return Capsule::table($table)
                ->where('id', $id)
                ->first($columns);
        } catch (Exception $e) {
            throw new DatabaseException(
                "Failed to fetch record: " . $e->getMessage(),
                DatabaseException::ERR_QUERY_FAILED,
                ['table' => $table, 'id' => $id]
            );
        }
    }
    
    /**
     * Get a record by ID or throw an exception
     */
    public static function findOrFail($table, $id, $columns = ['*'])
    {
        $record = static::find($table, $id, $columns);
        
        if (!$record) {
            throw new DatabaseException(
                "Record not found",
                DatabaseException::ERR_RECORD_NOT_FOUND,
                ['table' => $table, 'id' => $id]
            );
        }
        
        return $record;
    }
    
    /**
     * Get all records from a table with optional where conditions
     * 
     * @param string $table Table name
     * @param array $where Optional where conditions ['column' => 'value'] or ['column' => ['operator', 'value']]
     * @param array $columns Columns to select
     * @return array
     */
    public static function all($table, $where = [], $columns = ['*'])
    {
        try {
            $query = Capsule::table($table);
            
            foreach ($where as $column => $condition) {
                if (is_array($condition)) {
                    $query->where($column, $condition[0], $condition[1]);
                } else {
                    $query->where($column, $condition);
                }
            }
            
            return $query->get($columns);
        } catch (Exception $e) {
            throw new DatabaseException(
                "Failed to fetch records: " . $e->getMessage(),
                DatabaseException::ERR_QUERY_FAILED,
                ['table' => $table, 'where' => $where]
            );
        }
    }
    
    /**
     * Insert a record
     */
    public static function insert($table, array $data)
    {
        try {
            return Capsule::table($table)->insert($data);
        } catch (Exception $e) {
            throw new DatabaseException(
                "Failed to insert record: " . $e->getMessage(),
                DatabaseException::ERR_QUERY_FAILED,
                ['table' => $table, 'data' => $data]
            );
        }
    }
    
    /**
     * Update records
     */
    public static function update($table, array $where, array $data)
    {
        try {
            $query = Capsule::table($table);
            
            foreach ($where as $column => $value) {
                $query->where($column, $value);
            }
            
            return $query->update($data);
        } catch (Exception $e) {
            throw new DatabaseException(
                "Failed to update record: " . $e->getMessage(),
                DatabaseException::ERR_UPDATE_FAILED,
                ['table' => $table, 'where' => $where, 'data' => $data]
            );
        }
    }
    
    /**
     * Delete records
     */
    public static function delete($table, array $where)
    {
        try {
            $query = Capsule::table($table);
            
            foreach ($where as $column => $value) {
                $query->where($column, $value);
            }
            
            return $query->delete();
        } catch (Exception $e) {
            throw new DatabaseException(
                "Failed to delete record: " . $e->getMessage(),
                DatabaseException::ERR_DELETE_FAILED,
                ['table' => $table, 'where' => $where]
            );
        }
    }
    
    /**
     * Execute a custom query
     */
    public static function query($sql, array $bindings = [])
    {
        try {
            return Capsule::connection()
                ->getPdo()
                ->prepare($sql)
                ->execute($bindings);
        } catch (Exception $e) {
            throw new DatabaseException(
                "Query failed: " . $e->getMessage(),
                DatabaseException::ERR_QUERY_FAILED,
                ['sql' => $sql, 'bindings' => $bindings]
            );
        }
    }
    
    /**
     * Begin a transaction
     */
    public static function beginTransaction()
    {
        Capsule::connection()->beginTransaction();
    }
    
    /**
     * Commit a transaction
     */
    public static function commit()
    {
        Capsule::connection()->commit();
    }
    
    /**
     * Rollback a transaction
     */
    public static function rollback()
    {
        Capsule::connection()->rollback();
    }
    
    /**
     * Execute a callback within a transaction
     */
    public static function transaction(callable $callback)
    {
        try {
            static::beginTransaction();
            $result = $callback();
            static::commit();
            return $result;
        } catch (Exception $e) {
            static::rollback();
            throw $e;
        }
    }
}
