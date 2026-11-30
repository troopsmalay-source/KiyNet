@extends('layouts.kinet')

@section('page-title', 'Data Pelanggan')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=17" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Data Pelanggan</span>
        </nav>
        <section class="mitra-page-card">
            <x-page-heading title="Data Pelanggan" description="Kelola informasi pelanggan, langganan internet, dan status layanan KiyNet eBilling.">
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#customerFormModal"><i class="bi bi-person-plus"></i> Tambah Pelanggan</button>
            </x-page-heading>

            <section class="mitra-summary-grid" aria-label="Ringkasan data pelanggan">
                <button class="mitra-summary-card is-selected" type="button" data-pelanggan-status-card="" aria-pressed="true">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-people"></i></span>
                    <span class="mitra-summary-copy"><span>Total pelanggan</span><strong>{{ number_format($ringkasan['total'], 0, ',', '.') }}</strong><small>Seluruh pelanggan terdaftar</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-pelanggan-status-card="aktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-person-check"></i></span>
                    <span class="mitra-summary-copy"><span>Pelanggan aktif</span><strong>{{ number_format($ringkasan['aktif'], 0, ',', '.') }}</strong><small>Layanan berjalan normal</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-pelanggan-status-card="isolated" aria-pressed="false">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-person-dash"></i></span>
                    <span class="mitra-summary-copy"><span>Terisolir</span><strong>{{ number_format($ringkasan['terisolir'], 0, ',', '.') }}</strong><small>Menunggu tindak lanjut</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-pelanggan-status-card="lead" aria-pressed="false">
                    <span class="mitra-summary-icon is-purple"><i class="bi bi-hourglass-split"></i></span>
                    <span class="mitra-summary-copy"><span>Belum aktif</span><strong>{{ number_format($ringkasan['lead'], 0, ',', '.') }}</strong><small>Lead, survey, instalasi</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
            </section>

            <div class="cst-module customer-table-wrap">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar pelanggan">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Daftar pelanggan</h3>
                            <p>Cari pelanggan berdasarkan nama, kode, HP, username, IP, atau MAC.</p>
                        </div>
                        <div class="mitra-table-tools">
                            <label class="mitra-search">
                                <span>Cari pelanggan</span>
                                <input class="form-control" type="search" id="customerSearch" placeholder="Nama, kode, HP, username, IP, MAC" autocomplete="off">
                            </label>
                            <label class="mitra-status-filter">
                                <span>Status pelanggan</span>
                                <select class="form-select" id="customerStatusFilter" aria-label="Filter status pelanggan">
                                    <option value="">Semua status</option>
                                    @foreach ($statusList as $item)
                                        <option value="{{ $item }}">{{ ucwords(str_replace('_', ' ', $item)) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @if (auth()->user()?->hasRole(['super_admin','admin']))
                            <label class="mitra-status-filter">
                                <span>Mitra</span>
                                <select class="form-select" id="customerMitraFilter" aria-label="Filter mitra pelanggan">
                                    <option value="">Semua mitra</option>
                                    <option value="langsung">Langsung / Tanpa Mitra</option>
                                    @foreach ($mitra as $m)
                                        <option value="{{ $m->id }}">{{ $m->nama_mitra }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @endif
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="pelanggan" data-ajax-url="{{ route('admin.pelanggan.index') }}">
                            <thead><tr><th></th><th>Kode Cst</th><th>Nama pelanggan</th><th>HP / WhatsApp</th><th>Mitra</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>

    <div class="modal fade" id="customerFormModal" tabindex="-1" aria-labelledby="customerFormTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="customerForm" method="POST" action="{{ route('admin.pelanggan.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="customerFormMethod" value="POST">
                    <div class="modal-header">
                        <div class="customer-form-header-card">
                            <h5 class="modal-title" id="customerFormTitle">Tambah pelanggan</h5>
                            <p class="mb-0 text-muted" id="customerFormIntro" style="font-size:11px">Kode pelanggan dibuat otomatis setelah data disimpan.</p>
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
                                <label class="form-label" for="cf_nama_pelanggan">Nama pelanggan <span class="text-danger">*</span></label>
                                <input id="cf_nama_pelanggan" class="form-control" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" maxlength="150" autocomplete="name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cf_no_hp">Nomor HP <span class="text-danger">*</span></label>
                                <input id="cf_no_hp" class="form-control" name="no_hp" value="{{ old('no_hp') }}" maxlength="25" inputmode="tel" autocomplete="tel" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cf_email">Email</label>
                                <input id="cf_email" class="form-control" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="cf_mitra_id">Mitra</label>
                                <select id="cf_mitra_id" class="form-select" name="mitra_id">
                                    <option value="">Langsung / tanpa mitra</option>
                                    @foreach ($mitra as $m)
                                        <option value="{{ $m->id }}" @selected(old('mitra_id') == $m->id)>{{ $m->nama_mitra }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6" id="cfStatusWrap" hidden>
                                <label class="form-label" for="cf_status">Status</label>
                                <select id="cf_status" class="form-select" name="status">
                                    @foreach ($statusList as $statusOption)
                                        <option value="{{ $statusOption }}" @selected(old('status', 'lead') === $statusOption)>{{ ucwords(str_replace('_', ' ', $statusOption)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="cf_alamat_pasang">Alamat pemasangan <span class="text-danger">*</span></label>
                                <textarea id="cf_alamat_pasang" class="form-control" name="alamat_pasang" rows="3" autocomplete="street-address" required>{{ old('alamat_pasang') }}</textarea>
                            </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <span id="customerFormSubmitLabel">Simpan pelanggan</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="customerDetailModal" tabindex="-1" aria-labelledby="customerDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="customerDetailTitle">Detail pelanggan</h5>
                        <p class="mb-0 text-muted" id="customerDetailKode" style="font-size:11px"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-0">
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nama pelanggan</span>
                            <strong id="customerDetailNama"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Status layanan</span>
                            <span class="status-badge" id="customerDetailStatus"></span>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nomor HP</span>
                            <strong id="customerDetailHp"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Email</span>
                            <strong id="customerDetailEmail"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Mitra</span>
                            <strong id="customerDetailMitra"></strong>
                        </div>
                    </div>
                    <div class="row g-0 mt-3">
                        <div class="col-12 p-3">
                            <span class="d-block mb-1 text-secondary small">Alamat pemasangan</span>
                            <strong id="customerDetailAlamat"></strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Tutup</button>
                    <button class="btn btn-primary" type="button" id="customerDetailEditLink" data-bs-toggle="modal" data-bs-target="#customerFormModal"><i class="bi bi-pencil"></i> Edit pelanggan</button>                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/customer-enhance.js') }}?v=1" defer></script>
    <script>
        (() => {
            const formModal = document.getElementById('customerFormModal');
            const form = document.getElementById('customerForm');
            if (!formModal || !form) return;

            const methodInput = document.getElementById('customerFormMethod');
            const title = document.getElementById('customerFormTitle');
            const intro = document.getElementById('customerFormIntro');
            const submitLabel = document.getElementById('customerFormSubmitLabel');
            const statusWrap = document.getElementById('cfStatusWrap');
            const storeUrl = @json(route('admin.pelanggan.store'));

            formModal.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget?.dataset;
                if (data?.updateUrl) {
                    form.action = data.updateUrl;
                    methodInput.value = 'PUT';
                    title.textContent = 'Edit pelanggan';
                    intro.textContent = data.kode_pelanggan ? `Kode pelanggan ${data.kode_pelanggan} tidak berubah saat data diperbarui.` : 'Kode pelanggan tidak berubah saat data diperbarui.';
                    submitLabel.textContent = 'Simpan perubahan';
                    statusWrap.hidden = false;
                    form.elements.nama_pelanggan.value = data.nama_pelanggan ?? '';
                    form.elements.no_hp.value = data.no_hp ?? '';
                    form.elements.email.value = data.email ?? '';
                    form.elements.alamat_pasang.value = data.alamat_pasang ?? '';
                    // Cocokkan mitra via id (andal); fallback ke nama untuk data lama.
                    const select = form.elements.mitra_id;
                    if (data.mitraId) {
                        select.value = data.mitraId;
                    } else {
                        let matched = false;
                        [...select.options].forEach((option) => {
                            if (option.text === data.mitra) { select.value = option.value; matched = true; }
                        });
                        if (!matched) select.value = '';
                    }
                    if (data.status) form.elements.status.value = data.status;
                } else {
                    form.reset();
                    form.action = storeUrl;
                    methodInput.value = 'POST';
                    title.textContent = 'Tambah pelanggan';
                    intro.textContent = 'Kode pelanggan dibuat otomatis setelah data disimpan.';
                    submitLabel.textContent = 'Simpan pelanggan';
                    statusWrap.hidden = true;
                }
            });

            @if ($errors->any())
                new bootstrap.Modal(formModal).show();
            @endif

            const detailModal = document.getElementById('customerDetailModal');
            detailModal?.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget?.dataset;
                if (!data) return;
                document.getElementById('customerDetailKode').textContent = data.kode_pelanggan ?? '';
                document.getElementById('customerDetailNama').textContent = data.nama_pelanggan ?? '';
                const statusBadge = document.getElementById('customerDetailStatus');
                statusBadge.textContent = data.status ?? '';
                statusBadge.className = 'status-badge ' + ({ aktif: 'is-active', active: 'is-active', isolated: 'is-danger', isolir: 'is-danger', suspend: 'is-danger', nonaktif: 'is-inactive', inactive: 'is-inactive' }[data.status] ?? 'is-warning');
                document.getElementById('customerDetailHp').textContent = data.no_hp || '—';
                document.getElementById('customerDetailEmail').textContent = data.email || '—';
                document.getElementById('customerDetailMitra').textContent = data.mitra || 'Langsung';
                document.getElementById('customerDetailAlamat').textContent = data.alamat_pasang || '—';
                const editLink = document.getElementById('customerDetailEditLink');
                editLink.dataset.updateUrl = data.updateUrl ?? '';
                editLink.dataset.kode_pelanggan = data.kode_pelanggan ?? '';
                editLink.dataset.nama_pelanggan = data.nama_pelanggan ?? '';
                editLink.dataset.no_hp = data.no_hp ?? '';
                editLink.dataset.email = data.email ?? '';
                editLink.dataset.alamat_pasang = data.alamat_pasang ?? '';
                editLink.dataset.mitra = data.mitra ?? '';
                editLink.dataset.status = data.status ?? '';
            });
        })();
    </script>
@endpush
