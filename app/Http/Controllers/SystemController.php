<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

final class SystemController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name'),
            'documentation' => '/docs/',
            'openapi' => '/openapi.yaml',
            'health' => '/up',
        ]);
    }
}
