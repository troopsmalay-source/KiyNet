@extends('layouts.kinet')

@section('page-title', 'Detail Paket')

@push('styles')
    <link href="{{ asset('assets/css/paket-management.css') }}?v=2" rel="stylesheet">
@endpush

@section('content')
    <div class="paket-module">
        <nav class="dashboard-breadcrumb paket-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <a href="{{ route('admin.paket.index') }}">Paket Internet</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">{{ $paket->nama_paket }}</span>
        </nav>

        <x-page-heading :title="$paket->nama_paket" description="Detail paket: kecepatan, harga, pajak, promo, komisi, dan penggunaan.">
            <a class="btn btn-outline-secondary" href="{{ route('admin.paket.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
            <a class="btn btn-primary" href="{{ route('admin.paket.edit', $paket) }}"><i class="bi bi-pencil"></i> Edit paket</a>
        </x-page-heading>

        <section class="page-panel mb-3">
            <div class="row g-0">
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Kode paket</span>
                    <strong>{{ $paket->kode_paket }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Status</span>
                    <span class="status-badge {{ $paket->is_active ? 'is-active' : 'is-inactive' }}">{{ $paket->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Kecepatan</span>
                    <strong>{{ $paket->download_mbps ?: '-' }} / {{ $paket->upload_mbps ?: '-' }} Mbps</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Harga per bulan</span>
                    <strong>Rp {{ number_format((float) $paket->harga, 0, ',', '.') }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Harga promo</span>
                    @if ($paket->is_promo)
                        <span class="status-badge is-warning">Rp {{ number_format((float) ($paket->harga_promo ?? 0), 0, ',', '.') }}</span>
                        <span class="text-muted small">{{ $paket->promo_mulai?->locale('id')->translatedFormat('d M Y') ?? '...' }} s.d. {{ $paket->promo_selesai?->locale('id')->translatedFormat('d M Y') ?? '...' }}</span>
                    @else
                        <strong class="text-muted">Tidak ada</strong>
                    @endif
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Pajak</span>
                    <strong>{{ number_format((float) $paket->pajak_persen, 2, ',', '.') }}%</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Harga instalasi / perangkat</span>
                    <strong>Rp {{ number_format((float) $paket->harga_instalasi, 0, ',', '.') }} / Rp {{ number_format((float) $paket->biaya_perangkat, 0, ',', '.') }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Biaya tambahan / relokasi / denda</span>
                    <strong>Rp {{ number_format((float) $paket->biaya_tambahan, 0, ',', '.') }} / Rp {{ number_format((float) $paket->biaya_relokasi, 0, ',', '.') }} / Rp {{ number_format((float) $paket->denda_keterlambatan, 0, ',', '.') }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Komisi mitra</span>
                    <strong>Rp {{ number_format((float) $paket->komisi_mitra, 0, ',', '.') }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Profile jaringan / VLAN</span>
                    <strong>{{ $paket->profile_jaringan ?: '-' }} / {{ $paket->vlan_id ?: '-' }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Masa aktif / prorata</span>
                    <strong>{{ $paket->masa_aktif_hari }} hari / {{ $paket->prorata ? 'Ya' : 'Tidak' }}</strong>
                </div>
                <div class="col-md-4 p-4 border-bottom">
                    <span class="d-block mb-1 text-secondary small">Deskripsi</span>
                    <strong>{{ $paket->deskripsi ?: '—' }}</strong>
                </div>
            </div>
        </section>

        <section class="page-panel">
            <h3 class="h6 mb-3">Penggunaan paket</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 border rounded">
                        <span class="d-block text-secondary small">Langganan aktif</span>
                        <strong class="fs-4">{{ number_format($langgananAktif, 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 border rounded">
                        <span class="d-block text-secondary small">Total langganan</span>
                        <strong class="fs-4">{{ number_format($totalLangganan, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
            <p class="text-muted small mt-3 mb-0">Langganan menyimpan harga snapshot saat berlangganan; mengubah harga paket tidak memengaruhi tagihan yang sudah diterbitkan.</p>
        </section>
    </div>
@endsection
