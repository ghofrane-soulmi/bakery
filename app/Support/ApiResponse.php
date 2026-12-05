<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\MessageBag;

/**
 * Single JSON envelope for every API response:
 * { "success": bool, "message": string|null, "data": mixed, "errors": object|null }
 */
class ApiResponse
{
    public static function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $status);
    }

    public static function created(mixed $data = null, ?string $message = null): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function error(string $message, int $status = 400, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $status);
    }

    /**
     * @param  array<string, array<int, string>>|MessageBag  $errors
     */
    public static function validation(array|MessageBag $errors, string $message = 'Les données envoyées sont invalides.'): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'errors' => $errors instanceof MessageBag ? $errors->toArray() : $errors,
        ], 422);
    }
}
