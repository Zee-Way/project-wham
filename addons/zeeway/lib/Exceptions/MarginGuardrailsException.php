<?php

namespace ZeeWay\Exceptions;

class MarginGuardrailsException extends \Exception
{
    // Price fetching errors
    const ERR_API_CONNECTION = 1001;
    const ERR_NO_PLANS = 1002;
    const ERR_INVALID_PRICING = 1003;
    const ERR_CACHE_UPDATE = 1004;
    
    // Price calculation errors
    const ERR_INVALID_COST = 2001;
    const ERR_MARGIN_VIOLATION = 2002;
    const ERR_PRICE_LIMIT = 2003;
    
    // Rule application errors
    const ERR_INVALID_RULE = 3001;
    const ERR_NO_PRODUCTS = 3002;
    const ERR_UPDATE_FAILED = 3003;
    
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
