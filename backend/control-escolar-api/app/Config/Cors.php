<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Cross-Origin Resource Sharing (CORS) Configuration
 */
class Cors extends BaseConfig
{
    public array $default = [
        'allowedOrigins'         => [],
        'allowedOriginsPatterns' => [],
        'supportsCredentials'    => true,
        'allowedHeaders'         => [
            'Content-Type',
            'Authorization',
            'X-Requested-With',
            'Accept',
        ],
        'exposedHeaders'         => [
            'Content-Disposition',
        ],
        'allowedMethods'         => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'maxAge'                 => 7200,
    ];

    public function __construct()
    {
        parent::__construct();

        $rawOrigins = env('CORS_ALLOWED_ORIGINS', 'http://localhost:4200');
        $origins = array_values(array_filter(array_map('trim', explode(',', (string) $rawOrigins))));
        $this->default['allowedOrigins'] = $origins;
    }
}
