<?php

namespace App\Http\Middleware;

use App\Services\NodeMetricsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackNodeMetrics
{
    public function __construct(private readonly NodeMetricsService $metrics)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->is('health', 'up', 'build/*', 'favicon.ico')) {
            try {
                $this->metrics->recordRequest(gethostname() ?: 'app');
            } catch (Throwable) {
                // Jangan ganggu request utama apabila pencatatan metrik gagal.
            }
        }

        return $response;
    }
}
