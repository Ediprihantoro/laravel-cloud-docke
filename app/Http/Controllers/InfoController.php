<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Endpoint /info: menampilkan container mana yang sedang melayani request
 * dan status koneksi database. Berguna untuk demo load balancing.
 */
class InfoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $connection = config('database.default');

        try {
            DB::connection()->getPdo();
            $status = 'terhubung';
        } catch (Throwable) {
            $status = 'gagal terhubung';
        }

        return response()->json(
            [
                'container' => gethostname(),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
                'database' => [
                    'status' => $status,
                    'driver' => $connection,
                    'host' => config("database.connections.{$connection}.host"),
                    'nama' => config("database.connections.{$connection}.database"),
                ],
                'waktu_server' => now()->toIso8601String(),
            ],
            200,
            [],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
