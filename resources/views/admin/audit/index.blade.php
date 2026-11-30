@extends('layouts.kinet')

@section('page-title', 'Audit Log')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Audit Log</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Audit Log" description="Jejak aktivitas pengguna di seluruh modul."/>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Audit log">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Audit Log</h3>
                            <p>Riwayat aktivitas pengguna berdasarkan modul dan aksi.</p>
                        </div>
                        <form class="mitra-table-tools" method="GET" action="{{ route('admin.audit.index') }}">
                            <label class="mitra-status-filter">
                                <span>Modul</span>
                                <select class="form-select" id="filter-module" name="module" aria-label="Filter modul">
                                    <option value="">Semua modul</option>
                                    @foreach ($modules as $module)
                                        <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $module }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="mitra-search">
                                <span>Aksi</span>
                                <input class="form-control" id="filter-action" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="mis. payment" autocomplete="off">
                            </label>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
                        </form>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $row)
                                    <tr>
                                        <td class="text-nowrap">{{ $row->created_at?->format('d M Y H:i') ?? '-' }}</td>
                                        <td>{{ $row->user?->name ?? '-' }}</td>
                                        <td>{{ $row->modul }}</td>
                                        <td>{{ $row->aksi }}</td>
                                        <td>{{ $row->deskripsi }}</td>
                                        <td>{{ $row->ip_address ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada aktivitas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-3">
                        <span class="text-muted small">Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ number_format($rows->total(), 0, ',', '.') }} log</span>
                        {{ $rows->links() }}
                    </div>
                </section>
            </div>
        </section>
    </div>
@endsection
