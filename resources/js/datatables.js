import $ from 'jquery';
import DataTable from 'datatables.net-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import '../css/datatables.css';

window.$ = window.jQuery = $;
DataTable.use($);

const escapeHtml = (value) => $('<div>').text(value ?? '').html();
const escapeAttr = (value) => escapeHtml(value).replace(/"/g, '&quot;');
const statusClass = (status) => ({
    aktif: 'is-active',
    active: 'is-active',
    nonaktif: 'is-inactive',
    inactive: 'is-inactive',
    calon: 'is-warning',
    isolir: 'is-danger',
    isolated: 'is-danger',
    suspend: 'is-danger',
    terminated: 'is-danger',
    expired: 'is-danger',
    lead: 'is-warning',
    pending_pemasangan: 'is-warning',
    survey: 'is-warning',
    instalasi: 'is-warning',
    relokasi: 'is-warning'
}[status] ?? 'is-inactive');

const serverColumns = {
    pelanggan: [
        { data: 'kode_pelanggan', render: DataTable.render.text() },
        { data: 'nama_pelanggan', render: DataTable.render.text() },
        { data: 'no_hp', render: DataTable.render.text() },
        { data: 'mitra', render: (value) => escapeHtml(value || 'Langsung') },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${statusClass(value)}">${escapeHtml(value)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><button type="button" class="btn btn-customer-detail" data-bs-toggle="modal" data-bs-target="#customerDetailModal" data-kode_pelanggan="${escapeAttr(row.kode_pelanggan)}" data-nama_pelanggan="${escapeAttr(row.nama_pelanggan)}" data-no_hp="${escapeAttr(row.no_hp)}" data-mitra="${escapeAttr(row.mitra)}" data-status="${escapeAttr(row.status)}" data-update-url="${escapeAttr(row.update_url)}" data-email="${escapeAttr(row.email)}" data-alamat_pasang="${escapeAttr(row.alamat_pasang)}" aria-label="Detail"><i class="bi bi-eye"></i> Detail</button><button type="button" class="btn btn-customer-edit" data-bs-toggle="modal" data-bs-target="#customerFormModal" data-kode_pelanggan="${escapeAttr(row.kode_pelanggan)}" data-update-url="${escapeAttr(row.update_url)}" data-nama_pelanggan="${escapeAttr(row.nama_pelanggan)}" data-no_hp="${escapeAttr(row.no_hp)}" data-email="${escapeAttr(row.email)}" data-alamat_pasang="${escapeAttr(row.alamat_pasang)}" data-mitra="${escapeAttr(row.mitra)}" data-mitra-id="${escapeAttr(row.mitra_id)}" data-status="${escapeAttr(row.status)}"><i class="bi bi-pencil"></i> Edit</button></div>` }
    ],
    cabang: [
        { data: 'kode_cabang', render: DataTable.render.text() },
        { data: 'nama_cabang', render: DataTable.render.text() },
        { data: 'admin', render: (value) => escapeHtml(value || '—') },
        { data: 'area_coverage', render: (value) => escapeHtml(value ? (value.length > 60 ? value.slice(0, 60) + '…' : value) : '—') },
        { data: 'mitra_count', render: DataTable.render.number('.', ',', 0) },
        { data: 'pelanggan_count', render: DataTable.render.number('.', ',', 0) },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${value === 'aktif' ? 'is-active' : 'is-inactive'}">${escapeHtml(value)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><button type="button" class="btn btn-customer-detail" data-bs-toggle="modal" data-bs-target="#cabangDetailModal" data-kode_cabang="${escapeAttr(row.kode_cabang)}" data-nama_cabang="${escapeAttr(row.nama_cabang)}" data-alamat="${escapeAttr(row.alamat)}" data-area_coverage="${escapeAttr(row.area_coverage)}" data-admin="${escapeAttr(row.admin)}" data-mitra_count="${escapeAttr(row.mitra_count)}" data-pelanggan_count="${escapeAttr(row.pelanggan_count)}" data-status="${escapeAttr(row.status)}" data-update-url="${escapeAttr(row.update_url)}" data-status-url="${escapeAttr(row.status_url)}" aria-label="Detail cabang"><i class="bi bi-eye"></i> Detail</button><button type="button" class="btn btn-customer-edit" data-bs-toggle="modal" data-bs-target="#cabangFormModal" data-update-url="${escapeAttr(row.update_url)}" data-kode_cabang="${escapeAttr(row.kode_cabang)}" data-nama_cabang="${escapeAttr(row.nama_cabang)}" data-alamat="${escapeAttr(row.alamat)}" data-area_coverage="${escapeAttr(row.area_coverage)}" data-admin="${escapeAttr(row.admin)}" data-status="${escapeAttr(row.status)}"><i class="bi bi-pencil"></i> Edit</button></div>` }
    ],
    mitra: [
        { data: 'kode_mitra', render: DataTable.render.text() },
        { data: 'nama_mitra', render: (value, type, row) => type === 'display' ? `<a class="cst-code" href="${escapeAttr(row.show_url)}" title="Lihat pelanggan mitra">${escapeHtml(value)}</a>` : value },
        { data: 'nama_pic', render: (value) => escapeHtml(value || '—') },
        { data: 'no_hp', render: (value) => escapeHtml(value || '—') },
        { data: 'email', render: (value) => escapeHtml(value || '—') },
        { data: 'pelanggan_count', render: DataTable.render.number('.', ',', 0) },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${statusClass(value)}">${escapeHtml(value)}</span>` : value },
        { data: null, orderable: false, searchable: false, __isAction: true, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><button type="button" class="btn btn-customer-detail" data-bs-toggle="modal" data-bs-target="#mitraDetailModal" data-kode_mitra="${escapeAttr(row.kode_mitra)}" data-nama_mitra="${escapeAttr(row.nama_mitra)}" data-nama_pic="${escapeAttr(row.nama_pic)}" data-no_hp="${escapeAttr(row.no_hp)}" data-email="${escapeAttr(row.email)}" data-pelanggan_count="${escapeAttr(row.pelanggan_count)}" data-status="${escapeAttr(row.status)}" data-alamat="${escapeAttr(row.alamat)}" data-update-url="${escapeAttr(row.update_url)}" aria-label="Detail mitra"><i class="bi bi-eye"></i> Detail</button><button type="button" class="btn btn-customer-edit" data-bs-toggle="modal" data-bs-target="#mitraFormModal" data-update-url="${escapeAttr(row.update_url)}" data-kode_mitra="${escapeAttr(row.kode_mitra)}" data-nama_mitra="${escapeAttr(row.nama_mitra)}" data-nama_pic="${escapeAttr(row.nama_pic)}" data-no_hp="${escapeAttr(row.no_hp)}" data-email="${escapeAttr(row.email)}" data-status="${escapeAttr(row.status)}" data-alamat="${escapeAttr(row.alamat)}"><i class="bi bi-pencil"></i> Edit</button></div>` }
    ],
    paket: [
        { data: 'kode_paket', render: DataTable.render.text() },
        { data: 'nama_paket', render: DataTable.render.text() },
        { data: 'download_mbps', render: (value, type) => type === 'display' ? (value ? `${escapeHtml(value)} Mbps` : '—') : (value ?? 0) },
        { data: 'upload_mbps', render: (value, type) => type === 'display' ? (value ? `${escapeHtml(value)} Mbps` : '—') : (value ?? 0) },
        { data: 'harga', render: (value, type) => type === 'display' ? `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}` : Number(value) },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : (row.is_promo ? `<span class="status-badge is-warning">${escapeHtml(row.promo_label)}</span>` : '<span class="text-muted">—</span>') },
        { data: 'is_active', render: (value, type) => type === 'display' ? `<span class="status-badge ${value ? 'is-active' : 'is-inactive'}">${value ? 'Aktif' : 'Nonaktif'}</span>` : Number(Boolean(value)) },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><a class="btn btn-customer-detail" href="${row.show_url}" aria-label="Detail paket"><i class="bi bi-eye"></i> Detail</a><a class="btn btn-customer-edit" href="${row.edit_url}"><i class="bi bi-pencil"></i> Edit</a></div>` }
    ],
    langganan: [
        { data: 'kode_pelanggan', render: DataTable.render.text() },
        { data: 'nama_pelanggan', render: DataTable.render.text() },
        { data: 'nama_paket', render: DataTable.render.text() },
        { data: 'tanggal_aktivasi', render: (value) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`)) : '—' },
        { data: 'tanggal_jatuh_tempo', render: (value) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`)) : '—' },
        { data: 'harga_snapshot', render: (value, type) => type === 'display' ? `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}` : Number(value) },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${statusClass(value)}">${escapeHtml(({ menunggu: 'Menunggu', aktif: 'Aktif', ditangguhkan: 'Ditangguhkan', berhenti: 'Berhenti' })[value] ?? value)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><button type="button" class="btn btn-customer-edit" data-bs-toggle="modal" data-bs-target="#langgananFormModal" data-update-url="${escapeAttr(row.update_url)}" data-pelanggan_id="${escapeAttr(row.pelanggan_id)}" data-paket_internet_id="${escapeAttr(row.paket_internet_id)}" data-tanggal_aktivasi="${escapeAttr(row.tanggal_aktivasi)}" data-tanggal_jatuh_tempo="${escapeAttr(row.tanggal_jatuh_tempo)}" data-tanggal_berakhir="${escapeAttr(row.tanggal_berakhir)}" data-masa_tenggang_hari="${escapeAttr(row.masa_tenggang_hari)}" data-status="${escapeAttr(row.status)}" data-pppoe_username="${escapeAttr(row.pppoe_username)}" data-ip_static="${escapeAttr(row.ip_static)}" data-profile_router="${escapeAttr(row.profile_router)}" data-kode_pelanggan="${escapeAttr(row.kode_pelanggan)}"><i class="bi bi-pencil"></i> Edit</button></div>` }
    ],
    billing: [
        { data: 'no_invoice', render: (value, type, row) => type === 'display' ? `<a class="cst-code" href="${row.show_url}">#${escapeHtml(value)}</a>` : value },
        { data: 'nama', render: (value, type, row) => type === 'display' ? `<div class="cst-person"><span class="cst-avatar cst-avatar--${escapeHtml((value ?? '?').toLowerCase().slice(0, 1))}">${escapeHtml((value ?? '?').slice(0, 1))}</span><span class="cst-person-info"><strong>${escapeHtml(value)}</strong><span>${escapeHtml(row.no_cst)}</span></span></div>` : value },
        { data: 'mitra', render: (value, type, row) => type === 'display' ? (value ? `<span class="cst-cell-strong">${escapeHtml(value)}</span>${row.kode_mitra ? `<span class="cst-sub">${escapeHtml(row.kode_mitra)}</span>` : ''}` : '<span class="text-muted">—</span>') : (value ?? '') },
        { data: 'tipe', render: (value, type, row) => type === 'display' ? `<span class="cst-type-badge">${escapeHtml(row.tipe_label)}</span><span class="cst-cell-strong cst-mt">${escapeHtml(row.paket)}</span>` : value },
        { data: 'tanggal_terbit', render: (value, type, row) => type === 'display' ? `<span class="cst-cell-strong">${escapeHtml(row.terbit_label)}</span><span class="cst-sub">Jatuh tempo: ${escapeHtml(row.jatuh_label)}</span>` : value },
        { data: 'total', render: (value, type) => type === 'display' ? `<span class="cst-cell-strong bill-nominal">Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}</span>` : Number(value) },
        { data: 'status', render: (value, type, row) => type === 'display' ? `<span class="cst-badge cst-badge--status${escapeHtml(row.eff_status)}">${escapeHtml(row.status_label)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><a class="btn btn-customer-detail" href="${row.show_url}" title="Cetak / PDF"><i class="bi bi-printer"></i> Cetak</a></div>` }
    ],
    tagihan: [
        { data: 'no_invoice', render: DataTable.render.text() },
        { data: 'kode_pelanggan', render: DataTable.render.text() },
        { data: 'nama_pelanggan', render: DataTable.render.text() },
        { data: 'nama_paket', render: DataTable.render.text() },
        { data: 'periode', render: (value) => value ? new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(new Date(`${value}-01T00:00:00`)) : '—' },
        { data: 'jatuh_tempo', render: (value) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`)) : '—' },
        { data: 'total_tagihan', render: (value, type) => type === 'display' ? `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}` : Number(value) },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${({ lunas: 'is-active', sebagian: 'is-warning', belum_bayar: 'is-warning', dibatalkan: 'is-inactive' })[value] ?? 'is-inactive'}">${escapeHtml(({ belum_bayar: 'Belum dibayar', sebagian: 'Sebagian', lunas: 'Lunas', dibatalkan: 'Dibatalkan', draft: 'Draft' })[value] ?? value)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><a class="btn btn-customer-detail" href="${row.show_url}" aria-label="Lihat tagihan"><i class="bi bi-eye"></i> Detail</a></div>` }
    ],
    pengingat: [
        { data: 'no_invoice', render: DataTable.render.text() },
        { data: 'kode_pelanggan', render: DataTable.render.text() },
        { data: 'nama_pelanggan', render: DataTable.render.text() },
        { data: 'no_hp', render: DataTable.render.text() },
        { data: 'nama_paket', render: DataTable.render.text() },
        { data: 'jatuh_tempo', render: (value) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(`${value}T00:00:00`)) : '—' },
        { data: 'sisa_tagihan', render: (value, type) => type === 'display' ? `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}` : Number(value) },
        { data: 'status', render: (value, type) => type === 'display' ? `<span class="status-badge ${value === 'sebagian' ? 'is-warning' : (value === 'belum_bayar' ? 'is-danger' : 'is-active')}">${escapeHtml(({ belum_bayar: 'Belum dibayar', sebagian: 'Dibayar sebagian', lunas: 'Lunas', dibatalkan: 'Dibatalkan' })[value] ?? value)}</span>` : value },
        { data: null, orderable: false, searchable: false, render: (_value, type, row) => type !== 'display' ? '' : `<div class="table-actions"><a class="btn btn-customer-detail" href="${row.show_url}" aria-label="Lihat detail tagihan"><i class="bi bi-eye"></i> Detail</a></div>` }
    ],
    pajak: [
        { data: 'mitra', render: (value, type, row) => type === 'display' ? `<div class="cst-person"><span class="cst-avatar cst-avatar--${escapeHtml((value ?? '?').toLowerCase().slice(0, 1))}">${escapeHtml((value ?? '?').slice(0, 1))}</span><span class="cst-person-info"><strong>${escapeHtml(value)}</strong><span>${escapeHtml(row.kode_mitra ?? '')}</span></span></div>` : value },
        { data: 'category', render: DataTable.render.text() },
        { data: 'period', render: DataTable.render.text() },
        { data: 'gross_amount_idr', render: (value, type) => type === 'display' ? `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}` : Number(value) },
        { data: 'tax_amount_idr', render: (value, type) => type === 'display' ? `<span class="cst-cell-strong bill-nominal">Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 0 })}</span>` : Number(value) },
        { data: 'status', render: (value, type, row) => type === 'display' ? `<span class="status-badge ${({ draft: 'is-inactive', submitted: 'is-warning', approved: 'is-active', rejected: 'is-danger', changes_requested: 'is-warning' })[value] ?? 'is-inactive'}">${escapeHtml(row.status_label)}</span>` : value },
        { data: 'submitted_at', render: DataTable.render.text() }
    ]
};

