@extends('layouts.kinet')

@section('page-title', 'Dashboard')

@push('styles')
    <link href="{{ asset('assets/css/dashboard-modular.css') }}?v=10" rel="stylesheet">
@endpush

@section('content')
    <div class="dashboard-page dashboard-modular">
        <nav class="dashboard-breadcrumb" aria-label="Breadcrumb">
            <span>Beranda</span>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Dashboard</span>
        </nav>

        <section class="dash-intro" aria-labelledby="dashboard-heading">
            <div>
                <p class="dash-eyebrow">RINGKASAN OPERASIONAL</p>
                <h2 id="dashboard-heading">Ringkasan operasional</h2>
                @if ($isMitraScope)
                    <p>Pantau pelanggan, tagihan, dan pendapatan mitra {{ $scopeMitra?->nama_mitra }} dalam satu tempat.</p>
                @else
                    <p>Pantau pelanggan, mitra, tagihan, kesehatan jaringan, dan insiden dalam satu tempat.</p>
                @endif
                @if ($demoMode)
                    <span class="dashboard-demo-notice">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        Data demo — hanya untuk pratinjau dan tidak disimpan.
                    </span>
                @endif
            </div>
            <div class="intro-date">
                <i class="bi bi-calendar3" aria-hidden="true"></i>
                <span>{{ $today->locale('id')->translatedFormat('l, d F Y') }}</span>
            </div>
        </section>

        <section class="dash-section" aria-label="Ringkasan bisnis">
            <div class="dash-panel dash-tabs-panel">
                <div class="dash-tabs" role="tablist" aria-label="Ringkasan bisnis">
                    <button type="button" class="dash-tab is-active" role="tab" id="dash-tab-customers"
                        aria-controls="dash-pane-customers" aria-selected="true" data-dash-tab="customers">
                        <i class="bi bi-people" aria-hidden="true"></i> Ringkasan pelanggan
                    </button>
                    @unless ($isMitraScope)
                        <button type="button" class="dash-tab" role="tab" id="dash-tab-partners"
                            aria-controls="dash-pane-partners" aria-selected="false" tabindex="-1" data-dash-tab="partners">
                            <i class="bi bi-diagram-3" aria-hidden="true"></i> Ringkasan kemitraan
                        </button>
                    @endunless
                    <button type="button" class="dash-tab" role="tab" id="dash-tab-billing"
                        aria-controls="dash-pane-billing" aria-selected="false" tabindex="-1" data-dash-tab="billing">
                        <i class="bi bi-receipt" aria-hidden="true"></i> Billing &amp; keuangan
                    </button>
                </div>

                <div class="dash-tab-pane is-active" role="tabpanel" id="dash-pane-customers"
                    aria-labelledby="dash-tab-customers" data-dash-pane="customers">
                    <x-dashboard.customer-stats :stats="$customerStats" />
                </div>

                @unless ($isMitraScope)
                    <div class="dash-tab-pane" role="tabpanel" id="dash-pane-partners"
                        aria-labelledby="dash-tab-partners" data-dash-pane="partners" hidden>
                        <x-dashboard.partner-stats :stats="$partnerStats" />
                    </div>
                @endunless

                <div class="dash-tab-pane" role="tabpanel" id="dash-pane-billing"
                    aria-labelledby="dash-tab-billing" data-dash-pane="billing" hidden>
                    <x-dashboard.billing-section :billing="$billing" :revenue="$revenue" />
                </div>
            </div>
        </section>

        @unless ($isMitraScope)
            <x-dashboard.router-gateway :network="$network" :routers="$routers" />

            <x-dashboard.alert-feed :incidents="$incidents" />
        @endunless
    </div>
@endsection

@push('scripts')
    <script>
        window.kinetDashboardRevenue = @js($revenue);
    </script>
    <script src="{{ asset('assets/js/dashboard-modular.js') }}?v=4" defer></script>
@endpush
