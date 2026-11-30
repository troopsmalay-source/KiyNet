@extends('layouts.kinet')

@section('page-title', 'Data Cabang / Area')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=20" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Data Cabang / Area</span>
        </nav>
        <section class="mitra-page-card">
            <x-page-heading title="Data Cabang / Area" description="Kelola cabang, admin cabang, dan cakupan wilayah layanan.">
                @if (auth()->user()?->can('cabang.manage'))
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cabangFormModal"><i class="bi bi-plus-lg"></i> Tambah cabang</button>
                @endif
            </x-page-heading>

            <section class="mitra-summary-grid" aria-label="Ringkasan data cabang">
                <button class="mitra-summary-card is-selected" type="button" data-cabang-status-card="" aria-pressed="true">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-building"></i></span>
                    <span class="mitra-summary-copy"><span>Total cabang</span><strong>{{ number_format($summary['total'], 0, ',', '.') }}</strong><small>Seluruh cabang terdaftar</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-cabang-status-card="aktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-building-check"></i></span>
                    <span class="mitra-summary-copy"><span>Cabang aktif</span><strong>{{ number_format($summary['active'], 0, ',', '.') }}</strong><small>Layanan berjalan normal</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-cabang-status-card="nonaktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-building-dash"></i></span>
                    <span class="mitra-summary-copy"><span>Nonaktif</span><strong>{{ number_format($summary['inactive'], 0, ',', '.') }}</strong><small>Menunggu tindak lanjut</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <div class="mitra-summary-card" aria-label="Pelanggan cabang">
                    <span class="mitra-summary-icon is-purple"><i class="bi bi-people"></i></span>
                    <span class="mitra-summary-copy"><span>Pelanggan cabang</span><strong>{{ number_format($summary['customers'], 0, ',', '.') }}</strong><small>Pelanggan terhubung cabang</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </div>
            </section>

            <div class="cst-module customer-table-wrap">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar cabang">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Daftar cabang</h3>
                            <p>Cari cabang berdasarkan kode, nama, admin, atau area coverage.</p>
                        </div>
                        <div class="mitra-table-tools">
                            <label class="mitra-search">
                                <span>Cari cabang</span>
                                <input class="form-control" type="search" id="cabangSearch" placeholder="Kode, nama, admin, area" autocomplete="off">
                            </label>
                            <label class="mitra-status-filter">
                                <span>Status cabang</span>
                                <select class="form-select" id="cabangStatusFilter" aria-label="Filter status cabang">
                                    <option value="">Semua status</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </label>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="cabang" data-ajax-url="{{ route('admin.cabang-area.index') }}">
                            <thead><tr><th></th><th>Kode Cabang</th><th>Nama cabang</th><th>Admin cabang</th><th>Area coverage</th><th class="text-end">Mitra</th><th class="text-end">Pelanggan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>

    <div class="modal fade" id="cabangFormModal" tabindex="-1" aria-labelledby="cabangFormTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="cabangForm" method="POST" action="{{ route('admin.cabang-area.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="cabangFormMethod" value="POST">
                    <div class="modal-header">
                        <div class="customer-form-header-card">
                            <h5 class="modal-title" id="cabangFormTitle">Tambah cabang</h5>
                            <p class="mb-0 text-muted" id="cabangFormIntro" style="font-size:11px">Kode cabang dipakai pada laporan dan pengelompokan data pelanggan.</p>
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
                                <div class="col-md-4">
                                    <label class="form-label" for="cf_kode_cabang">Kode cabang</label>
                                    <input id="cf_kode_cabang" class="form-control" name="kode_cabang" value="{{ old('kode_cabang') }}" maxlength="30" placeholder="Otomatis" readonly>
                                    <p class="text-muted small mt-1 mb-0" id="cfKodeHint" hidden>Kode dibuat otomatis dari cabang terakhir.</p>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="cf_nama_cabang">Nama cabang <span class="text-danger">*</span></label>
                                    <input id="cf_nama_cabang" class="form-control" name="nama_cabang" value="{{ old('nama_cabang') }}" maxlength="150" placeholder="Cabang Medan" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="cf_admin_user_id">Admin cabang</label>
                                    <select id="cf_admin_user_id" class="form-select" name="admin_user_id">
                                        <option value="">— Belum ditentukan —</option>
                                        @foreach ($admins as $admin)
                                            <option value="{{ $admin->id }}" @selected(old('admin_user_id') == $admin->id)>{{ $admin->name }} ({{ $admin->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4" id="cfStatusWrap">
                                    <label class="form-label" for="cf_status">Status</label>
                                    <select id="cf_status" class="form-select" name="status" required>
                                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('status', 'aktif') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="cf_alamat">Alamat</label>
                                    <textarea id="cf_alamat" class="form-control" name="alamat" rows="2">{{ old('alamat') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="cf_area_coverage">Area coverage</label>
                                    <textarea id="cf_area_coverage" class="form-control" name="area_coverage" rows="3" placeholder="Satu wilayah per baris, contoh: Medan Kota">{{ old('area_coverage') }}</textarea>
                                    <p class="text-muted small mt-1 mb-0">Wilayah yang dilayani cabang ini, dipakai sebagai acuan penugasan pelanggan.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <span id="cabangFormSubmitLabel">Simpan cabang</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="cabangDetailModal" tabindex="-1" aria-labelledby="cabangDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="cabangDetailTitle">Detail cabang</h5>
                        <p class="mb-0 text-muted" id="cabangDetailKode" style="font-size:11px"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-0">
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nama cabang</span>
                            <strong id="cabangDetailNama"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Status</span>
                            <span class="status-badge" id="cabangDetailStatus"></span>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Admin cabang</span>
                            <strong id="cabangDetailAdmin"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Jumlah mitra</span>
                            <strong id="cabangDetailMitra"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Jumlah pelanggan</span>
                            <strong id="cabangDetailPelanggan"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Alamat</span>
                            <strong id="cabangDetailAlamat"></strong>
                        </div>
                    </div>
                    <div class="row g-0 mt-3">
                        <div class="col-12 p-3">
                            <span class="d-block mb-1 text-secondary small">Area coverage</span>
                            <div id="cabangDetailArea" style="white-space:pre-line"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Tutup</button>
                    @if (auth()->user()?->can('cabang.manage'))
                        <button class="btn btn-primary" type="button" id="cabangDetailEditLink" data-bs-toggle="modal" data-bs-target="#cabangFormModal"><i class="bi bi-pencil"></i> Edit cabang</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const formModal = document.getElementById('cabangFormModal');
            const form = document.getElementById('cabangForm');
            if (!formModal || !form) return;

            const methodInput = document.getElementById('cabangFormMethod');
            const title = document.getElementById('cabangFormTitle');
            const intro = document.getElementById('cabangFormIntro');
            const submitLabel = document.getElementById('cabangFormSubmitLabel');
            const storeUrl = @json(route('admin.cabang-area.store'));
            const nextKodeUrl = @json(route('admin.cabang-area.next-kode'));
            const kodeInput = document.getElementById('cf_kode_cabang');
            const kodeHint = document.getElementById('cfKodeHint');

            formModal.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget?.dataset;
                if (data?.updateUrl) {
                    form.action = data.updateUrl;
                    methodInput.value = 'PUT';
                    title.textContent = 'Edit cabang';
                    intro.textContent = data.kode_cabang ? `Kode cabang ${data.kode_cabang} tidak berubah saat data diperbarui.` : 'Kode cabang tidak berubah saat data diperbarui.';
                    submitLabel.textContent = 'Simpan perubahan';
                    kodeInput.readOnly = true;
                    kodeInput.required = true;
                    kodeInput.value = data.kode_cabang ?? '';
                    kodeHint.hidden = true;
                    form.elements.nama_cabang.value = data.nama_cabang ?? '';
                    form.elements.alamat.value = data.alamat ?? '';
                    form.elements.area_coverage.value = data.area_coverage ?? '';
                    if (data.status) form.elements.status.value = data.status;
                    const select = form.elements.admin_user_id;
                    let matched = false;
                    [...select.options].forEach((option) => {
                        if (option.text.startsWith(data.admin ?? '\u0000')) { select.value = option.value; matched = true; }
                    });
                    if (!matched) select.value = '';
                } else {
                    form.reset();
                    form.action = storeUrl;
                    methodInput.value = 'POST';
                    title.textContent = 'Tambah cabang';
                    intro.textContent = 'Kode cabang dibuat otomatis dari cabang terakhir.';
                    submitLabel.textContent = 'Simpan cabang';
                    kodeInput.readOnly = true;
                    kodeInput.required = false;
                    kodeInput.value = 'Memuat…';
                    kodeHint.hidden = false;
                    fetch(nextKodeUrl)
                        .then((response) => response.json())
                        .then((json) => { kodeInput.value = json.kode_cabang ?? ''; })
                        .catch(() => { kodeInput.value = ''; });
                }
            });

            @if ($errors->any())
                new bootstrap.Modal(formModal).show();
            @endif

            const detailModal = document.getElementById('cabangDetailModal');
            detailModal?.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget?.dataset;
                if (!data) return;
                document.getElementById('cabangDetailKode').textContent = data.kode_cabang ?? '';
                document.getElementById('cabangDetailNama').textContent = data.nama_cabang ?? '';
                const statusBadge = document.getElementById('cabangDetailStatus');
                statusBadge.textContent = data.status ?? '';
                statusBadge.className = 'status-badge ' + (data.status === 'aktif' ? 'is-active' : 'is-inactive');
                document.getElementById('cabangDetailAdmin').textContent = data.admin || '—';
                document.getElementById('cabangDetailMitra').textContent = data.mitra_count ?? '0';
                document.getElementById('cabangDetailPelanggan').textContent = data.pelanggan_count ?? '0';
                document.getElementById('cabangDetailAlamat').textContent = data.alamat || '—';
                document.getElementById('cabangDetailArea').textContent = data.area_coverage || '—';
                const editLink = document.getElementById('cabangDetailEditLink');
                if (editLink) {
                    editLink.dataset.updateUrl = data.updateUrl ?? '';
                    editLink.dataset.kode_cabang = data.kode_cabang ?? '';
                    editLink.dataset.nama_cabang = data.nama_cabang ?? '';
                    editLink.dataset.alamat = data.alamat ?? '';
                    editLink.dataset.area_coverage = data.area_coverage ?? '';
                    editLink.dataset.admin = data.admin ?? '';
                    editLink.dataset.status = data.status ?? '';
                }
            });
        })();
    </script>
@endpush
