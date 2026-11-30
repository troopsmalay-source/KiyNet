@extends('layouts.kinet')

@section('page-title', 'Pengaturan Sistem')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
    <link href="{{ asset('assets/css/settings.css') }}?v=1" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module settings-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Pengaturan Sistem</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Pengaturan Sistem" description="Kelola identitas platform, domain publik, koneksi PostgreSQL, dan mekanisme jaringan AAA. Perubahan infrastruktur ditulis ke .env lalu cache konfigurasi dibersihkan otomatis.">
                <span class="set-head-tag"><i class="bi bi-shield-lock"></i> Super Admin</span>
            </x-page-heading>

            @if ($probe)
                <div class="set-status {{ $probe['ok'] ? 'set-status--ok' : 'set-status--fail' }}" role="status">
                    <i class="bi {{ $probe['ok'] ? 'bi-check-circle-fill' : 'bi-x-octagon-fill' }}"></i>
                    <div class="set-status-copy">
                        <strong>{{ $probe['ok'] ? 'Koneksi database berhasil' : 'Koneksi database gagal' }}</strong>
                        <span>{{ $probe['message'] ?? '' }} @if (!empty($probe['target'])) &middot; {{ $probe['target'] }} @endif @if (!empty($probe['latency_ms'])) &middot; {{ $probe['latency_ms'] }} ms @endif</span>
                    </div>
                </div>
            @endif

            <div class="cst-module">
                <nav class="set-tabs" aria-label="Bagian pengaturan">
                    <button class="set-tab is-active" type="button" data-set-tab="domain"><i class="bi bi-globe2"></i> Domain &amp; Identitas</button>
                    <button class="set-tab" type="button" data-set-tab="database"><i class="bi bi-database-gear"></i> Database</button>
                    <button class="set-tab" type="button" data-set-tab="network"><i class="bi bi-hdd-network"></i> Jaringan AAA</button>
                    <button class="set-tab" type="button" data-set-tab="info"><i class="bi bi-info-circle"></i> Lingkungan</button>
                </nav>

                {{-- ================= DOMAIN & IDENTITAS ================= --}}
                <section class="set-panel cst-card cst-table-card mitra-table-panel" data-set-panel="domain">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-globe2"></i> Domain &amp; Identitas</h3>
                            <p>Dipakai saat platform dipasang di domain lain, subdomain mitra, atau kembali ke domain asli KiNet.</p>
                        </div>
                        <span class="set-badge {{ ($settings['domain']['primary_domain'] ?? '') !== '' ? 'set-badge--ok' : 'set-badge--neutral' }}">
                            {{ ($settings['domain']['primary_domain'] ?? '') !== '' ? $settings['domain']['primary_domain'] : 'APP_URL aktif' }}
                        </span>
                    </header>

                    <form method="POST" action="{{ route('admin.settings.domain') }}">
                        @csrf
                        @method('PUT')
                        <div class="set-panel-body">
                            <div class="set-grid">
                                <div class="set-field">
                                    <label for="primary_domain">Domain utama</label>
                                    <input class="set-input" id="primary_domain" name="primary_domain" type="text"
                                           value="{{ old('primary_domain', $settings['domain']['primary_domain']) }}"
                                           placeholder="me.bexa.ceo">
                                    <span class="hint">Tanpa <code>https://</code>. Kosongkan untuk memakai <code>APP_URL</code> saat ini.</span>
                                </div>
                                <div class="set-field">
                                    <label for="subdomain_suffix">Suffix cookie subdomain</label>
                                    <input class="set-input" id="subdomain_suffix" name="subdomain_suffix" type="text"
                                           value="{{ old('subdomain_suffix', $settings['domain']['subdomain_suffix']) }}"
                                           placeholder="bexa.ceo">
                                    <span class="hint">Kosongkan bila semua akses di satu host. Isi mis. <code>bexa.ceo</code> agar sesi berlaku lintas subdomain mitra.</span>
                                </div>
                                <div class="set-field">
                                    <label for="company_name">Nama perusahaan</label>
                                    <input class="set-input" id="company_name" name="company_name" type="text" required
                                           value="{{ old('company_name', $settings['branding']['company_name']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="invoice_prefix">Prefix invoice</label>
                                    <input class="set-input" id="invoice_prefix" name="invoice_prefix" type="text" required maxlength="12"
                                           value="{{ old('invoice_prefix', $settings['branding']['invoice_prefix']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="support_email">Email dukungan</label>
                                    <input class="set-input" id="support_email" name="support_email" type="email"
                                           value="{{ old('support_email', $settings['branding']['support_email']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="support_phone">Telepon dukungan</label>
                                    <input class="set-input" id="support_phone" name="support_phone" type="text" maxlength="40"
                                           value="{{ old('support_phone', $settings['branding']['support_phone']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="currency">Mata uang</label>
                                    <select class="set-select" id="currency" name="currency">
                                        @foreach (['IDR', 'USD', 'SGD', 'EUR'] as $currency)
                                            <option value="{{ $currency }}" @selected(old('currency', $settings['billing']['currency']) === $currency)>{{ $currency }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="set-field">
                                    <label for="due_days">Jatuh tempo (hari)</label>
                                    <input class="set-input" id="due_days" name="due_days" type="number" min="1" max="90" required
                                           value="{{ old('due_days', $settings['billing']['due_days']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="tax_percent">Pajak (%)</label>
                                    <input class="set-input" id="tax_percent" name="tax_percent" type="number" min="0" max="100" step="0.01" required
                                           value="{{ old('tax_percent', $settings['billing']['tax_percent']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="force_https">Paksa HTTPS</label>
                                    <span class="set-check">
                                        <input id="force_https" name="force_https" type="checkbox" value="1"
                                               @checked(old('force_https', $settings['domain']['force_https'] === '1'))>
                                        <label for="force_https">Arahkan URL aplikasi ke https dan set cookie secure</label>
                                    </span>
                                </div>
                                <div class="set-field set-field--wide">
                                    <label for="invoice_footer">Catatan kaki invoice</label>
                                    <textarea class="set-textarea" id="invoice_footer" name="invoice_footer" maxlength="500">{{ old('invoice_footer', $settings['billing']['invoice_footer']) }}</textarea>
                                </div>
                            </div>

                            <p class="hint" style="margin:12px 0 0">URL efektif sekarang: <strong>{{ $app['effective_url'] }}</strong></p>
                        </div>
                        <footer class="set-panel-foot">
                            <button class="set-btn set-btn--primary" type="submit"><i class="bi bi-check2-circle"></i> Simpan Domain &amp; Identitas</button>
                        </footer>
                    </form>
                </section>

                {{-- ================= DATABASE ================= --}}
                <section class="set-panel cst-card cst-table-card mitra-table-panel" data-set-panel="database" hidden>
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-database-gear"></i> Koneksi Database</h3>
                            <p>Driver aktif: <strong>{{ $database['driver'] }}</strong> &middot; koneksi <strong>{{ $database['connection'] }}</strong>. Kredensial disimpan di <code>.env</code>; kata sandi tidak pernah ditampilkan.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.settings.database.test') }}">
                            @csrf
                            <button class="set-btn set-btn--ghost" type="submit"><i class="bi bi-plug"></i> Tes Koneksi</button>
                        </form>
                    </header>

                    <form method="POST" action="{{ route('admin.settings.database') }}">
                        @csrf
                        @method('PUT')
                        <div class="set-panel-body">
                            <div class="set-grid">
                                <div class="set-field">
                                    <label for="db_connection">Driver</label>
                                    <select class="set-select" id="db_connection" name="db_connection">
                                        @foreach (['pgsql' => 'PostgreSQL', 'mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'sqlite' => 'SQLite'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old('db_connection', $database['driver']) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="set-field">
                                    <label for="db_host">Host</label>
                                    <input class="set-input" id="db_host" name="db_host" type="text"
                                           value="{{ old('db_host', $database['host']) }}" placeholder="127.0.0.1">
                                </div>
                                <div class="set-field">
                                    <label for="db_port">Port</label>
                                    <input class="set-input" id="db_port" name="db_port" type="number" min="1" max="65535"
                                           value="{{ old('db_port', $database['port']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="db_database">Nama database</label>
                                    <input class="set-input" id="db_database" name="db_database" type="text" required
                                           value="{{ old('db_database', $database['database']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="db_username">Username</label>
                                    <input class="set-input" id="db_username" name="db_username" type="text"
                                           value="{{ old('db_username', $database['username']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="db_password">Kata sandi baru</label>
                                    <input class="set-input" id="db_password" name="db_password" type="password" autocomplete="new-password"
                                           placeholder="{{ $database['has_password'] ? '•••••••• (biarkan kosong bila tetap)' : 'Belum diatur' }}">
                                    <span class="hint">Diisi hanya saat rotasi sandi.</span>
                                </div>
                                <div class="set-field">
                                    <label for="radius_connection">Koneksi RADIUS</label>
                                    <input class="set-input" id="radius_connection" name="radius_connection" type="text"
                                           value="{{ old('radius_connection', $radius['connection']) }}" placeholder="radius">
                                    <span class="hint">Nama koneksi di <code>config/database.php</code>. Kosong = proyeksi RADIUS nonaktif.</span>
                                </div>
                                <div class="set-field">
                                    <label>Koneksi database RADIUS (SELECT 1)</label>
                                    <span class="set-check">
                                        <i class="bi bi-info-circle text-secondary"></i>
                                        <span>{{ !$radius['configured'] ? 'Database RADIUS belum diuji: koneksi belum didefinisikan' : ($radius['database_query_ok'] ? 'Query SELECT 1 berhasil; layanan FreeRADIUS dan jalur router belum diuji' : 'Query database gagal; layanan FreeRADIUS dan jalur router belum diuji') }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="set-note" style="margin-top:14px">
                                <i class="bi bi-exclamation-triangle"></i>
                                <span>Tombol tes memeriksa koneksi database aplikasi dengan query baca-saja. Query <code>SELECT 1</code> pada koneksi database RADIUS hanya membuktikan query database berhasil; itu tidak menguji proses FreeRADIUS, UDP 1812/1813, NAS, atau jalur router. Pemeriksaan ini tidak menulis database.</span>
                            </div>
                        </div>
                        <footer class="set-panel-foot">
                            <button class="set-btn set-btn--primary" type="submit"><i class="bi bi-hdd-stack"></i> Uji &amp; Simpan Database</button>
                        </footer>
                    </form>
                </section>

                {{-- ================= JARINGAN ================= --}}
                <section class="set-panel cst-card cst-table-card mitra-table-panel" data-set-panel="network" hidden>
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-hdd-network"></i> Mekanisme Jaringan AAA</h3>
                            <p><code>radius</code> hanya aman setelah database RADIUS terjangkau dan NAS terdaftar. Jangan aktifkan sebelum layanan AAA dan konektivitas router diverifikasi.</p>
                        </div>
                        <span class="set-badge set-badge--warn">Driver {{ strtoupper($network['driver']) }} terkonfigurasi</span>
                    </header>

                    <form method="POST" action="{{ route('admin.settings.network') }}">
                        @csrf
                        @method('PUT')
                        <div class="set-panel-body">
                            <div class="set-note" style="margin-bottom:14px" role="status">
                                <i class="bi bi-info-circle"></i>
                                <span>Catatan konfigurasi: {{ $network['router_total'] ?? '—' }} router dan {{ $network['nas_total'] ?? '—' }} NAS tercatat di aplikasi; RouterOS API {{ $network['routeros_enabled'] ? 'diaktifkan di konfigurasi' : 'dinonaktifkan di konfigurasi' }}; alamat AAA terkonfigurasi <code>{{ $radius['server_address'] ?: 'belum diatur' }}</code>. Query database di atas bukan tes daemon FreeRADIUS atau konektivitas router/NAS.</span>
                            </div>
                            <div class="set-grid">
                                <div class="set-field">
                                    <label for="network_driver">Driver jaringan</label>
                                    <select class="set-select" id="network_driver" name="network_driver">
                                        <option value="fake" @selected($network['driver'] === 'fake')>fake — tanpa efek samping</option>
                                        <option value="radius" @selected($network['driver'] === 'radius')>radius — RADIUS + RouterOS</option>
                                    </select>
                                </div>
                                <div class="set-field">
                                    <label for="routeros_port">Port RouterOS API</label>
                                    <input class="set-input" id="routeros_port" name="routeros_port" type="number" min="1" max="65535" required
                                           value="{{ old('routeros_port', $network['routeros_port']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="routeros_timeout">Timeout API (detik)</label>
                                    <input class="set-input" id="routeros_timeout" name="routeros_timeout" type="number" min="1" max="60" required
                                           value="{{ old('routeros_timeout', $network['routeros_timeout']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="rate_template">Template rate-limit</label>
                                    <input class="set-input" id="rate_template" name="rate_template" type="text" required maxlength="80"
                                           value="{{ old('rate_template', $network['rate_template']) }}">
                                    <span class="hint">Format RouterOS: <code>:uploadM/:downloadM</code></span>
                                </div>
                                <div class="set-field">
                                    <label for="outbox_max_attempts">Maks. percobaan outbox</label>
                                    <input class="set-input" id="outbox_max_attempts" name="outbox_max_attempts" type="number" min="1" max="50" required
                                           value="{{ old('outbox_max_attempts', $network['outbox_max_attempts']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="accounting_stale_minutes">Sesi stale (menit)</label>
                                    <input class="set-input" id="accounting_stale_minutes" name="accounting_stale_minutes" type="number" min="5" max="1440" required
                                           value="{{ old('accounting_stale_minutes', $network['accounting_stale_minutes']) }}">
                                </div>
                                <div class="set-field">
                                    <label for="usage_timezone">Zona waktu pemakaian harian</label>
                                    <input class="set-input" id="usage_timezone" name="usage_timezone" type="text" list="usage_timezone_list"
                                           maxlength="64" required value="{{ old('usage_timezone', $network['usage_timezone']) }}">
                                    <datalist id="usage_timezone_list">
                                        @foreach ($timezones as $tz)
                                            <option value="{{ $tz }}"></option>
                                        @endforeach
                                    </datalist>
                                    <span class="hint">Batas hari rollup pemakaian (<code>NETWORK_USAGE_TIMEZONE</code>), mis. <code>Asia/Jakarta</code>.</span>
                                </div>
                                <div class="set-field set-field--wide">
                                    <label for="routeros_enabled">RouterOS API</label>
                                    <span class="set-check">
                                        <input id="routeros_enabled" name="routeros_enabled" type="checkbox" value="1"
                                               @checked(old('routeros_enabled', $network['routeros_enabled']))>
                                        <label for="routeros_enabled">Aktifkan pengiriman perintah disconnect/CoA ke router</label>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <footer class="set-panel-foot">
                            <div class="set-note" style="margin-right:auto">
                                <i class="bi bi-info-circle"></i>
                                <span>Setelah zona waktu diubah, jalankan <code>php artisan network:rollup-usage --days=7</code> agar <code>usage_date</code> lama ikut dihitung ulang.</span>
                            </div>
                            <button class="set-btn set-btn--primary" type="submit"><i class="bi bi-check2-circle"></i> Simpan Jaringan</button>
                        </footer>
                    </form>
                </section>

                {{-- ================= LINGKUNGAN ================= --}}
                <section class="set-panel cst-card cst-table-card mitra-table-panel" data-set-panel="info" hidden>
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-info-circle"></i> Lingkungan Sistem</h3>
                            <p>Diagnostik runtime untuk memastikan prasyarat deployment terpenuhi.</p>
                        </div>
                        <span class="set-badge {{ $app['has_pgsql'] ? 'set-badge--ok' : 'set-badge--fail' }}">
                            pdo_pgsql {{ $app['has_pgsql'] ? 'aktif' : 'tidak ada' }}
                        </span>
                    </header>
                    <div class="set-panel-body">
                        <dl class="set-info">
                            <div><dt>Laravel</dt><dd>{{ $app['laravel_version'] }}</dd></div>
                            <div><dt>PHP</dt><dd>{{ $app['php_version'] }}</dd></div>
                            <div><dt>Environment</dt><dd>{{ $app['env'] }}</dd></div>
                            <div><dt>Debug</dt><dd>{{ $app['debug'] ? 'aktif' : 'nonaktif' }}</dd></div>
                            <div><dt>APP_URL</dt><dd>{{ $app['url'] }}</dd></div>
                            <div><dt>URL efektif</dt><dd>{{ $app['effective_url'] }}</dd></div>
                            <div><dt>Timezone</dt><dd>{{ $app['timezone'] }}</dd></div>
                            <div><dt>Session domain</dt><dd>{{ $app['session_domain'] ?: 'host request' }}</dd></div>
                            <div><dt>Cookie secure</dt><dd>{{ $app['session_secure'] ? 'ya' : 'tidak' }}</dd></div>
                            <div><dt>.env writable</dt><dd>{{ $app['env_writable'] ? 'ya' : 'tidak' }}</dd></div>
                        </dl>
                    </div>
                </section>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const tabs = document.querySelectorAll('[data-set-tab]');
            const panels = document.querySelectorAll('[data-set-panel]');

            function activate(name) {
                tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.setTab === name));
                panels.forEach((panel) => { panel.hidden = panel.dataset.setPanel !== name; });
            }

            tabs.forEach((tab) => tab.addEventListener('click', () => {
                activate(tab.dataset.setTab);
                if (window.history.replaceState) {
                    window.history.replaceState(null, '', '#' + tab.dataset.setTab);
                }
            }));

            const initial = window.location.hash.replace('#', '');
            if (initial && document.querySelector('[data-set-panel="' + initial + '"]')) {
                activate(initial);
            }
        })();
    </script>
@endpush
