@extends('layouts.kinet')

@section('page-title', 'Pajak')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Pajak</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Pajak" description="Rekapitulasi pajak bulanan & setoran e-Billing DJP.">
                <form method="GET" action="{{ route('admin.pajak.index') }}" class="d-flex gap-2 align-items-end">
                    <label class="mitra-status-filter" style="margin:0">
                        <span>Periode rekap</span>
                        <select class="form-select" name="periode" onchange="this.form.submit()" aria-label="Periode rekap pajak">
                            @if (! $periodes->contains($periode))
                                <option value="{{ $periode }}" selected>{{ $periode }}</option>
                            @endif
                            @foreach ($periodes as $p)
                                <option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                    </label>
                    <a href="{{ route('admin.pajak.rekap', ['periode' => $periode]) }}" target="_blank" class="btn btn-primary">
                        <i class="bi bi-printer"></i> Cetak PDF
                    </a>
                </form>
            </x-page-heading>

            {{-- Rekapitulasi Pendapatan Bruto (Pelanggan Mandiri & Mitra) --}}
            <div class="cst-module mb-3">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Rekapitulasi pendapatan bruto">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>1. Rekapitulasi Pendapatan Bruto</h3>
                            <p>Tagihan lunas periode {{ $periode }} dipisah per sumber (mandiri & mitra), termasuk hak komisi mitra.</p>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Sumber Pendapatan / Skema</th>
                                    <th class="text-end">Jml Pelanggan</th>
                                    <th class="text-end">Tagihan Bruto (Rp)</th>
                                    <th class="text-end">Komisi Mitra (Rp)</th>
                                    <th class="text-end">Omzet Bersih (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($rekap['sources'] as $i => $src)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $src['label'] }}</td>
                                        <td class="text-end">{{ number_format($src['jumlah'], 0, ',', '.') }}</td>
                                        <td class="text-end">{{ number_format($src['bruto'], 0, ',', '.') }}</td>
                                        <td class="text-end">{{ number_format($src['komisi'], 0, ',', '.') }}</td>
                                        <td class="text-end">{{ number_format($src['omzet_bersih'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada tagihan lunas pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2">Total Rekapitulasi Bulanan</td>
                                    <td class="text-end">{{ number_format($rekap['total']['jumlah'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['total']['komisi'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['total']['omzet_bersih'], 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Rincian Perhitungan Setoran e-Billing DJP --}}
            <div class="cst-module mb-3">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Rincian setoran e-Billing">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>2. Rincian Setoran e-Billing DJP</h3>
                            <p>Perkiraan pajak terutang periode {{ $periode }}. Sesuaikan status PKP/Non-PKP saat membuat kode billing di Coretax.</p>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr>
                                    <th>Jenis Pajak</th>
                                    <th>KAP - KJS</th>
                                    <th>Dasar Perhitungan</th>
                                    <th class="text-end">Dasar Pajak (Rp)</th>
                                    <th class="text-end">Pajak Terutang (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>PPh Final UMKM (0,5%) — Setor Sendiri</td>
                                    <td>411128 - 420</td>
                                    <td>0,5% × Total Omzet Bruto Usaha (PP 55/2022)</td>
                                    <td class="text-end">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['setoran']['pph_final'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>PPh Pasal 23 (2%) — Komisi Mitra Badan</td>
                                    <td>411124 - 104</td>
                                    <td>2% × Komisi/Fee yang dibayarkan ke Mitra PT/CV</td>
                                    <td class="text-end">{{ number_format($rekap['total']['komisi'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['setoran']['pph23'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>PPh Pasal 21 — Komisi Mitra Perorangan</td>
                                    <td>411121 - 100</td>
                                    <td>Tarif Pasal 17 / TER × Komisi Mitra Perorangan</td>
                                    <td class="text-end">0</td>
                                    <td class="text-end">{{ number_format($rekap['setoran']['pph21'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>PPN Dalam Negeri (11%) — Khusus PKP</td>
                                    <td>411211 - 100</td>
                                    <td>(11% × DPP Keluaran) − PPN Masukan Bandwidth</td>
                                    <td class="text-end">{{ number_format($rekap['total']['bruto'], 0, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format($rekap['setoran']['ppn'], 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="4">Total Pajak Wajib Disetor via e-Billing Bulan Ini</td>
                                    <td class="text-end">Rp {{ number_format($rekap['setoran']['total'], 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <section class="mitra-summary-grid" aria-label="Ringkasan data pajak">
                <button class="mitra-summary-card is-selected" type="button" data-pajak-status-card="" aria-pressed="true">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-receipt"></i></span>
                    <span class="mitra-summary-copy"><span>Total penyampaian</span><strong>{{ number_format($stats['total'], 0, ',', '.') }}</strong><small>Semua penyampaian pajak</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-pajak-status-card="submitted" aria-pressed="false">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-send-check"></i></span>
                    <span class="mitra-summary-copy"><span>Diajukan</span><strong>{{ number_format($stats['submitted'], 0, ',', '.') }}</strong><small>Menunggu persetujuan</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-pajak-status-card="approved" aria-pressed="false">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-patch-check"></i></span>
                    <span class="mitra-summary-copy"><span>Disetujui</span><strong>{{ number_format($stats['approved'], 0, ',', '.') }}</strong><small>Penyampaian disetujui</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <div class="mitra-summary-card mitra-summary-total">
                    <span class="mitra-summary-icon is-purple"><i class="bi bi-cash-coin"></i></span>
                    <span class="mitra-summary-copy"><span>Nilai pajak</span><strong>Rp {{ number_format($stats['tax_amount'], 0, ',', '.') }}</strong><small>Diajukan + disetujui</small></span>
                </div>
            </section>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar penyampaian pajak">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Daftar penyampaian pajak</h3>
                            <p>Cari berdasarkan mitra, kategori, atau periode pajak.</p>
                        </div>
                        <div class="mitra-table-tools">
                            <label class="mitra-search">
                                <span>Cari pajak</span>
                                <input class="form-control" type="search" id="pajakSearch" placeholder="Mitra, kategori, atau periode" autocomplete="off">
                            </label>
                            <label class="mitra-status-filter">
                                <span>Status pajak</span>
                                <select class="form-select" id="pajakStatusFilter" aria-label="Filter status pajak">
                                    <option value="">Semua status</option>
                                    <option value="draft">Draft</option>
                                    <option value="submitted">Diajukan</option>
                                    <option value="approved">Disetujui</option>
                                    <option value="rejected">Ditolak</option>
                                    <option value="changes_requested">Perlu revisi</option>
                                </select>
                            </label>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="pajak" data-ajax-url="{{ route('admin.pajak.index') }}">
                            <thead><tr><th>Mitra</th><th>Kategori</th><th>Periode</th><th>Bruto</th><th>Pajak</th><th>Status</th><th>Diajukan</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>
@endsection
