<?php

namespace ZeeWay\Api\Exception;

class LogicBoxesException extends \Exception
{
    protected $errorCode;
    protected $apiResponse;
    protected $endpoint;
    protected $httpCode;
    
    public function __construct(
        $message = "",
        $code = 0,
        $errorCode = null,
        $apiResponse = null,
        $endpoint = null,
        $httpCode = null
    ) {
        parent::__construct($message, $code);
        
        $this->errorCode = $errorCode;
        $this->apiResponse = $apiResponse;
        $this->endpoint = $endpoint;
        $this->httpCode = $httpCode;
    }
    
    public function getErrorCode()
    {
        return $this->errorCode;
    }
    
    public function getApiResponse()
    {
        return $this->apiResponse;
    }
    
    public function getEndpoint()
    {
        return $this->endpoint;
    }
    
    public function getHttpCode()
    {
        return $this->httpCode;
    }
    
    public static function fromApiResponse($response, $endpoint, $httpCode = null)
    {
        return new self(
            $response['message'] ?? 'Unknown API error',
            0,
            $response['error_code'] ?? null,
            $response,
            $endpoint,
            $httpCode
        );
    }
    
    public static function fromCurlError($error, $endpoint)
    {
        return new self(
            "Connection error: $error",
            0,
            'CURL_ERROR',
            null,
            $endpoint
        );
    }
    
    public static function fromHttpError($httpCode, $response, $endpoint)
    {
        return new self(
            "HTTP error $httpCode",
            0,
            'HTTP_ERROR',
            $response,
            $endpoint,
            $httpCode
        );
    }
}
