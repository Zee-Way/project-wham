<?php
/**
 * WHMCS Database Capsule Stubs
 */

namespace WHMCS\Database;

/**
 * Query Builder Stub for proper closure typing
 */
class QueryBuilder {
    /**
     * @param string|callable $column
     * @param mixed $operator
     * @param mixed $value
     * @return $this
     */
    public function where($column, $operator = null, $value = null) { return $this; }
    public function select($columns = ['*']) { return $this; }
    public function insert($values) { return true; }
    public function update($values) { return 1; }
    public function delete() { return 1; }
    public function get() { return []; }
    public function first() { return null; }
    public function pluck($column) { return []; }
    public function count() { return 0; }
    public function orderBy($column, $direction = 'asc') { return $this; }
    public function limit($value) { return $this; }
    public function offset($value) { return $this; }
    public function join($table, $first, $operator = null, $second = null) { return $this; }
    public function leftJoin($table, $first, $operator = null, $second = null) { return $this; }
    public function whereNull($column) { return $this; }
    public function whereNotNull($column) { return $this; }
    public function whereIn($column, $values) { return $this; }
    public function whereNotIn($column, $values) { return $this; }
    public function whereBetween($column, $values) { return $this; }
    public function orWhere($column, $operator = null, $value = null) { return $this; }
    public function groupBy($column) { return $this; }
    public function having($column, $operator = null, $value = null) { return $this; }
}

/**
 * WHMCS Database Capsule (Eloquent)
 */
class Capsule {
    /**
     * Get database connection
     * @return \PDO
     */
    public static function connection() {
        return new \PDO('sqlite::memory:');
    }
    
    /**
     * Get table query builder
     * @param string $table Table name
     * @return QueryBuilder Query builder stub
     */
    public static function table($table) {
        return new QueryBuilder();
    }
    
    /**
     * Get schema builder
     * @return object Schema builder stub
     */
    public static function schema() {
        return new class {
            public function hasTable($table) { return false; }
            public function hasColumn($table, $column) { return false; }
            public function create($table, $callback) { return true; }
            public function table($table, $callback) { return true; }
            public function drop($table) { return true; }
            public function dropIfExists($table) { return true; }
        };
    }
}