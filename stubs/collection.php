<?php
/**
 * Simple Collection stub for compatibility
 */

namespace ZeeWay\Support;

/**
 * Simple collection wrapper to provide count() and isEmpty() methods
 */
class Collection implements \Countable, \IteratorAggregate {
    protected $items = [];
    
    public function __construct($items = []) {
        $this->items = $items;
    }
    
    public function count(): int {
        return count($this->items);
    }
    
    public function isEmpty(): bool {
        return empty($this->items);
    }
    
    public function getIterator(): \ArrayIterator {
        return new \ArrayIterator($this->items);
    }
    
    public function toArray(): array {
        return $this->items;
    }
}