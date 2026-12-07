<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyIotApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cari kunci dari Header HTTP (X-API-KEY) atau parameter form (api_key)
        $apiKey = $request->header('X-API-KEY') ?? $request->input('api_key');
        
        // Ambil kunci valid dari file .env (dengan nilai default jika lupa disetting)
        $validKey = env('IOT_API_KEY', 'brmp_default_secret_123');

        // Jika kunci tidak cocok, tolak mentah-mentah!
        if ($apiKey !== $validKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses Ditolak! Kunci API (API Key) tidak valid atau tidak ditemukan.'
            ], 401);
        }

        return $next($request);
    }
}
