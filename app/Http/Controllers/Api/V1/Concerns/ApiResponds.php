<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

trait ApiResponds
{
    /**
     * Normalize an existing JSON payload into one API envelope while preserving
     * the legacy keys that the current frontends consume.
     *
     * @param  mixed  $data
     * @param  array<string, mixed>  $meta
     */
    protected function api(mixed $data, int $status = 200, array $meta = []): JsonResponse
    {
        $success = $status < 400;

        if (is_array($data) && array_is_list($data)) {
            $data = ['data' => $data];
        }

        $payload = is_array($data) ? $data : ['data' => $data];

        if (! array_key_exists('success', $payload)) {
            $payload['success'] = $success;
        }

        return response()->json(array_merge($payload, $meta), $status);
    }

    /**
     * @param  mixed  $data
     * @param  array<string, mixed>  $meta
     */
    protected function ok(mixed $data = null, string $message = 'OK', array $meta = [], int $status = 200): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null || array_key_exists('data', $meta)) {
            $payload['data'] = $data;
        }

        return response()->json(array_merge($payload, $meta), $status);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function msg(string $message, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
        ], $meta), $status);
    }

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $meta
     */
    protected function fail(string $message, int $status = 400, array $errors = [], array $meta = []): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json(array_merge($payload, $meta), $status);
    }
}
