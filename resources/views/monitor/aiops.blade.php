@extends('layouts.monitor')

@section('title', 'AIOps report')

@section('content')
    <div class="callout callout-info" id="summary">Analysing…</div>

    <h5>AI Incident Investigation</h5>
    <div id="incidents" class="mb-3"></div>

    <h5>Root Cause Analysis</h5>
    <div id="rca" class="mb-3"></div>

    <h5>AI Logs Analysis</h5>
    <div class="row">
        <div class="col-md-5">
            <div class="card"><div class="card-header"><h3 class="card-title">Responses (last hour)</h3></div>
                <div class="card-body" id="classes"></div></div>
            <div class="card"><div class="card-header"><h3 class="card-title">Recurring log patterns</h3></div>
                <div class="card-body p-0"><table class="table table-sm mb-0" id="patterns"></table></div></div>
        </div>
        <div class="col-md-7">
            <div class="card"><div class="card-header"><h3 class="card-title">Route behaviour (last hour)</h3></div>
                <div class="card-body p-0"><table class="table table-sm mb-0" id="routes"></table></div></div>
        </div>
    </div>
    <p class="text-muted small">Rule-based analysis of the monitoring data. It runs on this server and sends nothing to external services.</p>
@endsection

@push('page_scripts')
<script>
    const sev = {critical: 'danger', warning: 'warning', info: 'info'};
    const conf = {high: 'danger', medium: 'warning', low: 'secondary'};

    startPolling(@json(route('monitor.aiops.data', [], false)), d => {
        document.getElementById('summary').textContent = d.summary;

        document.getElementById('incidents').innerHTML = d.incidents.length ? d.incidents.map(i =>
            `<div class="card card-outline card-${sev[i.severity]} mb-2"><div class="card-body py-2">
             <span class="badge badge-${sev[i.severity]}">${esc(i.severity)}</span> <b>${esc(i.title)}</b>
             ${i.since ? `<small class="text-muted"> · since ${esc(new Date(i.since).toLocaleString())}</small>` : ''}
             <ul class="mb-0 small">${i.evidence.map(e => `<li>${esc(e)}</li>`).join('')}</ul></div></div>`).join('')
            : '<p class="text-muted">No incidents 🎉</p>';

        document.getElementById('rca').innerHTML = d.incidents.length ? d.incidents.map(i =>
            `<div class="card mb-2"><div class="card-header py-2"><b>${esc(i.title)}</b></div><div class="card-body p-0">
             <table class="table table-sm mb-0">${i.causes.map(c =>
                `<tr><td style="width:90px"><span class="badge badge-${conf[c.confidence]}">${esc(c.confidence)}</span></td>
                 <td><b>${esc(c.cause)}</b><br><small>${esc(c.why)}</small><br><small class="text-success">Action: ${esc(c.action)}</small></td></tr>`).join('')}</table>
             </div></div>`).join('') : '<p class="text-muted">Nothing to analyse.</p>';

        const L = d.logs;
        document.getElementById('classes').innerHTML = Object.keys(L.status_classes).length
            ? Object.entries(L.status_classes).map(([k, v]) => `<span class="badge badge-${k === '5xx' ? 'danger' : k === '4xx' ? 'warning' : 'success'} mr-2">${esc(k)}: ${esc(v)}</span>`).join('')
            : '<span class="text-muted">No requests.</span>';
        document.getElementById('patterns').innerHTML = L.patterns.length ? L.patterns.map(p =>
            `<tr><td><span class="badge badge-secondary">${esc(p.count)}×</span> <small class="text-muted">${esc(p.source)}</small><br><small>${esc(p.sample)}</small></td></tr>`).join('')
            : '<tr><td class="text-muted">No log lines.</td></tr>';
        document.getElementById('routes').innerHTML = '<tr><th>Route</th><th>Req</th><th>5xx</th><th>4xx</th><th>avg ms</th><th>p95 ms</th></tr>' +
            L.routes.map(r => `<tr><td>${esc(r.route)}</td><td>${esc(r.requests)}</td><td>${esc(r.errors_5xx)}</td><td>${esc(r.errors_4xx)}</td><td>${esc(r.avg_ms)}</td><td>${esc(r.p95_ms)}</td></tr>`).join('');
    });
</script>
@endpush
