<?php

namespace ZeeWay\Exceptions;

class DatabaseException extends \Exception
{
    const ERR_QUERY_FAILED = 1001;
    const ERR_RECORD_NOT_FOUND = 1002;
    const ERR_VALIDATION_FAILED = 1003;
    const ERR_UPDATE_FAILED = 1004;
    const ERR_DELETE_FAILED = 1005;
    
    private $context;
    
    public function __construct($message, $code, $context = [])
    {
        parent::__construct($message, $code);
        $this->context = $context;
    }
    
    public function getContext()
    {
        return $this->context;
    }
}
