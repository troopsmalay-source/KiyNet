@extends('layouts.kinet')

@section('page-title', 'Detail Cabang')

@section('content')
    <x-page-heading :title="$cabang->nama_cabang" description="Detail cabang, admin penanggung jawab, dan cakupan wilayah.">
        <a class="btn btn-outline-secondary" href="{{ route('admin.cabang-area.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
        @if (auth()->user()?->can('cabang.manage'))
            <a class="btn btn-primary" href="{{ route('admin.cabang-area.edit', $cabang) }}"><i class="bi bi-pencil"></i> Edit cabang</a>
        @endif
    </x-page-heading>

    <div class="row g-3 mb-4" aria-label="Ringkasan cabang">
        <div class="col-6 col-lg-4"><div class="panel-card h-100"><span class="panel-kicker">TOTAL PELANGGAN</span><h3 class="mb-0">{{ number_format($stats['pelanggan_total'], 0, ',', '.') }}</h3></div></div>
        <div class="col-6 col-lg-4"><div class="panel-card h-100"><span class="panel-kicker">PELANGGAN AKTIF</span><h3 class="mb-0">{{ number_format($stats['pelanggan_active'], 0, ',', '.') }}</h3></div></div>
        <div class="col-6 col-lg-4"><div class="panel-card h-100"><span class="panel-kicker">MITRA</span><h3 class="mb-0">{{ number_format($stats['mitra_total'], 0, ',', '.') }}</h3></div></div>
    </div>

    <section class="page-panel mb-3">
        <div class="row g-0">
            <div class="col-md-6 p-4 border-bottom">
                <span class="d-block mb-1 text-secondary small">Kode cabang</span>
                <strong class="table-primary-text">{{ $cabang->kode_cabang }}</strong>
            </div>
            <div class="col-md-6 p-4 border-bottom">
                <span class="d-block mb-1 text-secondary small">Status</span>
                <span class="badge text-bg-{{ $cabang->status === 'aktif' ? 'success' : 'secondary' }}">{{ ucfirst($cabang->status) }}</span>
            </div>
            <div class="col-md-6 p-4 border-bottom">
                <span class="d-block mb-1 text-secondary small">Admin cabang</span>
                <strong>{{ $cabang->admin?->name ?? '—' }}</strong>
                @if ($cabang->admin?->email)
                    <div class="text-muted small">{{ $cabang->admin->email }}</div>
                @endif
            </div>
            <div class="col-md-6 p-4 border-bottom">
                <span class="d-block mb-1 text-secondary small">Alamat</span>
                <strong>{{ $cabang->alamat ?: '—' }}</strong>
            </div>
            <div class="col-12 p-4">
                <span class="d-block mb-1 text-secondary small">Area coverage</span>
                @if ($cabang->area_coverage)
                    <div class="mb-0" style="white-space:pre-line">{{ $cabang->area_coverage }}</div>
                @else
                    <strong>—</strong>
                @endif
            </div>
        </div>
    </section>

    <section class="page-panel mb-3">
        <h3 class="h6 mb-3">Mitra pada cabang ini</h3>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Kode</th><th>Nama mitra</th><th>Area</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($cabang->mitra as $mitra)
                    <tr>
                        <td>{{ $mitra->kode_mitra }}</td>
                        <td><a href="{{ route('admin.mitra.show', $mitra) }}">{{ $mitra->nama_mitra }}</a></td>
                        <td>{{ $mitra->area ?: '—' }}</td>
                        <td>{{ ucfirst($mitra->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada mitra terhubung.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="page-panel">
        <h3 class="h6 mb-3">Pelanggan cabang (terbaru)</h3>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Kode</th><th>Nama pelanggan</th><th>Mitra</th><th>Nomor HP</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($pelanggan as $row)
                    <tr>
                        <td><a href="{{ route('admin.pelanggan.show', $row) }}">{{ $row->kode_pelanggan }}</a></td>
                        <td>{{ $row->nama_pelanggan }}</td>
                        <td>{{ $row->mitra?->nama_mitra ?? '—' }}</td>
                        <td>{{ $row->no_hp ?: '—' }}</td>
                        <td><span class="badge text-bg-secondary">{{ $row->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pelanggan pada cabang ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
