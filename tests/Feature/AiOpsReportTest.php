<?php

namespace Tests\Feature;

use App\Models\MonitorRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiOpsReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_and_empty_report_load(): void
    {
        $this->get('/monitor/aiops')->assertOk();
        $this->getJson('/monitor/aiops/data')->assertOk()->assertJsonStructure(['summary', 'logs' => ['patterns', 'routes'], 'incidents']);
    }

    public function test_5xx_spike_creates_an_incident_with_a_cause(): void
    {
        foreach (range(1, 10) as $i) {
            MonitorRequest::create(['method' => 'GET', 'path' => '/items', 'route_name' => 'items.index', 'status' => $i <= 5 ? 500 : 200, 'duration_ms' => 20, 'memory_kb' => 1000]);
        }

        $incident = collect($this->getJson('/monitor/aiops/data')->json('incidents'))->firstWhere('title', '5xx error spike: 50% of requests in the last 15 min');

        $this->assertNotNull($incident);
        $this->assertNotEmpty($incident['causes']);
    }
}
