<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ProblemDetails
{
    public static function response(
        int $status,
        string $slug,
        string $title,
        string $detail,
        ?array $errors = null,
        array $headers = [],
    ): JsonResponse {
        $body = [
            'type' => "https://api.tickethub.test/errors/{$slug}",
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, array_merge($headers, [
            'Content-Type' => 'application/problem+json',
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
