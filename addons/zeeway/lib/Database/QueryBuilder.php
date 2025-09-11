<?php

namespace ZeeWay\Database;

class QueryBuilder
{
    protected $connection;
    protected $table;
    protected $wheres = [];
    protected $bindings = [];
    protected $columns = ['*'];
    protected $joins = [];
    protected $orders = [];
    protected $limit;
    
    public function __construct(\PDO $connection, $table)
    {
        $this->connection = $connection;
        $this->table = $table;
    }
    
    public function where($column, $operator = null, $value = null)
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }
        
        $this->wheres[] = [
            'type' => 'Basic',
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
        ];
        
        $this->bindings[] = $value;
        
        return $this;
    }
    
    public function whereIn($column, array $values)
    {
        $this->wheres[] = [
            'type' => 'In',
            'column' => $column,
            'values' => $values,
        ];
        
        $this->bindings = array_merge($this->bindings, $values);
        
        return $this;
    }

    public function select(array $columns = ['*'])
    {
        $this->columns = $columns;
        return $this;
    }
    
    public function join($table, $first, $operator = null, $second = null, $type = 'inner')
    {
        $this->joins[] = [
            'table' => $table,
            'first' => $first,
            'operator' => $operator,
            'second' => $second,
            'type' => $type
        ];
        return $this;
    }
    
    public function orderBy($column, $direction = 'asc')
    {
        $this->orders[] = [
            'column' => $column,
            'direction' => strtolower($direction) === 'desc' ? 'DESC' : 'ASC'
        ];
        return $this;
    }
    
    public function limit($value)
    {
        $this->limit = (int) $value;
        return $this;
    }
    
    public function get()
    {
        $sql = $this->buildSelectQuery();
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($this->bindings);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    
    protected function buildSelectQuery()
    {
        $columns = implode(', ', $this->columns);
        $query = "SELECT {$columns} FROM {$this->table}";
        
        if (!empty($this->joins)) {
            foreach ($this->joins as $join) {
                $query .= " {$join['type']} JOIN {$join['table']} ON {$join['first']} {$join['operator']} {$join['second']}";
            }
        }
        
        if (!empty($this->wheres)) {
            $query .= ' WHERE ';
            $whereConditions = [];
            
            foreach ($this->wheres as $where) {
                if ($where['type'] === 'In') {
                    $placeholders = str_repeat('?,', count($where['values']));
                    $placeholders = rtrim($placeholders, ',');
                    $whereConditions[] = "{$where['column']} IN ({$placeholders})";
                } else {
                    $whereConditions[] = "{$where['column']} {$where['operator']} ?";
                }
            }
            
            $query .= implode(' AND ', $whereConditions);
        }
        
        if (!empty($this->orders)) {
            $orderClauses = [];
            foreach ($this->orders as $order) {
                $orderClauses[] = "{$order['column']} {$order['direction']}";
            }
            $query .= ' ORDER BY ' . implode(', ', $orderClauses);
        }
        
        if ($this->limit) {
            $query .= " LIMIT {$this->limit}";
        }
        
        return $query;
    }
    
    public function first()
    {
        $records = $this->limit(1)->get();
        return $records[0] ?? null;
    }
    
    public function count()
    {
        $originalColumns = $this->columns;
        $this->columns = ['COUNT(*) as count'];
        $result = $this->get();
        $this->columns = $originalColumns;
        return (int)$result[0]->count;
    }
}

class Expression
{
    protected $value;
    
    public function __construct($value)
    {
        $this->value = $value;
    }
    
    public function getValue()
    {
        return $this->value;
    }
    
    public function __toString()
    {
        return (string)$this->value;
    }
}
