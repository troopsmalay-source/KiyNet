@extends('layouts.kinet')

@section('page-title', 'Kanal Pembayaran')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}" rel="stylesheet">
@endpush

@section('content')
<div class="dashboard-page cst-module">
    <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span aria-current="page">Kanal Pembayaran</span>
    </nav>

    <div class="cst-card cst-toolbar">
        <div class="cst-toolbar-head">
            <div>
                <p class="cst-eyebrow">REGISTRY PAYMENT GATEWAY</p>
                <h2>Kanal Pembayaran</h2>
                <p>Kanal aktif dipakai saat membuat payment intent dan saat admin mencatat pelunasan. Nonaktifkan kanal untuk menyembunyikannya dari pilihan tanpa menghapus riwayat.</p>
            </div>
            <div class="cst-toolbar-actions">
                <span class="cst-btn cst-btn--ghost">
                    <i class="bi bi-check2-circle"></i> {{ $gateways->where('is_active', true)->count() }} aktif dari {{ $gateways->count() }} kanal
                </span>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="cst-card cst-table-card">
        <div class="cst-table-head">
            <div>
                <h3>Kanal terdaftar</h3>
                <p>Credential tidak pernah ditampilkan. Isi kolom credential hanya bila ingin mengganti; kosongkan untuk mempertahankan nilai tersimpan.</p>
            </div>
        </div>

        <div class="cst-table-scroll">
            <table class="table table-hover align-middle cst-table">
                <thead>
                    <tr>
                        <th>Kanal</th>
                        <th>Provider</th>
                        <th>Metode</th>
                        <th>Konfigurasi &amp; credential</th>
                        <th>Credential</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($gateways as $gateway)
                        <tr>
                            <td><strong>{{ $gateway->nama_kanal }}</strong></td>
                            <td>{{ $gateway->provider }}</td>
                            <td>
                                @forelse ($gateway->methods() as $method)
                                    <span class="badge bg-light text-dark">{{ $method }}</span>
                                @empty
                                    <span class="text-muted">belum ada metode</span>
                                @endforelse
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.gateways.update', $gateway) }}">
                                    @csrf
                                    @method('PUT')
                                    <textarea class="form-control font-monospace" id="konfigurasi-{{ $gateway->id }}" name="konfigurasi" rows="5" required
                                              aria-label="Konfigurasi {{ $gateway->nama_kanal }}">{{ json_encode($gateway->konfigurasi ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</textarea>
                                    @if ($isSuperAdmin)
                                        <label class="d-block mt-2 small" for="credential-{{ $gateway->id }}">Credential baru (opsional)</label>
                                        <input class="form-control" id="credential-{{ $gateway->id }}" name="credential" type="password"
                                               value="" autocomplete="new-password" placeholder="Kosongkan untuk mempertahankan">
                                        @if ($gateway->credential_encrypted !== null)
                                            <label class="d-flex align-items-center gap-2 mt-2 small">
                                                <input type="checkbox" name="hapus_credential" value="1">
                                                Hapus credential tersimpan
                                            </label>
                                        @endif
                                    @else
                                        <p class="mt-2 mb-0 small text-muted">Credential hanya bisa diubah super admin.</p>
                                    @endif
                                    <button class="cst-btn cst-btn--primary mt-2" type="submit">
                                        <i class="bi bi-save"></i> Simpan
                                    </button>
                                </form>
                            </td>
                            <td>
                                @if ($gateway->credential_encrypted !== null)
                                    <span class="badge bg-success">Tersimpan</span>
                                @else
                                    <span class="badge bg-secondary">Belum diset</span>
                                @endif
                            </td>
                            <td>
                                @if ($gateway->is_active)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.gateways.toggle', $gateway) }}">
                                    @csrf
                                    <button class="cst-btn" type="submit">
                                        <i class="bi bi-power"></i> {{ $gateway->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
