<?php

namespace App\Http\Resources;

trait ApiResponse
{
    protected function success(mixed $data, string $message = 'OK', int $status = 200): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
            'meta'    => [
                'timestamp' => now()->toISOString(),
                'version'   => 'v1',
            ],
        ], $status);
    }

    protected function error(string $message, int $status = 400, mixed $errors = null): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}
