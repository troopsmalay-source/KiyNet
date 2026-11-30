@extends('layouts.kinet')

@section('page-title', 'Billing & Invoice')

@php
    $statusFilter = (string) request()->query('status', '');
    $statusTableTitles = [
        'piutang' => 'Semua Piutang Aktif',
        'bulan_ini' => 'Invoice Terbit Bulan Ini',
        'lunas' => 'Invoice Lunas',
        'overdue' => 'Invoice Overdue',
        'pending' => 'Invoice Pending',
    ];
    $tableTitle = $statusTableTitles[$statusFilter] ?? 'Daftar Invoice';
    $tableSubtitle = $statusFilter !== '' && isset($statusTableTitles[$statusFilter])
        ? 'Hasil filter: '.($statuses[$statusFilter] ?? $statusFilter).'. Klik "Semua" untuk menampilkan seluruh invoice.'
        : 'Kelola tagihan, pelunasan, dan pengingat pelanggan.';
@endphp

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/billing.css') }}?v=9" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=12" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
@endpush

@section('content')
<div class="mitra-module">
    <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}">Beranda</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span aria-current="page">Billing & Invoice</span>
    </nav>

    <section class="mitra-page-card">
        <x-page-heading title="Billing & Invoice" description="Kelola seluruh siklus penagihan pelanggan aktif.">
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#manualInvoiceModal">
                    <i class="bi bi-plus-lg"></i> Buat Invoice Manual
                </button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#generateModal">
                    <i class="bi bi-lightning-charge"></i> Generate Massal
                </button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#waModal">
                    <i class="bi bi-whatsapp"></i> Pengingat WA
                </button>
                <a href="{{ route('admin.billing.export', request()->query()) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download"></i> Unduh CSV
                </a>
            </div>
        </x-page-heading>

        @include('components.billing.metric-tiles', ['stats' => $stats])

        <div class="cst-module">
            <section class="cst-card cst-table-card mitra-table-panel" aria-label="Daftar invoice">
                <header class="cst-table-head mitra-table-heading">
                    <div>
                        <h3>{{ $tableTitle }}</h3>
                        <p>{{ $tableSubtitle }}</p>
                    </div>
                    <div class="mitra-table-tools">
                        <label class="mitra-search">
                            <span>Cari invoice</span>
                            <input class="form-control" type="search" id="billingSearch" placeholder="No invoice, CST, nama, atau paket" autocomplete="off" value="{{ request()->query('q', '') }}">
                        </label>
                        <label class="mitra-status-filter">
                            <span>Status tagihan</span>
                            <select class="form-select" id="billingStatusFilter" aria-label="Filter status tagihan">
                                <option value="">Semua status</option>
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
                                @endforeach
                                @if ($statusFilter === 'piutang' || $statusFilter === 'bulan_ini')
                                    <option value="{{ $statusFilter }}" selected>{{ $statusFilter === 'piutang' ? 'Piutang Aktif (Unpaid + Overdue + Pending)' : 'Terbit Bulan Ini' }}</option>
                                @endif
                            </select>
                        </label>
                    </div>
                </header>
                <div class="table-responsive">
                    <table class="table table-hover align-middle js-data-table cst-table mitra-table" data-server-side="true" data-table-type="billing" data-ajax-url="{{ route('admin.billing.index', array_filter(['status' => $statusFilter])) }}">
                        <thead><tr><th>No Invoice</th><th>Pelanggan</th><th>Mitra</th><th>Tipe &amp; Paket</th><th>Periode</th><th>Nominal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="row g-3 mt-4">
            <div class="col-lg-6">
                <div class="bill-recap-card">
                    <div class="bill-recap-title"><i class="bi bi-graph-up-arrow"></i> Aging Piutang (Unpaid + Overdue)</div>
                    <div class="bill-aging-item"><span>&lt; 30 hari</span><strong>Rp {{ number_format($stats['aging']['lt30'], 0, ',', '.') }}</strong></div>
                    <div class="bill-aging-item"><span>31 - 60 hari</span><strong>Rp {{ number_format($stats['aging']['b3060'], 0, ',', '.') }}</strong></div>
                    <div class="bill-aging-item"><span>&gt; 60 hari</span><strong>Rp {{ number_format($stats['aging']['gt60'], 0, ',', '.') }}</strong></div>
                    <div class="bill-aging-item"><span class="fw-bold">Total Piutang</span><strong class="text-danger">Rp {{ number_format($stats['piutang_total'], 0, ',', '.') }}</strong></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="bill-recap-card">
                    <div class="bill-recap-title"><i class="bi bi-geo-alt"></i> Piutang per Wilayah / POP</div>
                    @forelse ($stats['per_wilayah'] as $wilayah => $data)
                        <div class="bill-aging-item"><span>{{ $wilayah }} <small class="text-muted">({{ $data['count'] }} inv)</small></span><strong>Rp {{ number_format($data['total'], 0, ',', '.') }}</strong></div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada piutang aktif.</p>
                    @endforelse
                </div>
            </div>
            <div class="col-12">
                <div class="bill-recap-card">
                    <div class="bill-recap-title"><i class="bi bi-arrow-repeat"></i> Log Mutasi Pembayaran Terbaru</div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Tanggal</th><th>Invoice</th><th>Pelanggan</th><th>Metode</th><th class="text-end">Nominal</th></tr></thead>
                            <tbody>
                                @forelse ($recentPayments as $row)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($row['tanggal_bayar'])->translatedFormat('d M Y') }}</td>
                                        <td class="font-monospace small">{{ $row['no_invoice'] }}</td>
                                        <td>{{ $row['nama'] }}</td>
                                        <td><span class="bill-badge bill-badge--paid">{{ ucfirst($row['metode_pembayaran']) }}</span></td>
                                        <td class="text-end">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada mutasi pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Manual Invoice Modal --}}
    <div class="modal fade" id="manualInvoiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.billing.store') }}">
                    @csrf
                    <div class="modal-header">
                        <div class="customer-form-header-card">
                            <h5 class="modal-title">Buat Invoice Manual</h5>
                            <p class="mb-0 text-muted" style="font-size:11px">Buat tagihan manual untuk pelanggan.</p>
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
                                    <label class="form-label" for="cstSearch">Pelanggan <span class="text-danger">*</span></label>
                                    <input type="hidden" name="no_cst" id="cstSelect" value="">
                                    <div class="cst-autocomplete">
                                        <input type="text" class="form-control" name="_cst_search" id="cstSearch"
                                               placeholder="Ketik nama pelanggan…" autocomplete="off" required>
                                        <ul class="cst-autocomplete-list" id="cstSuggest" role="listbox" hidden></ul>
                                    </div>
                                    <p class="text-muted small mt-1 mb-0" id="cstSearchHint" hidden>Pelanggan tidak ditemukan. Pilih dari daftar.</p>
                                    <script type="application/json" id="cstData">
                                        @json($customers->map(fn ($c) => ['code' => $c['id'], 'nama' => $c['nama'], 'paket' => $c['paket']])->values())
                                    </script>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="tipeTagihan">Tipe Tagihan <span class="text-danger">*</span></label>
                                    <select class="form-select" name="tipe" id="tipeTagihan" required>
                                        <option value="bulanan">Bulanan</option>
                                        <option value="psb">Instalasi / Pasang Baru</option>
                                        <option value="perangkat">Perangkat</option>
                                        <option value="tambahan">Biaya Tambahan</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="tanggal_terbit">Tanggal Terbit <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_terbit" name="tanggal_terbit" value="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="tanggal_jatuh_tempo">Jatuh Tempo <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" value="{{ now()->addDays(14)->toDateString() }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="periode">Periode</label>
                                    <input type="month" class="form-control" id="periode" name="periode" value="{{ now()->format('Y-m') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Item Tagihan <span class="text-danger">*</span></label>
                                    <div class="bill-modal-rows" id="itemRows">
                                        <div class="bill-item-row">
                                            <input class="form-control" name="items[0][nama]" placeholder="Deskripsi item (mis. Langganan paket Home 20)" required>
                                            <input class="form-control" name="items[0][qty]" type="number" min="1" value="1" required>
                                            <input class="form-control" name="items[0][harga]" type="number" min="0" step="500" placeholder="Harga" required>
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.bill-item-row').remove()" title="Hapus item"><i class="bi bi-trash"></i></button>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="addItemBtn"><i class="bi bi-plus"></i> Tambah Item</button>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="diskon">Diskon (Rp)</label>
                                    <input type="number" name="diskon" id="diskon" class="form-control" min="0" step="500" value="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="biaya_admin">Biaya Admin (Rp)</label>
                                    <input type="number" name="biaya_admin" id="biaya_admin" class="form-control" min="0" step="500" value="0">
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="ppn_enabled" value="1" id="ppnEnabled">
                                        <label class="form-check-label" for="ppnEnabled">Tambahkan PPN 11%</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Simpan Invoice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Pay Modal --}}
    <div class="modal fade" id="payModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="customer-form-header-card">
                        <h5 class="modal-title">Catat Pelunasan</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form method="POST" id="payForm" action="">
                    @csrf
                    <div class="modal-body">
                        <div class="customer-form-fields-card">
                            <p class="mb-2">Invoice <strong id="payInv"></strong> - <span id="payNama"></span></p>
                            <p class="fs-5 fw-bold mb-3" id="payTotal"></p>
                            <label class="form-label">Metode Pembayaran</label>
                            <select class="form-select" name="metode" required>
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="midtrans">Midtrans / Payment Gateway</option>
                            </select>
                            <label class="form-label mt-3">Catatan (opsional)</label>
                            <input type="text" class="form-control" name="catatan" placeholder="mis. transfer BCA 11 Nov, verifikasi admin">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Konfirmasi Lunas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('components.billing.generate-modal', ['routers' => $routers, 'batchTargets' => $batchTargets])
    @include('components.billing.wa-reminder-modal', ['invoices' => $waInvoices])
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Pay modal wiring
    const payModalEl = document.getElementById('payModal');
    if (payModalEl) {
        payModalEl.addEventListener('show.bs.modal', function (e) {
            const btn = e.relatedTarget;
            document.getElementById('payInv').textContent = btn.dataset.inv;
            document.getElementById('payNama').textContent = btn.dataset.nama;
            document.getElementById('payTotal').textContent = btn.dataset.total;
            document.getElementById('payForm').action = '/admin/billing/' + encodeURIComponent(btn.dataset.inv) + '/payment';
        });
    }

    // Manual invoice: dynamic item rows
    const addItemBtn = document.getElementById('addItemBtn');
    if (addItemBtn) {
        addItemBtn.addEventListener('click', function () {
            const rows = document.getElementById('itemRows');
            const idx = rows.children.length;
            const tpl = rows.children[0].cloneNode(true);
            tpl.querySelectorAll('input').forEach((input) => { input.value = input.type === 'number' && input.min === '1' ? 1 : ''; });
            tpl.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/\[\d+\]/, '[' + idx + ']');
            });
            rows.appendChild(tpl);
        });
    }

    // Autosearch pelanggan: input teks + dropdown kustom tepat di bawah input.
    const cstSearch = document.getElementById('cstSearch');
    const cstSelect = document.getElementById('cstSelect');
    const cstHint = document.getElementById('cstSearchHint');
    const cstSuggest = document.getElementById('cstSuggest');
    const cstDataEl = document.getElementById('cstData');
    if (cstSearch && cstSelect && cstSuggest && cstDataEl) {
        const customers = JSON.parse(cstDataEl.textContent || '[]');
        let activeIndex = -1;

        const getMatches = () => {
            const q = cstSearch.value.trim().toLowerCase();
            if (q === '') return [];
            return customers
                .filter((c) => c.nama.toLowerCase().includes(q) || c.code.toLowerCase().includes(q))
                .slice(0, 50);
        };

        const renderSuggest = () => {
            const matches = getMatches();
            activeIndex = -1;
            if (matches.length === 0 || cstSearch.value.trim() === '') {
                cstSuggest.hidden = true;
                cstSuggest.innerHTML = '';
                return;
            }
            cstSuggest.innerHTML = matches.map((c, i) =>
                `<li role="option" data-code="${c.code}" data-nama="${c.nama}" data-paket="${c.paket || ''}" data-idx="${i}">
                   <span class="cst-suggest-code">${c.code}</span>
                   <span class="cst-suggest-nama">${c.nama}</span>
                 </li>`
            ).join('');
            cstSuggest.hidden = false;
        };

        const selectCustomer = (li) => {
            if (!li) return;
            cstSelect.value = li.dataset.code;
            cstSearch.value = li.dataset.nama;
            cstSuggest.hidden = true;
            cstHint.hidden = true;
            const firstRow = document.querySelector('#itemRows .bill-item-row input[name$="[nama]"]');
            if (li.dataset.paket && firstRow && !firstRow.value) {
                firstRow.value = 'Langganan Internet ' + li.dataset.paket;
            }
        };

        cstSearch.addEventListener('input', () => {
            cstSelect.value = ''; // reset pilihan saat teks berubah
            renderSuggest();
        });

        cstSearch.addEventListener('keydown', (e) => {
            const items = [...cstSuggest.querySelectorAll('li')];
            if (cstSuggest.hidden || items.length === 0) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, items.length - 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
            } else if (e.key === 'Enter') {
                if (activeIndex >= 0) { e.preventDefault(); selectCustomer(items[activeIndex]); return; }
            } else if (e.key === 'Escape') {
                cstSuggest.hidden = true; return;
            } else {
                return;
            }
            items.forEach((li, i) => li.classList.toggle('is-active', i === activeIndex));
            items[activeIndex]?.scrollIntoView({ block: 'nearest' });
        });

        cstSuggest.addEventListener('mousedown', (e) => {
            const li = e.target.closest('li[data-code]');
            if (li) { e.preventDefault(); selectCustomer(li); }
        });

        cstSearch.addEventListener('blur', () => {
            // Delay agar klik item sempat tereksekusi.
            setTimeout(() => { cstSuggest.hidden = true; }, 150);
        });

        // Cegah submit bila pelanggan belum dipilih valid.
        cstSearch.closest('form')?.addEventListener('submit', function (e) {
            if (!cstSelect.value) {
                e.preventDefault();
                cstHint.hidden = false;
                cstSearch.focus();
            }
        });
    }

    // Cari invoice & filter status ditangani di modul DataTables (resources/js/datatables.js),
    // karena inline script di sini berjalan sebelum bundle termuat.
})();
</script>
@endpush
