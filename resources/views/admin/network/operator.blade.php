@extends('layouts.kinet')

@section('page-title', 'Panel Operator Jaringan')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
    <link href="{{ asset('assets/css/settings.css') }}?v=5" rel="stylesheet">
    <link href="{{ asset('assets/css/dashboard-modular.css') }}?v=1" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module settings-module operator-module">
        @php $networkHome = \App\Domain\Network\Support\NetworkMenu::homeFor(auth()->user(), 'admin.network.operator'); @endphp
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            @if ($networkHome)
                <a href="{{ route($networkHome) }}">Jaringan &amp; RADIUS</a>
            @else
                <span>Jaringan &amp; RADIUS</span>
            @endif
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Panel operator</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Panel Operator Jaringan" description="Sesi berjalan, backlog outbox, dan permintaan ulang perintah yang gagal. Zona waktu pemakaian: {{ $usageTimezone }}.">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.settings.edit') }}"><i class="bi bi-gear"></i> Pengaturan</a>
            </x-page-heading>

            <x-network.tabs active="operator" />

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @if ($missingNas['total'] > 0)
            <div class="alert alert-warning" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> {{ number_format($missingNas['total'], 0, ',', '.') }} assignment tanpa NAS</div>
                <p class="mb-2">Perintah provision, suspend, restore, dan disconnect untuk langganan ini tidak punya target perangkat, jadi tidak akan pernah sampai ke router.</p>
                <ul class="mb-2 small">
                    @foreach ($missingNas['items'] as $assignment)
                        <li>
                            <a href="{{ route('admin.langganan.edit', $assignment->subscription_id) }}">Langganan #{{ $assignment->subscription_id }}</a>
                            — <code>{{ $assignment->pppoe_username }}</code>
                        </li>
                    @endforeach
                </ul>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.network.routers.index') }}">Daftarkan NAS</a>
            </div>
        @endif

        <div class="cst-module">
        <div class="dash-stat-grid dash-cols-4">
            <x-dashboard.stat-tile label="Sesi Aktif" :value="number_format($counts['active'], 0, ',', '.')" meta="PPPoE berjalan" tone="info" icon="bi-broadcast" />
            <x-dashboard.stat-tile label="Sesi Stale" :value="number_format($counts['stale'], 0, ',', '.')" meta="Stop tidak diterima" tone="warning" icon="bi-exclamation-triangle" />
            <x-dashboard.stat-tile label="Outbox Pending" :value="number_format($counts['pending'], 0, ',', '.')" meta="Menunggu diproses" tone="warning" icon="bi-hourglass-split" />
            <x-dashboard.stat-tile label="Dead Letter" :value="number_format($counts['dead'], 0, ',', '.')" meta="Gagal permanen" tone="danger" icon="bi-exclamation-octagon" />
        </div>

        <section class="set-panel cst-card cst-table-card mitra-table-panel mt-3">
            <header class="cst-table-head mitra-table-heading">
                <div>
                    <h3><i class="bi bi-broadcast"></i> Sesi aktif &amp; stale</h3>
                    <p>Sesi PPPoE yang sedang berjalan dan yang belum menerima stop.</p>
                </div>
                <span class="set-badge set-badge--neutral">25 terbaru</span>
            </header>
            <div class="cst-table-scroll">
                <table class="cst-table">
                    <thead>
                        <tr><th>Username</th><th>NAS</th><th>Mulai</th><th>Sample terakhir</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr>
                                <td><code>{{ $session->username }}</code></td>
                                <td>
                                    @if ($session->nasDevice)
                                        <a href="{{ route('admin.network.routers.index') }}#nas-{{ $session->nasDevice->id }}">{{ $session->nasDevice->code }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $session->start_at?->timezone($usageTimezone)->format('d/m/Y H:i') ?? '—' }}</td>
                                <td>{{ $session->last_sample_at?->timezone($usageTimezone)->format('d/m/Y H:i') ?? '—' }}</td>
                                <td><span class="badge bg-{{ $session->status === 'stale' ? 'warning text-dark' : 'info text-dark' }}">{{ $session->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada sesi berjalan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="set-panel cst-card cst-table-card mitra-table-panel mt-3">
            <header class="cst-table-head mitra-table-heading">
                <div>
                    <h3><i class="bi bi-envelope-dash"></i> Outbox sinkronisasi</h3>
                    <p>Perintah provision ke router; gagal dapat diulang dari sini.</p>
                </div>
            </header>
            <div class="cst-table-scroll">
                <table class="cst-table">
                    <thead>
                        <tr><th>#</th><th>Perintah</th><th>Status</th><th>Percobaan</th><th>Error terakhir</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($outbox as $command)
                            <tr>
                                <td>{{ $command->id }}</td>
                                <td>{{ $command->command_type }} <span class="text-muted">({{ $command->aggregate_type }} #{{ $command->aggregate_id }})</span></td>
                                <td>
                                    <span class="badge bg-{{ $command->status === 'dead_letter' ? 'danger' : ($command->status === 'succeeded' ? 'success' : 'secondary') }}">{{ $command->status }}</span>
                                </td>
                                <td>{{ $command->attempts }}</td>
                                <td class="small text-muted">{{ \Illuminate\Support\Str::limit((string) $command->last_error, 80) ?: '—' }}</td>
                                <td class="text-end">
                                    @if (in_array($command->status, ['failed', 'dead_letter'], true))
                                        <form method="POST" action="{{ route('admin.network.outbox.retry', $command) }}">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-arrow-clockwise"></i> Ulangi</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Outbox kosong.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="set-panel cst-card cst-table-card mitra-table-panel mt-3">
            <header class="cst-table-head mitra-table-heading">
                <div>
                    <h3><i class="bi bi-clock-history"></i> Audit terakhir</h3>
                    <p>Jejak aksi operator pada perangkat dan sesi jaringan.</p>
                </div>
            </header>
            <div class="cst-table-scroll">
                <table class="cst-table">
                    <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>Hasil</th></tr></thead>
                    <tbody>
                        @forelse ($audits as $audit)
                            <tr>
                                <td>{{ $audit->created_at?->timezone($usageTimezone)->format('d/m/Y H:i') }}</td>
                                <td>{{ $audit->actor_type }}{{ $audit->actor_id ? ' #'.$audit->actor_id : '' }}</td>
                                <td>{{ $audit->action }}</td>
                                <td>{{ $audit->entity_type }} #{{ $audit->entity_id }}</td>
                                <td>{{ $audit->result }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        </div>
        </section>
    </div>
@endsection
