@extends('layouts.kinet')

@section('page-title', 'Registrasi / Aktivasi')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=21" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Registrasi / Aktivasi</span>
        </nav>
        <section class="mitra-page-card">
            <x-page-heading title="Registrasi / Aktivasi" description="Kelola paket berlangganan, masa layanan, dan status koneksi pelanggan.">
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#langgananFormModal"><i class="bi bi-plus-lg"></i> Tambah langganan</button>
            </x-page-heading>

            <section class="mitra-summary-grid" aria-label="Ringkasan langganan">
                <button class="mitra-summary-card is-selected" type="button" data-langganan-status-card="" aria-pressed="true">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-router"></i></span>
                    <span class="mitra-summary-copy"><span>Total langganan</span><strong>{{ number_format($summary['total'], 0, ',', '.') }}</strong><small>Semua langganan tercatat</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-langganan-status-card="aktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-check-circle"></i></span>
                    <span class="mitra-summary-copy"><span>Aktif</span><strong>{{ number_format($summary['active'], 0, ',', '.') }}</strong><small>Layanan sedang berjalan</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-langganan-status-card="menunggu" aria-pressed="false">
                    <span class="mitra-summary-icon is-orange"><i class="bi bi-hourglass-split"></i></span>
                    <span class="mitra-summary-copy"><span>Menunggu</span><strong>{{ number_format($summary['waiting'], 0, ',', '.') }}</strong><small>Menunggu aktivasi</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-langganan-status-card="ditangguhkan" aria-pressed="false">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-pause-circle"></i></span>
                    <span class="mitra-summary-copy"><span>Ditangguhkan</span><strong>{{ number_format($summary['paused'], 0, ',', '.') }}</strong><small>Layanan dihentikan sementara</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
            </section>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar langganan">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Registrasi / Aktivasi</h3>
                            <p>Cari kode/nama pelanggan, paket, atau username PPPoE.</p>
                        </div>
                        <div class="mitra-table-tools">
                            <label class="mitra-search">
                                <span>Cari langganan</span>
                                <input class="form-control" type="search" id="langgananSearch" placeholder="Kode, nama, paket, atau PPPoE" autocomplete="off">
                            </label>
                            <label class="mitra-status-filter">
                                <span>Status langganan</span>
                                <select class="form-select" id="langgananStatusFilter" aria-label="Filter status langganan">
                                    <option value="">Semua status</option>
                                    <option value="menunggu">Menunggu</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="ditangguhkan">Ditangguhkan</option>
                                    <option value="berhenti">Berhenti</option>
                                </select>
                            </label>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="langganan" data-ajax-url="{{ route('admin.langganan.index') }}">
                            <thead><tr><th></th><th>Kode Cst</th><th>Nama pelanggan</th><th>Paket</th><th>Aktivasi</th><th>Jatuh tempo</th><th>Harga/bulan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>

    <div class="modal fade" id="langgananFormModal" tabindex="-1" aria-labelledby="langgananFormTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="langgananForm" method="POST" action="{{ route('admin.langganan.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="langgananFormMethod" value="POST">
                    <div class="modal-header">
                        <div class="customer-form-header-card">
                            <h5 class="modal-title" id="langgananFormTitle">Tambah langganan</h5>
                            <p class="mb-0 text-muted" id="langgananFormIntro" style="font-size:11px">Harga paket disimpan sebagai snapshot agar riwayat tagihan tidak berubah saat harga paket diperbarui.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @if ($errors->any())
                            <div class="alert alert-danger py-2" style="font-size:11px">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                        <div class="customer-form-fields-card">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_pelanggan_id">Pelanggan <span class="text-danger">*</span></label>
                                    <select class="form-select" id="lf_pelanggan_id" name="pelanggan_id" required>
                                        <option value="">Pilih pelanggan</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}">{{ $customer->kode_pelanggan }} — {{ $customer->nama_pelanggan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_paket_internet_id">Paket internet <span class="text-danger">*</span></label>
                                    <select class="form-select" id="lf_paket_internet_id" name="paket_internet_id" required>
                                        <option value="">Pilih paket aktif</option>
                                        @foreach ($packages as $package)
                                            <option value="{{ $package->id }}">{{ $package->nama_paket }} · {{ $package->download_mbps ?? '—' }} Mbps · Rp {{ number_format((float) $package->harga, 0, ',', '.') }}/bln</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_tanggal_aktivasi">Tanggal aktivasi <span class="text-danger">*</span></label>
                                    <input class="form-control" id="lf_tanggal_aktivasi" type="date" name="tanggal_aktivasi" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_tanggal_jatuh_tempo">Jatuh tempo berikutnya</label>
                                    <input class="form-control" id="lf_tanggal_jatuh_tempo" type="date" name="tanggal_jatuh_tempo">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_tanggal_berakhir">Tanggal berakhir</label>
                                    <input class="form-control" id="lf_tanggal_berakhir" type="date" name="tanggal_berakhir">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_masa_tenggang_hari">Masa tenggang (hari) <span class="text-danger">*</span></label>
                                    <input class="form-control" id="lf_masa_tenggang_hari" type="number" min="0" max="30" name="masa_tenggang_hari" value="7" required>
                                </div>
                                <div class="col-md-6" id="lfStatusWrap">
                                    <label class="form-label" for="lf_status">Status langganan <span class="text-danger">*</span></label>
                                    <select class="form-select" id="lf_status" name="status" required>
                                        <option value="menunggu">Menunggu aktivasi</option>
                                        <option value="aktif">Aktif</option>
                                        <option value="ditangguhkan">Ditangguhkan</option>
                                        <option value="berhenti">Berhenti</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_pppoe_username">Username PPPoE</label>
                                    <input class="form-control" id="lf_pppoe_username" name="pppoe_username" maxlength="255" autocomplete="off">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_ip_static">IP statis</label>
                                    <input class="form-control" id="lf_ip_static" name="ip_static" maxlength="45" placeholder="Opsional">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="lf_profile_router">Profil router</label>
                                    <input class="form-control" id="lf_profile_router" name="profile_router" maxlength="255" placeholder="Contoh: home-20m">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <span id="langgananFormSubmitLabel">Simpan langganan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const formModal = document.getElementById('langgananFormModal');
            const form = document.getElementById('langgananForm');
            if (!formModal || !form) return;

            const methodInput = document.getElementById('langgananFormMethod');
            const title = document.getElementById('langgananFormTitle');
            const intro = document.getElementById('langgananFormIntro');
            const submitLabel = document.getElementById('langgananFormSubmitLabel');
            const storeUrl = @json(route('admin.langganan.store'));

            formModal.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget?.dataset;
                if (data?.updateUrl) {
                    form.action = data.updateUrl;
                    methodInput.value = 'PUT';
                    title.textContent = 'Edit langganan';
                    intro.textContent = 'Perbarui periode, paket, status, dan pengaturan koneksi.';
                    submitLabel.textContent = 'Simpan perubahan';
                    form.elements.pelanggan_id.value = data.pelanggan_id ?? '';
                    form.elements.paket_internet_id.value = data.paket_internet_id ?? '';
                    form.elements.tanggal_aktivasi.value = data.tanggal_aktivasi ?? '';
                    form.elements.tanggal_jatuh_tempo.value = data.tanggal_jatuh_tempo ?? '';
                    form.elements.tanggal_berakhir.value = data.tanggal_berakhir ?? '';
                    form.elements.masa_tenggang_hari.value = data.masa_tenggang_hari ?? '7';
                    form.elements.status.value = data.status ?? 'menunggu';
                    form.elements.pppoe_username.value = data.pppoe_username ?? '';
                    form.elements.ip_static.value = data.ip_static ?? '';
                    form.elements.profile_router.value = data.profile_router ?? '';
                } else {
                    form.reset();
                    form.action = storeUrl;
                    methodInput.value = 'POST';
                    title.textContent = 'Tambah langganan';
                    intro.textContent = 'Harga paket disimpan sebagai snapshot agar riwayat tagihan tidak berubah saat harga paket diperbarui.';
                    submitLabel.textContent = 'Simpan langganan';
                    form.elements.tanggal_aktivasi.value = new Date().toISOString().slice(0, 10);
                    form.elements.masa_tenggang_hari.value = '7';
                }
            });

            @if ($errors->any())
                new bootstrap.Modal(formModal).show();
            @endif
        })();
    </script>
@endpush
