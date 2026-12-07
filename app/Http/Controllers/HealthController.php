<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Endpoint /health: stateless (tanpa session & tanpa CSRF) untuk Docker & load balancer.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $node = gethostname() ?: 'app';

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'node' => $node,
                'database' => 'terhubung',
                'timestamp' => now()->toIso8601String(),
            ], 200);
        } catch (Throwable) {
            return response()->json([
                'status' => 'error',
                'node' => $node,
                'database' => 'tidak terjangkau',
                'timestamp' => now()->toIso8601String(),
            ], 503);
        }
    }
}
