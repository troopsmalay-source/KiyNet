@extends('layouts.kinet')

@section('page-title', 'Pemakaian Mitra')

@push('styles')
    <link href="{{ asset('assets/css/dashboard-modular.css') }}?v=1" rel="stylesheet">
@endpush

@section('content')
    <div class="dashboard-page dashboard-modular">
        @php $networkHome = \App\Domain\Network\Support\NetworkMenu::homeFor(auth()->user(), 'admin.network.partner'); @endphp
        <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
            @if ($networkHome)
                <a href="{{ route($networkHome) }}">Jaringan &amp; RADIUS</a>
            @else
                <span>Jaringan &amp; RADIUS</span>
            @endif
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Pemakaian mitra</span>
        </nav>

        <section class="dash-intro">
            <div>
                <p class="dash-eyebrow">READ-ONLY</p>
                <h2>Pemakaian &amp; throughput mitra</h2>
                <p>Data {{ $from->toDateString() }} – {{ $to->toDateString() }} dengan batas hari <strong>{{ $usageTimezone }}</strong>.</p>
            </div>
            @if ($partnerId !== null && auth()->user()?->hasRole(['super_admin', 'admin']))
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.mitra.edit', $partnerId) }}"><i class="bi bi-person-badge"></i> Data mitra</a>
            @endif
        </section>

        <x-network.tabs active="partner" />

        <form class="card mb-4" method="GET" action="{{ route('admin.network.partner') }}">
            <div class="card-body d-flex flex-wrap gap-3 align-items-end">
                @if ($partners->isNotEmpty())
                    <div>
                        <label class="form-label" for="mitra">Mitra</label>
                        <select class="form-select" id="mitra" name="mitra">
                            @foreach ($partners as $partner)
                                <option value="{{ $partner->id }}" @selected($partnerId === $partner->id)>{{ $partner->kode_mitra }} — {{ $partner->nama_mitra }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="form-label" for="from">Dari</label>
                    <input class="form-control" id="from" name="from" type="date" value="{{ $from->toDateString() }}">
                </div>
                <div>
                    <label class="form-label" for="to">Sampai</label>
                    <input class="form-control" id="to" name="to" type="date" value="{{ $to->toDateString() }}">
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
            </div>
        </form>

        @if ($partnerId === null)
            <div class="alert alert-info">Pilih mitra untuk melihat pemakaian.</div>
        @elseif ($usage === null)
            <div class="alert alert-secondary">Belum ada data pemakaian untuk mitra ini pada rentang tanggal tersebut.</div>
        @else
            <div class="dash-stat-grid dash-cols-3 mb-4">
                <x-dashboard.stat-tile label="Upload" :value="number_format($usage->uploadBytes / 1073741824, 2, ',', '.') . ' GB'" meta="Total unggah" tone="info" icon="bi-arrow-up-circle" />
                <x-dashboard.stat-tile label="Download" :value="number_format($usage->downloadBytes / 1073741824, 2, ',', '.') . ' GB'" meta="Total unduh" tone="success" icon="bi-arrow-down-circle" />
                <x-dashboard.stat-tile label="Puncak" :value="number_format((float) ($usage->peakDownloadMbps ?? 0), 2, ',', '.') . ' Mbps'" meta="Throughput unduh tertinggi" tone="warning" icon="bi-speedometer2" />
            </div>

            <section class="card mb-4">
                <div class="card-header d-flex justify-content-between">
                    <strong>Pemakaian harian</strong>
                    <span class="badge bg-{{ $usage->completeness === 'complete' ? 'success' : 'warning text-dark' }}">{{ $usage->completeness }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Tanggal</th><th class="text-end">Upload</th><th class="text-end">Download</th><th class="text-end">Total</th><th>Kelengkapan</th></tr></thead>
                        <tbody>
                            @forelse ($usage->daily as $row)
                                <tr>
                                    <td>{{ $row['usage_date'] }}</td>
                                    <td class="text-end">{{ number_format($row['upload_bytes'] / 1048576, 2, ',', '.') }} MB</td>
                                    <td class="text-end">{{ number_format($row['download_bytes'] / 1048576, 2, ',', '.') }} MB</td>
                                    <td class="text-end">{{ number_format($row['total_bytes'] / 1048576, 2, ',', '.') }} MB</td>
                                    <td>{{ $row['completeness'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada rollup harian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><strong>Throughput (queue sample)</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Waktu</th><th class="text-end">Download (Mbps)</th><th class="text-end">Upload (Mbps)</th></tr></thead>
                        <tbody>
                            @forelse (($throughput?->samples ?? []) as $sample)
                                <tr>
                                    <td>{{ $sample['sampled_at'] }}</td>
                                    <td class="text-end">{{ number_format((float) $sample['download_mbps'], 2, ',', '.') }}</td>
                                    <td class="text-end">{{ number_format((float) $sample['upload_mbps'], 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada sample queue.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
