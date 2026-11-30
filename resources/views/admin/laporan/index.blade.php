@extends('layouts.kinet')

@section('page-title', 'Laporan')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Laporan</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Laporan" description="Rekap penagihan per periode dan distribusi status invoice, langsung dari data tagihan."/>

            <section class="mitra-summary-grid" aria-label="Distribusi status tagihan">
                @foreach ([
                    'draft' => ['Draft', 'is-gray', 'bi-file-earmark'],
                    'belum_bayar' => ['Belum dibayar', 'is-blue', 'bi-hourglass-split'],
                    'sebagian' => ['Dibayar sebagian', 'is-purple', 'bi-pie-chart'],
                    'lunas' => ['Lunas', 'is-green', 'bi-check2-circle'],
                    'dibatalkan' => ['Dibatalkan', 'is-gray', 'bi-slash-circle'],
                ] as $status => [$label, $tone, $icon])
                    @php $row = $byStatus->get($status); @endphp
                    <div class="mitra-summary-card">
                        <span class="mitra-summary-icon {{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                        <span class="mitra-summary-copy">
                            <span>{{ $label }}</span>
                            <strong>{{ number_format($row->jumlah ?? 0, 0, ',', '.') }}</strong>
                            <small>Rp {{ number_format((float) ($row->nilai ?? 0), 0, ',', '.') }}</small>
                        </span>
                    </div>
                @endforeach
            </section>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Rekap penagihan per periode">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Rekap penagihan per periode</h3>
                            <p>Jumlah invoice, nilai terbit, dibayar, dan sisa piutang tiap periode. Sumber: tabel tagihan.</p>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr>
                                    <th>Periode</th>
                                    <th class="text-end">Jumlah invoice</th>
                                    <th class="text-end">Nilai terbit</th>
                                    <th class="text-end">Nilai dibayar</th>
                                    <th class="text-end">Sisa piutang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($periods as $period)
                                    <tr>
                                        <td>{{ $period->periode }}</td>
                                        <td class="text-end">{{ number_format($period->jumlah, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp {{ number_format((float) $period->terbit, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp {{ number_format((float) $period->dibayar, 0, ',', '.') }}</td>
                                        <td class="text-end">Rp {{ number_format((float) $period->sisa, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data tagihan.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-end">{{ number_format($totals['invoice'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($totals['terbit'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($totals['dibayar'], 0, ',', '.') }}</td>
                                    <td class="text-end">Rp {{ number_format($totals['piutang'], 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>
@endsection
