<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;
use Dedoc\Scramble\Support\Generator\SecurityScheme;

/**
 * Menandai endpoint ber-middleware `auth:sanctum` sebagai bearer auth
 * dengan nama skema `sanctum` pada dokumentasi OpenAPI.
 */
class SanctumSecurityStrategy extends MiddlewareAuthSecurityStrategy
{
    public function __construct()
    {
        parent::__construct(
            scheme: SecurityScheme::http('bearer')
                ->as('sanctum')
                ->setDescription('Masukkan token Sanctum yang didapat dari endpoint login/register.'),
        );
    }
}
