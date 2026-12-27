<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            return new JsonResponse([
                'success' => false,
                'message' => 'Akses hanya diperbolehkan untuk administrator.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
