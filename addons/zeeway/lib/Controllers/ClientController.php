<?php

namespace ZeeWay\Controllers;

use Exception;

class ClientController
{
    protected $vars;

    public function __construct($vars = [])
    {
        $this->vars = $vars;
    }

    public function dispatch()
    {
        $action = $_GET['action'] ?? 'dashboard';
        $method = $action . 'Action';
        
        if (!method_exists($this, $method)) {
            $method = 'dashboardAction';
        }
        
        try {
            return $this->$method();
        } catch (Exception $e) {
            return [
                'templatefile' => 'client/error',
                'vars' => [
                    'error' => 'An error occurred while processing your request.'
                ]
            ];
        }
    }

    protected function dashboardAction()
    {
        return [
            'templatefile' => 'client/dashboard',
            'pagetitle' => 'WordPress Hosting Dashboard',
            'breadcrumb' => ['index.php?m=zeeway' => 'Zee-Way'],
            'requirelogin' => true,
            'vars' => [
                'services' => $this->getClientServices(),
                'clientDiagnosticsEnabled' => $this->vars['enable_client_diagnostics'] ?? 'yes'
            ]
        ];
    }

    protected function getClientServices()
    {
        // This will be implemented in a Service class
        return [];
    }
}
