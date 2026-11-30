@extends('layouts.kinet')

@section('page-title', 'Data Mitra')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=19" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Data Mitra</span>
        </nav>
            <section class="mitra-page-card">
                @php $canManageMitra = auth()->user()?->hasRole(['super_admin','admin']); @endphp
                <x-page-heading title="Data Mitra" description="Kelola mitra, informasi kontak, dan pelanggan yang mereka tangani.">
                    @if ($canManageMitra)
                        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#mitraFormModal"><i class="bi bi-person-plus"></i> Tambah mitra</button>
                    @endif
                </x-page-heading>

            <section class="mitra-summary-grid" aria-label="Ringkasan data mitra">
                <button class="mitra-summary-card is-selected" type="button" data-mitra-status-card="" aria-pressed="true">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-people"></i></span>
                    <span class="mitra-summary-copy"><span>Total mitra</span><strong>{{ number_format($summary['total'], 0, ',', '.') }}</strong><small>Semua mitra terdaftar</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-mitra-status-card="aktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-person-check"></i></span>
                    <span class="mitra-summary-copy"><span>Mitra aktif</span><strong>{{ number_format($summary['active'], 0, ',', '.') }}</strong><small>Dapat mengelola pelanggan</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <button class="mitra-summary-card" type="button" data-mitra-status-card="nonaktif" aria-pressed="false">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-person-dash"></i></span>
                    <span class="mitra-summary-copy"><span>Mitra nonaktif</span><strong>{{ number_format($summary['inactive'], 0, ',', '.') }}</strong><small>Akses pengelolaan dihentikan</small></span>
                    <i class="bi bi-arrow-up-right mitra-summary-arrow" aria-hidden="true"></i>
                </button>
                <div class="mitra-summary-card mitra-summary-total">
                    <span class="mitra-summary-icon is-purple"><i class="bi bi-person-lines-fill"></i></span>
                    <span class="mitra-summary-copy"><span>Pelanggan dikelola</span><strong>{{ number_format($summary['customers'], 0, ',', '.') }}</strong><small>Terhubung ke mitra</small></span>
                </div>
            </section>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar mitra">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Daftar mitra</h3>
                            <p>Cari mitra berdasarkan kode, nama, penanggung jawab, atau nomor HP.</p>
                        </div>
                        <div class="mitra-table-tools">
                            <label class="mitra-search">
                                <span>Cari mitra</span>
                                <input class="form-control" type="search" id="mitraSearch" placeholder="Kode, nama, PIC, atau nomor HP" autocomplete="off">
                            </label>
                            <label class="mitra-status-filter">
                                <span>Status mitra</span>
                                <select class="form-select" id="mitraStatusFilter" aria-label="Filter status mitra">
                                    <option value="">Semua status</option>
                                    <option value="aktif">Aktif</option>
                                    <option value="pending">Pending</option>
                                    <option value="suspended">Suspended</option>
                                    <option value="nonaktif">Nonaktif</option>
                                </select>
                            </label>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="mitra" data-ajax-url="{{ route('admin.mitra.index') }}" data-can-manage="{{ $canManageMitra ? '1' : '0' }}">
                            @if ($canManageMitra)
                                <thead><tr><th></th><th>Kode mitra</th><th>Nama mitra</th><th>Penanggung jawab</th><th>Nomor HP</th><th>Email</th><th>Pelanggan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            @else
                                <thead><tr><th>Kode mitra</th><th>Nama mitra</th><th>Penanggung jawab</th><th>Nomor HP</th><th>Email</th><th>Pelanggan</th><th>Status</th></tr></thead>
                            @endif
                            <tbody></tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>

    <div class="modal fade" id="mitraFormModal" tabindex="-1" aria-labelledby="mitraFormTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form id="mitraForm" method="POST" action="{{ route('admin.mitra.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="mitraFormMethod" value="POST">
                    <input type="hidden" name="mitra_id" id="mitraFormId" value="{{ old('mitra_id') }}">
                    <div class="modal-header">
                        <div class="customer-form-header-card">
                            <h5 class="modal-title" id="mitraFormTitle">Tambah mitra</h5>
                            <p class="mb-0 text-muted" id="mitraFormIntro" style="font-size:11px">Kode mitra dibuat otomatis setelah data disimpan.</p>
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
                                <label class="form-label" for="mf_nama_mitra">Nama mitra <span class="text-danger">*</span></label>
                                <input id="mf_nama_mitra" class="form-control" name="nama_mitra" value="{{ old('nama_mitra') }}" maxlength="150" autocomplete="organization" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mf_nama_pic">Nama penanggung jawab</label>
                                <input id="mf_nama_pic" class="form-control" name="nama_pic" value="{{ old('nama_pic') }}" maxlength="150" autocomplete="name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mf_no_hp">Nomor HP</label>
                                <input id="mf_no_hp" class="form-control" name="no_hp" value="{{ old('no_hp') }}" maxlength="25" inputmode="tel" autocomplete="tel">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mf_email">Email</label>
                                <input id="mf_email" class="form-control" name="email" type="email" value="{{ old('email') }}" maxlength="255" autocomplete="email">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="mf_status">Status mitra</label>
                                <select id="mf_status" class="form-select" name="status" required>
                                    @foreach (['pending', 'aktif', 'suspended', 'nonaktif'] as $statusOption)
                                        <option value="{{ $statusOption }}" @selected(old('status', 'aktif') === $statusOption)>{{ ucfirst($statusOption) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="mf_alamat">Alamat</label>
                                <textarea id="mf_alamat" class="form-control" name="alamat" rows="3" autocomplete="street-address">{{ old('alamat') }}</textarea>
                            </div>
                        </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> <span id="mitraFormSubmitLabel">Simpan mitra</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="mitraDetailModal" tabindex="-1" aria-labelledby="mitraDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="mitraDetailTitle">Detail mitra</h5>
                        <p class="mb-0 text-muted" id="mitraDetailKode" style="font-size:11px"></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-0">
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nama mitra</span>
                            <strong id="mitraDetailNama"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Status</span>
                            <span class="status-badge" id="mitraDetailStatus"></span>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nama penanggung jawab</span>
                            <strong id="mitraDetailPic"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nomor HP</span>
                            <strong id="mitraDetailHp"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Email</span>
                            <strong id="mitraDetailEmail"></strong>
                        </div>
                        <div class="col-md-6 p-3 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Jumlah pelanggan</span>
                            <strong id="mitraDetailPelanggan"></strong>
                        </div>
                    </div>
                    <div class="row g-0 mt-3">
                        <div class="col-12 p-3">
                            <span class="d-block mb-1 text-secondary small">Alamat</span>
                            <strong id="mitraDetailAlamat"></strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Tutup</button>
                    <button class="btn btn-primary" type="button" id="mitraDetailEditLink" data-bs-toggle="modal" data-bs-target="#mitraFormModal"><i class="bi bi-pencil"></i> Edit mitra</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(() => {
    const modal = document.getElementById('mitraFormModal');
    const form = document.getElementById('mitraForm');
    if (!modal || !form) return;

    const methodInput = document.getElementById('mitraFormMethod');
    const idInput = document.getElementById('mitraFormId');
    const title = document.getElementById('mitraFormTitle');
    const intro = document.getElementById('mitraFormIntro');
    const submitLabel = document.getElementById('mitraFormSubmitLabel');
    const storeUrl = @json(route('admin.mitra.store'));
    const fields = ['nama_mitra', 'nama_pic', 'no_hp', 'email', 'status', 'alamat'];

    const fill = (data, edit, keepValues = false) => {
        form.action = edit ? data.updateUrl : storeUrl;
        methodInput.value = edit ? 'PUT' : 'POST';
        idInput.value = edit ? (data.updateUrl.split('/').slice(-1)[0] || '') : '';
        title.textContent = edit ? 'Edit mitra' : 'Tambah mitra';
        intro.textContent = edit
            ? (data.kode_mitra ? `Kode mitra ${data.kode_mitra} tidak berubah saat informasi diperbarui.` : 'Kode mitra tidak berubah saat informasi diperbarui.')
            : 'Kode mitra dibuat otomatis setelah data disimpan.';
        submitLabel.textContent = edit ? 'Simpan perubahan' : 'Simpan mitra';
        if (!edit || keepValues) return;
        fields.forEach((name) => {
            const input = form.elements[name];
            if (input) input.value = data[name] ?? '';
        });
    };

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (trigger?.dataset.updateUrl) {
            fill(trigger.dataset, true);
        } else {
            form.reset();
            fill({}, false);
        }
    });

    @if ($errors->any())
        const errorId = @json(old('mitra_id'));
        if (errorId) {
            fill({ updateUrl: `{{ url('admin/mitra') }}/${errorId}` }, true, true);
        }
        new bootstrap.Modal(modal).show();
    @endif

    const detailModal = document.getElementById('mitraDetailModal');
    detailModal?.addEventListener('show.bs.modal', (event) => {
        const data = event.relatedTarget?.dataset;
        if (!data) return;
        document.getElementById('mitraDetailKode').textContent = data.kode_mitra ?? '';
        document.getElementById('mitraDetailNama').textContent = data.nama_mitra ?? '';
        const statusBadge = document.getElementById('mitraDetailStatus');
        statusBadge.textContent = data.status ?? '';
        statusBadge.className = 'status-badge ' + ({ aktif: 'is-active', pending: 'is-warning', suspended: 'is-danger', nonaktif: 'is-inactive' }[data.status] ?? 'is-inactive');
        document.getElementById('mitraDetailPic').textContent = data.nama_pic || '—';
        document.getElementById('mitraDetailHp').textContent = data.no_hp || '—';
        document.getElementById('mitraDetailEmail').textContent = data.email || '—';
        document.getElementById('mitraDetailPelanggan').textContent = data.pelanggan_count ?? '0';
        document.getElementById('mitraDetailAlamat').textContent = data.alamat || '—';
        const editLink = document.getElementById('mitraDetailEditLink');
        editLink.dataset.updateUrl = data.updateUrl ?? '';
        editLink.dataset.kode_mitra = data.kode_mitra ?? '';
        editLink.dataset.nama_mitra = data.nama_mitra ?? '';
        editLink.dataset.nama_pic = data.nama_pic ?? '';
        editLink.dataset.no_hp = data.no_hp ?? '';
        editLink.dataset.email = data.email ?? '';
        editLink.dataset.status = data.status ?? '';
        editLink.dataset.alamat = data.alamat ?? '';
    });
})();
</script>
@endpush