const tableLanguage = {
    processing: 'Memuat data...',
    search: 'Cari:',
    lengthMenu: 'Tampilkan _MENU_',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data untuk ditampilkan',
    infoFiltered: '(disaring dari _MAX_ total data)',
    loadingRecords: 'Memuat...',
    zeroRecords: 'Data yang dicari tidak ditemukan',
    emptyTable: 'Belum ada data untuk ditampilkan',
    paginate: {
        first: '<i class="bi bi-chevron-double-left" aria-hidden="true"></i><span class="visually-hidden">Pertama</span>',
        last: '<i class="bi bi-chevron-double-right" aria-hidden="true"></i><span class="visually-hidden">Terakhir</span>',
        next: '<i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Berikutnya</span>',
        previous: '<i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Sebelumnya</span>'
    },
    aria: {
        sortAscending: ': aktifkan untuk mengurutkan menaik',
        sortDescending: ': aktifkan untuk mengurutkan menurun',
        paginate: { first: 'Halaman pertama', last: 'Halaman terakhir', next: 'Halaman berikutnya', previous: 'Halaman sebelumnya', number: 'Halaman %d' }
    }
};

document.querySelectorAll('table.js-data-table').forEach((table) => {
    const type = table.dataset.tableType;
    const isServerSide = table.dataset.serverSide === 'true';
    const options = {
        language: tableLanguage,
        pageLength: isServerSide ? 10 : 5,
        lengthMenu: [5, 10, 25, 50],
        autoWidth: false,
        order: [],
        responsive: false,
        searching: true,
        paging: true,
        info: true,
        columnDefs: [{ targets: '_all', defaultContent: '—' }]
    };

    // Tabel dengan fitur checkbox hapus massal.
    const bulkDeleteUrls = {
        pelanggan: '/admin/pelanggan/bulk',
        mitra: '/admin/mitra/bulk',
        cabang: '/admin/cabang-area/bulk',
        langganan: '/admin/regis-aktivasi/bulk',
        paket: '/admin/paket/bulk'
    };

    const canManage = table.dataset.canManage !== '0';

    if (bulkDeleteUrls[type] && canManage) {
        options.columns = [{ data: null, orderable: false, searchable: false, width: '36px', className: 'dt-body-center', render: (data, type, row) => type === 'display' ? `<input class="form-check-input row-check" type="checkbox" value="${escapeAttr(row.id)}" aria-label="Pilih baris">` : '' }];
    }

    if (isServerSide) {
        options.processing = true;
        options.serverSide = true;
        options.searchDelay = 350;
        options.ajax = { url: table.dataset.ajaxUrl, type: 'GET' };
        if (type === 'cabang') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('cabangStatusFilter')?.value ?? '';
            };
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> cabang',
                infoEmpty: 'Tidak ada cabang untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total cabang)',
                lengthMenu: 'Per halaman _MENU_'
            };
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        if (type === 'mitra') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('mitraStatusFilter')?.value ?? '';
            };
            // Footer disamakan dengan paginasi CST Internal (cst-pagination).
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> pelanggan',
                infoEmpty: 'Tidak ada mitra untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total mitra)',
                lengthMenu: 'Per halaman _MENU_'
            };
            // Pencarian dipindah ke header kartu, sejajar dengan filter status.
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        if (type === 'pelanggan') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('customerStatusFilter')?.value ?? '';
                data.mitra_id = document.getElementById('customerMitraFilter')?.value ?? '';
            };
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> pelanggan',
                infoEmpty: 'Tidak ada pelanggan untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total pelanggan)',
                lengthMenu: 'Per halaman _MENU_'
            };
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        if (type === 'paket') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('paketStatusFilter')?.value ?? '';
            };
        }
        if (type === 'langganan') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('langgananStatusFilter')?.value ?? '';
            };
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> langganan',
                infoEmpty: 'Tidak ada langganan untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total langganan)',
                lengthMenu: 'Per halaman _MENU_'
            };
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        if (type === 'billing') {
            options.searching = false;
            options.ajax.data = (data) => {
                const searchParams = new URL(table.dataset.ajaxUrl, window.location.origin).searchParams;
                const toolbar = document.querySelector('.bill-toolbar');
                if (toolbar) {
                    const f = new FormData(toolbar.querySelector('form'));
                    ['q', 'status', 'tipe', 'dari', 'sampai'].forEach((key) => {
                        const value = f.get(key);
                        if (value) data[key] = value;
                    });
                }
                // Kata kunci dari kolom "Cari invoice" di header kartu.
                const searchValue = document.getElementById('billingSearch')?.value;
                if (searchValue) data.q = searchValue;
                // Filter dari dropdown "Status tagihan".
                const tileStatus = searchParams.get('status');
                const filterValue = document.getElementById('billingStatusFilter')?.value;
                if (filterValue) data.status = filterValue;
                else if (tileStatus) data.status = tileStatus;
            };
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> tagihan',
                infoEmpty: 'Tidak ada tagihan untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total tagihan)',
                lengthMenu: 'Per halaman _MENU_'
            };
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        if (type === 'tagihan') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('tagihanStatusFilter')?.value ?? '';
            };
        }
        if (type === 'pengingat') {
            options.ajax.data = (data) => {
                data.days = document.querySelector('.pengingat-tab.is-selected')?.dataset.pengingatDays ?? '';
            };
        }
        if (type === 'pajak') {
            options.ajax.data = (data) => {
                data.status = document.getElementById('pajakStatusFilter')?.value ?? '';
            };
            options.language = {
                ...tableLanguage,
                info: 'Menampilkan <strong>_START_ – _END_</strong> dari <strong>_TOTAL_</strong> penyampaian',
                infoEmpty: 'Tidak ada penyampaian pajak untuk ditampilkan',
                infoFiltered: '(disaring dari _MAX_ total penyampaian)',
                lengthMenu: 'Per halaman _MENU_'
            };
            options.layout = { topStart: null, topEnd: null, bottomStart: ['info', 'pageLength'], bottomEnd: 'paging' };
        }
        // Non-manage (mis. akun mitra) tidak melihat kolom aksi.
        const columns = canManage ? serverColumns[type] : serverColumns[type].filter((c) => !c.__isAction);
        options.columns = [...(options.columns ?? []), ...columns];
        options.drawCallback = () => {
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach((row) => {
                const cells = row.querySelectorAll('td');
                if (cells.length === 1 && cells[0].hasAttribute('colspan')) row.remove();
            });
            if (bulkDeleteUrls[type] && canManage) bindRowChecks();
        };
    }

    const dataTable = $(table).DataTable(options);

    // ---------- Checkbox hapus massal ----------
    let bulkBar = null;
    let bulkForm = null;
    let selectAll = null;

    function ensureBulkBar() {
        if (bulkBar || !bulkDeleteUrls[type]) return;
        const panel = table.closest('.mitra-table-panel, .cst-table-card, section') || table.parentElement;
        const head = panel?.querySelector('.mitra-table-heading, .cst-table-head, .paket-table-heading') || panel?.querySelector('header');
        bulkBar = document.createElement('div');
        bulkBar.className = 'bulk-delete-bar';
        bulkBar.hidden = true;
        bulkBar.innerHTML = `
            <span class="bulk-delete-info"><strong data-bulk-count>0</strong> data dipilih</span>
            <form method="POST" action="${bulkDeleteUrls[type]}" data-confirm="Hapus data yang dipilih? Tindakan ini tidak bisa dibatalkan." data-bulk-form>
                <input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]')?.content ?? ''}">
                <input type="hidden" name="_method" value="DELETE">
                <div data-bulk-ids></div>
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Hapus</button>
            </form>`;
        head?.after(bulkBar) || panel?.prepend(bulkBar);
        bulkForm = bulkBar.querySelector('[data-bulk-form]');

        // Isi ids sebelum submit: confirm-delete.js menghentikan event submit
        // (capture) lalu mensubmit ulang form, jadi ids harus sudah ada di DOM.
        bulkBar.querySelector('button[type=submit]').addEventListener('click', () => {
            const ids = getCheckedIds();
            const wrap = bulkForm.querySelector('[data-bulk-ids]');
            wrap.innerHTML = ids.map((id) => `<input type="hidden" name="ids[]" value="${escapeAttr(String(id))}">`).join('');
        });

        // Header kolom pertama = pilih semua (hanya untuk user dengan aksi massal).
        if (canManage) {
            const th = table.querySelector('thead tr th:first-child');
            if (th) {
                th.classList.add('dt-body-center');
                th.innerHTML = '<input class="form-check-input select-all-check" type="checkbox" aria-label="Pilih semua baris">';
                selectAll = th.querySelector('.select-all-check');
                selectAll.addEventListener('change', () => {
                    table.querySelectorAll('tbody .row-check').forEach((cb) => {
                        cb.checked = selectAll.checked;
                    });
                    updateBulkBar();
                });
            }
        }
    }

    function getCheckedIds() {
        return [...table.querySelectorAll('tbody .row-check:checked')].map((cb) => cb.value);
    }

    function updateBulkBar() {
        if (!bulkBar) return;
        const ids = getCheckedIds();
        bulkBar.hidden = ids.length === 0;
        bulkBar.querySelector('[data-bulk-count]').textContent = ids.length;
        if (selectAll) selectAll.checked = ids.length > 0 && table.querySelectorAll('tbody .row-check').length === ids.length;
    }

    function bindRowChecks() {
        table.querySelectorAll('tbody .row-check').forEach((cb) => {
            if (cb.dataset.bound) return;
            cb.dataset.bound = '1';
            cb.addEventListener('change', updateBulkBar);
        });
        updateBulkBar();
    }

    if (bulkDeleteUrls[type]) {
        ensureBulkBar();
        table.addEventListener('change', (e) => {
            if (e.target.matches('.row-check')) updateBulkBar();
        });
    }
    // ---------- akhir checkbox hapus massal ----------

    if (type === 'mitra' || type === 'pelanggan' || type === 'cabang' || type === 'langganan') {
        const searchInput = document.getElementById(type === 'mitra' ? 'mitraSearch' : type === 'cabang' ? 'cabangSearch' : type === 'langganan' ? 'langgananSearch' : 'customerSearch');
        const statusFilter = document.getElementById(type === 'mitra' ? 'mitraStatusFilter' : type === 'cabang' ? 'cabangStatusFilter' : type === 'langganan' ? 'langgananStatusFilter' : 'customerStatusFilter');
        const statusCards = document.querySelectorAll(`[data-${type}-status-card]`);
        let searchTimer;
        searchInput?.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => dataTable.search(searchInput.value).draw(), 300);
        });

        const applyStatus = (status) => {
            statusFilter.value = status;
            statusCards.forEach((card) => {
                const isSelected = card.dataset[`${type}StatusCard`] === status;
                card.classList.toggle('is-selected', isSelected);
                card.setAttribute('aria-pressed', String(isSelected));
            });
            dataTable.ajax.reload();
        };

        statusFilter?.addEventListener('change', () => applyStatus(statusFilter.value));
        statusCards.forEach((card) => card.addEventListener('click', () => applyStatus(card.dataset[`${type}StatusCard`])));

        if (type === 'pelanggan') {
            document.getElementById('customerMitraFilter')?.addEventListener('change', () => dataTable.ajax.reload());
        }
    }

    if (type === 'paket') {
        const statusFilter = document.getElementById('paketStatusFilter');
        const statusCards = document.querySelectorAll('[data-paket-status-card]');
        const applyStatus = (status) => {
            statusFilter.value = status;
            statusCards.forEach((card) => {
                const isSelected = card.dataset.paketStatusCard === status;
                card.classList.toggle('is-selected', isSelected);
                card.setAttribute('aria-pressed', String(isSelected));
            });
            dataTable.ajax.reload();
        };

        statusFilter.addEventListener('change', () => applyStatus(statusFilter.value));
        statusCards.forEach((card) => card.addEventListener('click', () => applyStatus(card.dataset.paketStatusCard)));
    }

    if (type === 'langganan') {
        const statusFilter = document.getElementById('langgananStatusFilter');
        const statusCards = document.querySelectorAll('[data-langganan-status-card]');
        const applyStatus = (status) => {
            statusFilter.value = status;
            statusCards.forEach((card) => {
                const isSelected = card.dataset.langgananStatusCard === status;
                card.classList.toggle('is-selected', isSelected);
                card.setAttribute('aria-pressed', String(isSelected));
            });
            dataTable.ajax.reload();
        };

        statusFilter.addEventListener('change', () => applyStatus(statusFilter.value));
        statusCards.forEach((card) => card.addEventListener('click', () => applyStatus(card.dataset.langgananStatusCard)));
    }

    if (type === 'tagihan') {
        const statusFilter = document.getElementById('tagihanStatusFilter');
        const statusCards = document.querySelectorAll('[data-tagihan-status-card]');
        const applyStatus = (status) => {
            statusFilter.value = status;
            statusCards.forEach((card) => {
                const isSelected = card.dataset.tagihanStatusCard === status;
                card.classList.toggle('is-selected', isSelected);
                card.setAttribute('aria-pressed', String(isSelected));
            });
            dataTable.ajax.reload();
        };

        statusFilter.addEventListener('change', () => applyStatus(statusFilter.value));
        statusCards.forEach((card) => card.addEventListener('click', () => applyStatus(card.dataset.tagihanStatusCard)));
    }

    if (type === 'pengingat') {
        const tabs = document.querySelectorAll('[data-pengingat-days]');
        const heading = document.querySelector('[data-pengingat-heading]');
        const headings = {
            '': 'Semua pelanggan',
            '7': 'Jatuh tempo dalam 7 hari',
            '3': 'Jatuh tempo dalam 3 hari',
            '1': 'Jatuh tempo besok'
        };

        tabs.forEach((tab) => tab.addEventListener('click', () => {
            tabs.forEach((item) => {
                const isSelected = item === tab;
                item.classList.toggle('is-selected', isSelected);
                item.setAttribute('aria-selected', String(isSelected));
            });
            heading.textContent = headings[tab.dataset.pengingatDays] ?? headings[''];
            dataTable.ajax.reload();
        }));
    }

    if (type === 'pajak') {
        const searchInput = document.getElementById('pajakSearch');
        const statusFilter = document.getElementById('pajakStatusFilter');
        const statusCards = document.querySelectorAll('[data-pajak-status-card]');
        let searchTimer;
        searchInput?.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => dataTable.search(searchInput.value).draw(), 300);
        });

        const applyStatus = (status) => {
            statusFilter.value = status;
            statusCards.forEach((card) => {
                const isSelected = card.dataset.pajakStatusCard === status;
                card.classList.toggle('is-selected', isSelected);
                card.setAttribute('aria-pressed', String(isSelected));
            });
            dataTable.ajax.reload();
        };

        statusFilter?.addEventListener('change', () => applyStatus(statusFilter.value));
        statusCards.forEach((card) => card.addEventListener('click', () => applyStatus(card.dataset.pajakStatusCard)));
    }

    if (type === 'billing') {
        // Server-side: kirim kata kunci sebagai `q` (dibaca controller), bukan .search() lokal.
        const searchInput = document.getElementById('billingSearch');
        const statusFilter = document.getElementById('billingStatusFilter');
        let searchTimer;
        searchInput?.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => dataTable.ajax.reload(null, false), 350);
        });
        statusFilter?.addEventListener('change', () => dataTable.ajax.reload(null, false));
    }
});
