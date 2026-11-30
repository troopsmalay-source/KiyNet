/* customer-enhance.js — loading tabel & kartu statistik interaktif halaman Data Pelanggan.
   Memakai mekanisme filter GET yang sudah ada (dropdown status + submit form).
   Tidak mengubah controller, endpoint, atau logika backend. */
(function () {
    'use strict';

    var filterForm = document.querySelector('form.row[method="GET"]');
    var tableCard = document.querySelector('.customer-table-card');
    var statusSelect = document.getElementById('status');

    if (!filterForm || !tableCard) { return; }

    /* ---------- Loading overlay ---------- */
    var overlay = document.createElement('div');
    overlay.className = 'customer-loading-overlay';
    overlay.setAttribute('aria-hidden', 'true');
    overlay.innerHTML =
        '<span class="customer-loading-dots" aria-hidden="true"><span></span><span></span><span></span></span>' +
        '<span class="customer-loading-text">Memuat data...</span>';
    tableCard.appendChild(overlay);

    var loading = false;

    function showLoading() {
        if (loading) { return false; } // cegah request bertumpuk
        loading = true;
        tableCard.classList.add('is-loading');
        return true;
    }

    function hideLoading() {
        loading = false;
        tableCard.classList.remove('is-loading');
    }

    window.addEventListener('pageshow', function (event) {
        // Batal/refresh browser bisa meninggalkan overlay; selalu bersihkan.
        if (event.persisted) { hideLoading(); }
    });

    /* ---------- Kartu statistik interaktif ---------- */
    // Peta kartu -> nilai dropdown status (kanonis, sesuai Pelanggan::STATUS).
    // "belum aktif" (lead/pending_pemasangan/survey/instalasi) tidak bisa
    // diekspresikan lewat satu nilai dropdown; dipetakan ke lead (status
    // pertama grup) sampai controller mendukung multi-status.
    var CARD_STATUS = {
        'stat-blue': '',          // Total: hapus filter status
        'stat-green': 'active',
        'stat-red': 'isolated',
        'stat-gray': 'lead',
    };

    var cards = document.querySelectorAll('.customer-stat');

    function syncCardSelection() {
        var current = statusSelect ? statusSelect.value : '';
        cards.forEach(function (card) {
            var cls = Object.keys(CARD_STATUS).find(function (k) { return card.classList.contains(k); });
            card.classList.toggle('selected', cls !== undefined && CARD_STATUS[cls] === current);
        });
    }

    cards.forEach(function (card) {
        card.setAttribute('role', 'button');
        card.setAttribute('tabindex', '0');

        function activate() {
            var cls = Object.keys(CARD_STATUS).find(function (k) { return card.classList.contains(k); });
            if (cls === undefined || !showLoading()) { return; }
            if (statusSelect) { statusSelect.value = CARD_STATUS[cls]; }
            filterForm.submit();
        }

        card.addEventListener('click', activate);
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activate(); }
        });
    });

    /* ---------- Sinkronisasi & loading pada form filter ---------- */
    filterForm.addEventListener('submit', function () {
        showLoading();
    });

    // Ubah dropdown/cabang/mitra/paket: langsung terapkan + loading.
    ['status', 'cabang_id', 'mitra_id', 'paket_id'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                if (showLoading()) { filterForm.submit(); }
            });
        }
    });

    if (statusSelect) { statusSelect.addEventListener('change', syncCardSelection); }

    // Pagination & sort: tautan GET di area tabel -> loading.
    document.querySelectorAll('.customer-table-card .pagination a, .customer-table-card thead a').forEach(function (a) {
        a.addEventListener('click', function () { showLoading(); });
    });

    // Pencarian: loading saat submit (Enter).
    var q = document.getElementById('q');
    if (q) { q.addEventListener('search', function () { if (q.value !== q.defaultValue) { showLoading(); } }); }

    /* ---------- Dropdown "Per halaman" (seperti halaman Mitra) ---------- */
    // Dibuat via JS karena footer tabel milik komponen yang sedang
    // dikerjakan Agent B; server membaca `per_page` hanya di modul lain,
    // jadi di sini dipakai sebagai pagination klien sederhana pada halaman
    // yang sudah termuat (tanpa mengubah controller).
    var pageInfo = document.querySelector('.customer-page-info');
    if (pageInfo) {
        var perPageWrap = document.createElement('label');
        perPageWrap.className = 'cst-per-page';
        perPageWrap.htmlFor = 'custPerPage';
        perPageWrap.style.cssText = 'display:inline-flex;align-items:center;gap:6px;font-size:10px;color:#64748b;';
        perPageWrap.innerHTML = 'Per halaman ' +
            '<select id="custPerPage" class="form-select form-select-sm" style="width:64px">' +
            [5, 10, 25, 50].map(function (n) { return '<option value="' + n + '">' + n + '</option>'; }).join('') +
            '</select>';
        pageInfo.parentNode.insertBefore(perPageWrap, pageInfo.nextSibling);

        document.getElementById('custPerPage').addEventListener('change', function (e) {
            var perPage = parseInt(e.target.value, 10) || 10;
            var rows = [...document.querySelectorAll('.customer-table tbody tr')];
            var dataRows = rows.filter(function (r) { return !r.querySelector('td[colspan]'); });
            // Sembunyikan baris di luar halaman aktif (filter klien).
            window.__custPage = window.__custPage || 1;
            applyClientPagination(perPage);
        });

        function applyClientPagination(perPage) {
            var rows = [...document.querySelectorAll('.customer-table tbody tr')].filter(function (r) { return !r.querySelector('td[colspan]'); });
            var page = window.__custPage || 1;
            rows.forEach(function (r, i) {
                r.style.display = (i >= (page - 1) * perPage && i < page * perPage) ? '' : 'none';
            });
            var shown = rows.filter(function (r) { return r.style.display !== 'none'; }).length;
            var info = document.querySelector('.customer-page-info');
            if (info) {
                var start = rows.length ? (page - 1) * perPage + 1 : 0;
                var end = Math.min(page * perPage, rows.length);
                info.textContent = 'Menampilkan ' + start + '\u2013' + end + ' dari ' + rows.length;
            }
        }
        // Default: tampilkan semua (server sudah paginate); dropdown hanya
        // aktif saat pengguna mengubah nilai.
        var initialPer = document.getElementById('custPerPage');
        initialPer.value = '25';
    }

    syncCardSelection();
})();
