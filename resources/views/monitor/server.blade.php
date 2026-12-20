@extends('layouts.monitor')

@section('title', 'Server monitor')

@section('content')
    <div class="row" id="stats"></div>

    <div class="card"><div class="card-header"><h3 class="card-title">Issues</h3></div>
        <div class="card-body p-0"><ul class="list-group list-group-flush" id="issues"></ul></div></div>

    <div class="card"><div class="card-header"><h3 class="card-title">nginx access log</h3></div>
        <div class="card-body p-0"><pre class="mon-log" id="log-nginx_access"></pre></div></div>
    <div class="card"><div class="card-header"><h3 class="card-title">nginx error log</h3></div>
        <div class="card-body p-0"><pre class="mon-log" id="log-nginx_error"></pre></div></div>
    <div class="card"><div class="card-header"><h3 class="card-title">php-fpm error log</h3></div>
        <div class="card-body p-0"><pre class="mon-log" id="log-php_fpm_error"></pre></div></div>
@endsection

@push('page_scripts')
<script>
    const tile = (label, value, cls = 'info') =>
        `<div class="col-6 col-md-3"><div class="small-box bg-${cls} mb-3"><div class="inner"><h3>${esc(value)}</h3><p>${esc(label)}</p></div></div></div>`;
    const gb = b => (b / 1073741824).toFixed(1) + ' GB';
    const pctClass = p => p >= 90 ? 'danger' : (p >= 75 ? 'warning' : 'success');
    const badge = {critical: 'danger', warning: 'warning', info: 'info'};

    startPolling(@json(route('monitor.server.data', [], false)), d => {
        const c = d.consumption;
        const days = Math.floor(c.uptime_seconds / 86400), hrs = Math.floor(c.uptime_seconds % 86400 / 3600);
        document.getElementById('stats').innerHTML =
            tile(`load 1/5/15m (${c.cpu_cores} cores)`, c.load.join(' / '), c.load[0] > c.cpu_cores ? 'warning' : 'success') +
            tile(`memory ${gb(c.memory.used)} / ${gb(c.memory.total)}`, c.memory.percent + '%', pctClass(c.memory.percent)) +
            tile(`disk ${gb(c.disk.used)} / ${gb(c.disk.total)}`, c.disk.percent + '%', pctClass(c.disk.percent)) +
            tile(`uptime · nginx ${c.processes.nginx} · php-fpm ${c.processes['php-fpm']} procs`, `${days}d ${hrs}h`, 'secondary');

        document.getElementById('issues').innerHTML = d.issues.length ? d.issues.map(i =>
            `<li class="list-group-item"><span class="badge badge-${badge[i.level] || 'secondary'}">${esc(i.level)}</span> ${esc(i.message)}</li>`
        ).join('') : '<li class="list-group-item text-success">No issues detected.</li>';

        for (const [key, lines] of Object.entries(d.logs)) {
            document.getElementById('log-' + key).textContent = lines.join('\n') || 'No lines (empty or not readable by the app).';
        }
    });
</script>
@endpush
