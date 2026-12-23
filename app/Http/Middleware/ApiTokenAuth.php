<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredToken = (string) env('DOCUFLOW_API_TOKEN', '');
        if ($configuredToken === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'API no configurada: falta DOCUFLOW_API_TOKEN.',
            ], 503);
        }

        $authorization = (string) $request->header('Authorization', '');
        $bearerToken = str_starts_with($authorization, 'Bearer ')
            ? trim(substr($authorization, 7))
            : '';
        $providedToken = (string) $request->header('X-API-TOKEN', $bearerToken);

        if (! hash_equals($configuredToken, $providedToken)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token API inválido o ausente.',
            ], 401);
        }

        return $next($request);
    }
}
