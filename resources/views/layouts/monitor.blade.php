<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Monitor') - {{ config('app.name') }}</title>
    <meta content='width=device-width, initial-scale=1' name='viewport'>
    <meta name="robots" content="noindex,nofollow">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.14.0/css/all.min.css"
          crossorigin="anonymous"/>
    <link href="{{ mix('css/app.css') }}" rel="stylesheet">
    <style>
        .mon-log { font-family: monospace; font-size: 12px; white-space: pre-wrap; word-break: break-all;
                   max-height: 320px; overflow: auto; background: #111; color: #ddd; padding: 8px; margin: 0; }
        .mon-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #28a745; }
        .mon-dot.paused { background: #6c757d; }
    </style>
</head>
<body class="hold-transition layout-top-nav">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand-md navbar-light navbar-white">
        <div class="container">
            <span class="navbar-brand"><i class="fas fa-heartbeat"></i> {{ config('app.name') }} Monitor</span>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link {{ Request::is('monitor/app') ? 'active font-weight-bold' : '' }}" href="{{ route('monitor.app') }}">App</a></li>
                <li class="nav-item"><a class="nav-link {{ Request::is('monitor/server') ? 'active font-weight-bold' : '' }}" href="{{ route('monitor.server') }}">Server</a></li>
                <li class="nav-item"><a class="nav-link {{ Request::is('monitor/aiops') ? 'active font-weight-bold' : '' }}" href="{{ route('monitor.aiops') }}">AIOps</a></li>
            </ul>
            <span class="ml-auto text-muted small"><span id="mon-dot" class="mon-dot"></span> <span id="mon-updated">loading…</span></span>
        </div>
    </nav>

    <div class="content-wrapper">
        <div class="content pt-3">
            <div class="container">
                @yield('content')
            </div>
        </div>
    </div>
</div>

<script>
    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    }

    // Polls `url` every 5s (paused while the tab is hidden) and passes the JSON to `render`.
    function startPolling(url, render) {
        const dot = document.getElementById('mon-dot');
        const updated = document.getElementById('mon-updated');

        async function tick() {
            if (document.hidden) { dot.classList.add('paused'); return; }
            try {
                const res = await fetch(url, {headers: {'Accept': 'application/json'}});
                if (!res.ok) throw new Error(res.status);
                render(await res.json());
                dot.classList.remove('paused');
                updated.textContent = 'updated ' + new Date().toLocaleTimeString();
            } catch (e) {
                dot.classList.add('paused');
                updated.textContent = 'update failed';
            }
        }

        tick();
        setInterval(tick, 5000);
        document.addEventListener('visibilitychange', tick);
    }
</script>
@stack('page_scripts')
</body>
</html>
