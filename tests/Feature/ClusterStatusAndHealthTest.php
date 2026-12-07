<?php

namespace Tests\Feature;

use App\Services\NodeMetricsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ClusterStatusAndHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_200_statelessly_without_session_cookie(): void
    {
        $response = $this->get('/health');

        $response->assertOk()->assertJson([
            'status' => 'ok',
            'database' => 'terhubung',
        ]);

        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_health_endpoint_returns_503_when_database_is_unreachable(): void
    {
        DB::shouldReceive('connection')
            ->once()
            ->andThrow(new RuntimeException('Database unreachable'));

        $response = $this->get('/health');

        $response->assertStatus(503)->assertJson([
            'status' => 'error',
            'database' => 'tidak terjangkau',
        ]);
    }

    public function test_info_dashboard_and_status_endpoint_report_active_and_inactive_nodes(): void
    {
        $metrics = app(NodeMetricsService::class);
        $metrics->recordRequest('app-live', now()->subSeconds(5));
        $metrics->recordRequest('app-live', now()->subSeconds(2));
        $metrics->recordRequest('app-dead', now()->subSeconds(45));

        $html = $this->get('/info');
        $html->assertOk();
        $html->assertSee('Dashboard Status Cluster');
        $html->assertSee('app-live');
        $html->assertSee('app-dead');
        $html->assertSee('sparkline-svg', false);

        $json = $this->getJson('/info/status');
        $json->assertOk();
        $json->assertJsonStructure([
            'current_node',
            'laravel',
            'php',
            'database' => ['ok', 'status', 'driver'],
            'cache' => ['ok', 'status', 'driver'],
            'session' => ['ok', 'status', 'driver'],
            'nodes',
        ]);

        $nodes = collect($json->json('nodes'))->keyBy('name');
        $this->assertTrue($nodes['app-live']['active']);
        $this->assertSame(2, $nodes['app-live']['total_requests']);
        $this->assertCount(60, $nodes['app-live']['per_minute']);
        $this->assertFalse($nodes['app-dead']['active']);
    }
}
