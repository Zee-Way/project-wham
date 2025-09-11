<?php

namespace ZeeWay\Api;

use ZeeWay\Api\BaseApiController;

/**
 * API Documentation Controller
 * 
 * Provides API documentation and route information
 */
class ApiDocsController extends BaseApiController
{
    public function dispatch()
    {
        switch ($this->method) {
            case 'GET':
                return $this->getDocumentation();
            default:
                throw new \Exception('Method not allowed', 405);
        }
    }
    
    /**
     * GET /api/v1/docs
     * Get API documentation
     */
    public function getDocumentation()
    {
        $this->logApiAccess('API_DOCS');
        
        $docs = [
            'api_version' => '1.0',
            'title' => 'ZeeWay REST API',
            'description' => 'RESTful API for ZeeWay WordPress hosting management addon',
            'base_url' => $this->getBaseUrl(),
            'authentication' => [
                'type' => 'session',
                'description' => 'Requires active WHMCS admin session'
            ],
            'endpoints' => $this->getEndpointDocumentation()
        ];
        
        return $this->success($docs, 'API documentation retrieved');
    }
    
    /**
     * Get base URL for API
     */
    private function getBaseUrl()
    {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . '://' . $host . '/addonmodules.php?module=zeeway&action=api';
    }
    
    /**
     * Get endpoint documentation
     */
    private function getEndpointDocumentation()
    {
        return [
            'accounts' => [
                'base_path' => '/accounts',
                'description' => 'Manage LogicBoxes accounts',
                'endpoints' => [
                    'GET /accounts' => [
                        'description' => 'List all accounts',
                        'parameters' => [
                            'enabled' => 'Filter by enabled status (optional)',
                            'product_group' => 'Filter by product group (optional)',
                            'search' => 'Search term (optional)'
                        ],
                        'permission' => 'zw.accounts.view'
                    ],
                    'POST /accounts' => [
                        'description' => 'Create new account',
                        'required_fields' => ['account_name', 'api_key', 'reseller_id'],
                        'optional_fields' => ['sandbox_mode', 'enabled', 'product_groups', 'notes'],
                        'permission' => 'zw.accounts.manage'
                    ],
                    'GET /accounts/{id}' => [
                        'description' => 'Get account details',
                        'permission' => 'zw.accounts.view'
                    ],
                    'PUT /accounts/{id}' => [
                        'description' => 'Update account',
                        'permission' => 'zw.accounts.manage'
                    ],
                    'DELETE /accounts/{id}' => [
                        'description' => 'Delete account',
                        'permission' => 'zw.accounts.manage'
                    ],
                    'POST /accounts/{id}/test' => [
                        'description' => 'Test account connection',
                        'permission' => 'zw.accounts.view'
                    ]
                ]
            ],
            'pricing' => [
                'base_path' => '/pricing',
                'description' => 'Manage pricing rules and margin guardrails',
                'endpoints' => [
                    'GET /pricing/rules' => [
                        'description' => 'List pricing rules',
                        'permission' => 'zw.pricing.view'
                    ],
                    'POST /pricing/simulate' => [
                        'description' => 'Simulate price changes',
                        'permission' => 'zw.pricing.manage'
                    ],
                    'POST /pricing/apply' => [
                        'description' => 'Apply price changes',
                        'parameters' => [
                            'rule_id' => 'Rule ID to apply (optional)',
                            'dry_run' => 'Dry run mode (optional, default false)'
                        ],
                        'permission' => 'zw.pricing.manage'
                    ]
                ]
            ],
            'health' => [
                'base_path' => '/health',
                'description' => 'Health monitoring and SLA checks',
                'endpoints' => [
                    'GET /health/checks' => [
                        'description' => 'Get health check results',
                        'permission' => 'zw.health.view'
                    ],
                    'POST /health/checks' => [
                        'description' => 'Run health check',
                        'permission' => 'zw.health.run'
                    ]
                ]
            ],
            'wordpress' => [
                'base_path' => '/wordpress',
                'description' => 'WordPress connections and metrics',
                'endpoints' => [
                    'GET /wordpress/connections' => [
                        'description' => 'List WordPress connections',
                        'permission' => 'zw.wp.view'
                    ],
                    'GET /wordpress/connections/{id}/metrics' => [
                        'description' => 'Get connection metrics',
                        'permission' => 'zw.wp.view'
                    ]
                ]
            ],
            'backups' => [
                'base_path' => '/backups',
                'description' => 'Backup awareness and monitoring',
                'endpoints' => [
                    'GET /backups/status' => [
                        'description' => 'Get backup status overview',
                        'permission' => 'zw.backups.view'
                    ]
                ]
            ],
            'snippets' => [
                'base_path' => '/snippets',
                'description' => 'Smart code snippets management',
                'endpoints' => [
                    'GET /snippets' => [
                        'description' => 'List snippets',
                        'permission' => 'zw.snippets.view'
                    ],
                    'POST /snippets/{id}/render' => [
                        'description' => 'Render snippet with context',
                        'permission' => 'zw.snippets.view'
                    ]
                ]
            ],
            'secrets' => [
                'base_path' => '/secrets',
                'description' => 'Secrets management',
                'endpoints' => [
                    'GET /secrets' => [
                        'description' => 'List secrets (metadata only)',
                        'permission' => 'zw.secrets.view'
                    ],
                    'POST /secrets/{id}/rotate' => [
                        'description' => 'Rotate secret',
                        'permission' => 'zw.secrets.manage'
                    ]
                ]
            ],
            'settings' => [
                'base_path' => '/settings',
                'description' => 'Module settings management',
                'endpoints' => [
                    'GET /settings' => [
                        'description' => 'Get all settings',
                        'permission' => 'zw.settings.view'
                    ],
                    'PUT /settings' => [
                        'description' => 'Update settings',
                        'permission' => 'zw.settings.manage'
                    ]
                ]
            ],
            'acl' => [
                'base_path' => '/acl',
                'description' => 'Access control and permissions',
                'endpoints' => [
                    'GET /acl/permissions' => [
                        'description' => 'List available permissions',
                        'permission' => 'zw.accounts.manage'
                    ],
                    'POST /acl/grant' => [
                        'description' => 'Grant permission to admin',
                        'permission' => 'zw.accounts.manage'
                    ]
                ]
            ]
        ];
    }
}
