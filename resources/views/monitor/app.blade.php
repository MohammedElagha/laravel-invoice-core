@extends('layouts.monitor')

@section('title', 'App monitor')

@section('content')
    <div class="row" id="stats"></div>

    <div class="row">
        <div class="col-md-6">
            <div class="card"><div class="card-header"><h3 class="card-title">New bugs (last 24h)</h3></div>
                <div class="card-body p-0"><table class="table table-sm mb-0" id="new-errors"></table></div></div>
        </div>
        <div class="col-md-6">
            <div class="card"><div class="card-header"><h3 class="card-title">Most repeated bugs</h3></div>
                <div class="card-body p-0"><table class="table table-sm mb-0" id="top-errors"></table></div></div>
        </div>
    </div>

    <div class="card"><div class="card-header"><h3 class="card-title">Access log (last 100 requests)</h3></div>
        <div class="card-body p-0"><pre class="mon-log" id="access-log"></pre></div></div>

    <div class="card"><div class="card-header"><h3 class="card-title">Application error log (laravel.log)</h3></div>
        <div class="card-body p-0"><pre class="mon-log" id="error-log"></pre></div></div>
@endsection

@push('page_scripts')
<script>
    const tile = (label, value, cls = 'info') =>
        `<div class="col-6 col-md-3"><div class="small-box bg-${cls} mb-3"><div class="inner"><h3>${esc(value)}</h3><p>${esc(label)}</p></div></div></div>`;

    const errorRows = list => list.length ? list.map(e =>
        `<tr><td><b>${esc(e.class)}</b> <span class="badge badge-danger">${esc(e.occurrences)}×</span><br>
         <small>${esc(e.message)}</small><br><small class="text-muted">${esc(e.location)} · ${esc(e.last_path || '-')} · last ${esc(new Date(e.last_seen_at).toLocaleString())}</small></td></tr>`
    ).join('') : '<tr><td class="text-muted">None 🎉</td></tr>';

    startPolling(@json(route('monitor.app.data', [], false)), d => {
        const c = d.consumption;
        document.getElementById('stats').innerHTML =
            tile('requests / min', c.requests_last_minute) +
            tile('5xx error rate (1h)', c.error_rate_percent + '%', c.error_rate_percent > 5 ? 'danger' : 'success') +
            tile('latency p50 / p95 (ms)', c.p50_ms + ' / ' + c.p95_ms, c.p95_ms > 1000 ? 'warning' : 'info') +
            tile('avg memory / request', (c.avg_memory_kb / 1024).toFixed(1) + ' MB', 'secondary');
        document.getElementById('new-errors').innerHTML = errorRows(d.new_errors);
        document.getElementById('top-errors').innerHTML = errorRows(d.top_errors);
        document.getElementById('access-log').innerHTML = d.access_log.length ? d.access_log.map(r =>
            esc(`${new Date(r.time).toLocaleTimeString()}  ${r.ip || '-'}  ${r.method} ${r.path}  ${r.status}  ${r.duration_ms}ms`)).join('\n') : 'No requests recorded yet.';
        document.getElementById('error-log').textContent = d.error_log.join('\n') || 'No log lines.';
    });
</script>
@endpush
