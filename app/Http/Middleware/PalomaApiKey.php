<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PalomaApiKey
{
    /**
     * Paloma365 передаёт наш секретный ключ в заголовке X-Paloma-Key.
     * Ключ задаётся в .env: PALOMA_INCOMING_SECRET=...
     */
    public function handle(Request $request, Closure $next)
    {
        $secret = config('services.paloma.incoming_secret');

        if (!$secret || $request->header('X-Paloma-Key') !== $secret) {
            return response()->json([
                'code' => 403,
                'info' => 'Forbidden',
            ], 403);
        }

        return $next($request);
    }
}