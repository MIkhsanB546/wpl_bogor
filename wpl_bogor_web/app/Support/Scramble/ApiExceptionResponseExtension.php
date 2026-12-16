<?php

namespace App\Support\Scramble;

use Dedoc\Scramble\Extensions\ExceptionToResponseExtension;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types as OpenApiTypes;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Mendokumentasikan envelope error ApiResponse milik aplikasi.
 *
 * Aplikasi mengubah beberapa exception menjadi format
 * `{ success, message, errors? }` pada bootstrap/app.php. Extension ini
 * memastikan dokumentasi OpenAPI memakai bentuk yang sama.
 */
class ApiExceptionResponseExtension extends ExceptionToResponseExtension
{
    public function shouldHandle(Type $type): bool
    {
        return $type instanceof ObjectType && (
            $type->isInstanceOf(ValidationException::class)
            || $type->isInstanceOf(AuthenticationException::class)
            || $type->isInstanceOf(AuthorizationException::class)
            || $type->isInstanceOf(AccessDeniedHttpException::class)
            || $type->isInstanceOf(RecordsNotFoundException::class)
            || $type->isInstanceOf(ModelNotFoundException::class)
            || $type->isInstanceOf(NotFoundHttpException::class)
        );
    }

    public function toResponse(Type $type): Response
    {
        return match (true) {
            $type->isInstanceOf(ValidationException::class) => $this->validationResponse(),
            $type->isInstanceOf(AuthenticationException::class) => $this->errorResponse(
                401,
                'Tidak terautentikasi. Silakan login kembali.',
            ),
            $type->isInstanceOf(AuthorizationException::class),
            $type->isInstanceOf(AccessDeniedHttpException::class) => $this->errorResponse(
                403,
                'Anda tidak memiliki akses ke resource ini.',
            ),
            default => $this->errorResponse(404, 'Resource tidak ditemukan.'),
        };
    }

    public function reference(ObjectType $type): Reference
    {
        $name = match (true) {
            $type->isInstanceOf(ValidationException::class) => 'WplValidationError',
            $type->isInstanceOf(AuthenticationException::class) => 'WplAuthenticationError',
            $type->isInstanceOf(AuthorizationException::class),
            $type->isInstanceOf(AccessDeniedHttpException::class) => 'WplAuthorizationError',
            default => 'WplNotFoundError',
        };

        return new Reference('responses', $name, $this->components);
    }

    private function validationResponse(): Response
    {
        $body = $this->baseErrorType(
            'Data yang dikirim tidak valid.',
            'errors',
            (new OpenApiTypes\ObjectType)
                ->setDescription('Daftar pesan kesalahan per field.')
                ->additionalProperties(
                    (new OpenApiTypes\ArrayType)->setItems(new OpenApiTypes\StringType),
                ),
        )->setRequired(['success', 'message', 'errors']);

        return Response::make(422)
            ->setDescription('Data yang dikirim tidak valid.')
            ->setContent('application/json', Schema::fromType($body));
    }

    private function errorResponse(int $status, string $message): Response
    {
        return Response::make($status)
            ->setDescription($message)
            ->setContent(
                'application/json',
                Schema::fromType($this->baseErrorType($message)),
            );
    }

    private function baseErrorType(
        string $message,
        ?string $extraProperty = null,
        ?OpenApiTypes\Type $extraType = null,
    ): OpenApiTypes\ObjectType {
        $type = (new OpenApiTypes\ObjectType)
            ->addProperty('success', (new OpenApiTypes\BooleanType)->const(false))
            ->addProperty('message', (new OpenApiTypes\StringType)->const($message))
            ->setRequired(['success', 'message']);

        if ($extraProperty !== null && $extraType !== null) {
            $type->addProperty($extraProperty, $extraType);
        }

        return $type;
    }
}
