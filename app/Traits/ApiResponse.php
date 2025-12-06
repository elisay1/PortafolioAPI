<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Formato de respuesta exitosa.
     *
     * @param mixed $data
     * @param string|null $message
     * @param int $code
     * @return \Illuminate\Http\JsonResponse
     */
    protected function success($data, ?string $message = null, int $code = 200): JsonResponse
    {
        $response = [
            'status' => 'success',
        ];

        if (!is_null($message)) {
            $response['message'] = $message;
        }

        if (!is_null($data)) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }

    /**
     * Formato de respuesta de error.
     *
     * @param string $message
     * @param int $code
     * @param mixed $errors
     * @return \Illuminate\Http\JsonResponse
     */
    protected function error(string $message, int $code = 400, $errors = null): JsonResponse
    {
        $response = [
            'status' => 'error',
            'message' => $message,
        ];

        if (!is_null($errors)) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Formato de respuesta para errores de validación.
     *
     * @param array $errors
     * @return \Illuminate\Http\JsonResponse
     */
    protected function validationError(array $errors): JsonResponse
    {
        return $this->error('Los datos proporcionados no son válidos', 422, $errors);
    }

    /**
     * Formato de respuesta cuando un recurso no se encuentra.
     *
     * @param string $resource
     * @return \Illuminate\Http\JsonResponse
     */
    protected function notFound(string $resource = 'Recurso'): JsonResponse
    {
        return $this->error("$resource no encontrado", 404);
    }

    /**
     * Formato de respuesta para errores de permisos.
     *
     * @param string $message
     * @return \Illuminate\Http\JsonResponse
     */
    protected function forbidden(string $message = 'No tienes permiso para realizar esta acción'): JsonResponse
    {
        return $this->error($message, 403);
    }
}