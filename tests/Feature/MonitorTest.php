<?php

namespace Tests\Feature;

use App\Models\MonitorError;
use App\Models\MonitorRequest;
use App\Services\ErrorRecorder;
use App\Services\Redactor;
use App\Services\ServerStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_and_data_are_public(): void
    {
        foreach (['/monitor/app', '/monitor/server', '/monitor/app/data', '/monitor/server/data'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/monitor')->assertRedirect('/monitor/app');
    }

    public function test_requests_are_recorded_without_query_string_but_monitor_and_health_are_skipped(): void
    {
        $this->get('/login?token=secret123');
        $this->get('/health');
        $this->get('/monitor/app/data');

        $this->assertSame(1, MonitorRequest::count());
        $row = MonitorRequest::first();
        $this->assertSame('/login', $row->path);
        $this->assertSame(200, $row->status);
    }

    public function test_same_exception_is_grouped_by_fingerprint(): void
    {
        $make = fn () => new \RuntimeException('boom for user a@b.com');
        // same file/line => same fingerprint
        foreach ([1, 2] as $_) {
            ErrorRecorder::record($make());
        }

        $this->assertSame(1, MonitorError::count());
        $this->assertSame(2, MonitorError::first()->occurrences);
        $this->assertStringNotContainsString('a@b.com', MonitorError::first()->message);
    }

    public function test_redaction(): void
    {
        $out = Redactor::text('GET /x?token=abc a@b.com password=hunter2 /var/www/secret/file.php');
        $this->assertStringNotContainsString('abc', $out);
        $this->assertStringNotContainsString('a@b.com', $out);
        $this->assertStringNotContainsString('hunter2', $out);
        $this->assertStringNotContainsString('/var/www', $out);
        $this->assertSame('10.0.0.*', Redactor::ip('10.0.0.7'));
    }

    public function test_tail_handles_missing_file_and_returns_last_lines(): void
    {
        $stats = new ServerStats();
        $this->assertSame([], $stats->tail('/nonexistent/file.log'));

        $file = tempnam(sys_get_temp_dir(), 'mon');
        file_put_contents($file, implode("\n", range(1, 100)) . "\n");
        $this->assertSame(['99', '100'], $stats->tail($file, 2));
        unlink($file);

        $empty = tempnam(sys_get_temp_dir(), 'mon');
        $this->assertSame([], $stats->tail($empty));
        unlink($empty);
    }
}
