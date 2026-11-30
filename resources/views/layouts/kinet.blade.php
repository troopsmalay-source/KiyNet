<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', 'Dashboard') - KiNet eBilling</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script>
        try {
            const theme = window.localStorage.getItem('kinet.theme');
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
        } catch (error) {
            console.error('Preferensi tema tidak dapat dibaca:', error);
        }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="{{ asset('assets/css/kinet.css') }}?v=theme-3" rel="stylesheet">
    <link href="{{ asset('assets/css/dashboard.css') }}?v=25" rel="stylesheet">
    @stack('styles')
    <link href="{{ asset('assets/css/theme-mode.css') }}?v=3" rel="stylesheet">
    <link href="{{ asset('assets/css/select-refit.css') }}?v=2" rel="stylesheet">
    <link href="{{ asset('assets/css/modal-refit.css') }}?v=4" rel="stylesheet">
</head>
<body class="dashboard-view @yield('body-class')">
    <div class="app-shell">
        <x-sidebar />
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>
        <div class="app-main">
            <x-header />
            <main class="page-content">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="kinetToast" class="toast align-items-center border-0" role="status" aria-live="polite">
            <div class="d-flex">
                <div class="toast-body" data-toast-message></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="{{ asset('assets/js/kinet.js') }}?v=2" defer></script>
    <script src="{{ asset('assets/js/confirm-delete.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>
