<?php

namespace App\Support\Scramble;

use App\Http\Controllers\Api\V1\ProfilController;
use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Memindahkan parameter body DELETE menjadi requestBody OpenAPI.
 *
 * Scramble tidak membuat requestBody untuk metode DELETE sehingga field
 * `password` pada penghapusan akun akan tampil sebagai query parameter.
 * Transformer ini mengembalikannya menjadi body JSON agar kata sandi tidak
 * didokumentasikan berada di URL.
 */
class DeleteRequestBodyTransformer implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        if ($operation->method !== 'delete') {
            return;
        }

        if ($routeInfo->className() !== ProfilController::class || $routeInfo->methodName() !== 'destroy') {
            return;
        }

        $parameters = $operation->parameters;

        if ($parameters === []) {
            return;
        }

        $operation->parameters = [];

        $schema = Schema::createFromParameters($parameters);

        $operation->addRequestBodyObject(
            RequestBodyObject::make()
                ->setContent('application/json', Schema::fromType($schema->type))
                ->required(true)
        );
    }
}
