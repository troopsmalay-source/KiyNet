@extends('layouts.kinet')

@section('page-title', 'Router & NAS Jaringan')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
    <link href="{{ asset('assets/css/settings.css') }}?v=5" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module settings-module routers-module">
        @php $networkHome = \App\Domain\Network\Support\NetworkMenu::homeFor(auth()->user(), 'admin.network.routers.index'); @endphp
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            @if ($networkHome)
                <a href="{{ route($networkHome) }}">Jaringan &amp; RADIUS</a>
            @else
                <span>Jaringan &amp; RADIUS</span>
            @endif
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Router &amp; NAS</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Router & NAS Jaringan" description="Perangkat NAS yang memakai secret RADIUS, status koneksi terakhirnya, dan pendaftaran router baru.">
                @if ($canManage)
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#tambahRouterModal"><i class="bi bi-plus-lg"></i> Tambah router</button>
                @endif
            </x-page-heading>

            <x-network.tabs active="routers" />

            @if (session('success'))
                <div class="set-status set-status--ok" role="status">
                    <i class="bi bi-check-circle-fill"></i>
                    <div class="set-status-copy">
                        <strong>Berhasil</strong>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif
            @if ($errors->any())
                <div class="set-status set-status--fail" role="status">
                    <i class="bi bi-x-octagon-fill"></i>
                    <div class="set-status-copy">
                        <strong>Terjadi kesalahan</strong>
                        <span>{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            @if ($secret)
                <section class="set-panel cst-card cst-table-card mitra-table-panel set-secret mb-4">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-key"></i> Secret untuk NAS {{ $secretNasCode }}</h3>
                            <p>Ditampilkan sekali. Blok berikut dipasang di server AAA (<code>clients.conf</code>); jika hilang, putar ulang dari tabel di bawah.</p>
                        </div>
                        <span class="set-badge set-badge--warn"><i class="bi bi-shield-exclamation"></i> Sekali tampil</span>
                    </header>
                    <div class="set-panel-body">
                        <p class="small text-muted mb-2">clients.conf</p>
                        <pre class="bg-dark text-light p-3 rounded small mb-3">{{ $clientsBlock }}</pre>

                        @if (filled($radiusServer))
                            <p class="small fw-semibold mb-1">Side router:</p>
                        @else
                            <p class="small fw-semibold mb-1">Side router (isi <code>RADIUS_SERVER_ADDRESS</code> di .env agar alamat AAA otomatis):</p>
                        @endif
                        <pre class="bg-light p-3 rounded small mb-0">{{ implode("\n", $routerOsHints) }}</pre>
                    </div>
                </section>
            @endif

            <div class="cst-module">
                <section class="set-panel cst-card cst-table-card mitra-table-panel">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-router"></i> Daftar router terdaftar</h3>
                            <p>Perangkat NAS yang memakai secret RADIUS dan status koneksi terakhirnya.</p>
                        </div>
                        <span class="set-badge set-badge--neutral">{{ $routers->count() }} router</span>
                    </header>
                    <div class="cst-table-scroll">
                        <table class="cst-table">
                            <thead>
                                <tr><th>Nama</th><th>Kode NAS</th><th>Alamat NAS</th><th>NAS Identifier</th><th>Interim</th><th>Secret</th><th>Last seen</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($routers as $router)
                                    @php($nas = $nasByRouter->get($router->id))
                                    <tr @if ($nas) id="nas-{{ $nas->id }}" @endif>
                                        <td>{{ $router->nama_router }}<div class="cst-table-sub">{{ $router->lokasi ?: '—' }}</div></td>
                                        <td>{{ $nas?->code ?? '—' }}</td>
                                        <td><code>{{ $router->ip_address }}</code>:{{ $router->api_port }}</td>
                                        <td>{{ $nas?->nas_identifier ?? '—' }}</td>
                                        <td>{{ $nas ? $nas->interim_interval_seconds.'s' : '—' }}</td>
                                        <td>
                                            @if ($nas?->radius_secret_encrypted)
                                                <span class="set-badge set-badge--ok">terenkripsi</span>
                                                <div class="cst-table-sub">{{ $nas->radius_secret_rotated_at?->format('d/m/Y') }}</div>
                                            @elseif ($nas?->radius_secret_reference)
                                                <span class="set-badge set-badge--neutral">referensi eksternal</span>
                                            @else
                                                <span class="set-badge set-badge--fail">belum ada</span>
                                            @endif
                                        </td>
                                        <td>{{ $nas?->last_seen_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="text-end">
                                            @if ($nas && $canManage)
                                                <div class="d-flex gap-1 justify-content-end">
                                                    <form method="POST" action="{{ route('admin.network.routers.probe', $nas) }}">
                                                        @csrf
                                                        <button class="btn btn-sm btn-outline-secondary" type="submit" title="Cek apakah alamat dan port API menjawab (tanpa login, tanpa secret)">
                                                            <i class="bi bi-plug"></i> Uji koneksi
                                                        </button>
                                                    </form>
                                                    @if ($nas->radius_secret_encrypted)
                                                        <form method="POST" action="{{ route('admin.network.routers.secret', $nas) }}">
                                                            @csrf
                                                            <button class="btn btn-sm btn-outline-primary" type="submit" onclick="return confirm('Putar secret RADIUS untuk NAS ini? Router akan menolak kiriman AAA sampai secret baru dipasang di kedua sisi.')">
                                                                <i class="bi bi-arrow-repeat"></i> Putar secret
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-3">Belum ada router terdaftar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                @if ($canManage)
                <div class="modal fade router-modal" id="tambahRouterModal" tabindex="-1" aria-labelledby="tambahRouterModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                        <form class="modal-content" method="POST" action="{{ route('admin.network.routers.store') }}">
                            @csrf
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title" id="tambahRouterModalLabel"><i class="bi bi-plus-lg"></i> Tambah router KiyNet</h5>
                                    <p class="cst-modal-sub">Secret RADIUS dibuat otomatis, disimpan terenkripsi, dan ditampilkan satu kali setelah disimpan.</p>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <div class="router-form-card">
                                <div class="set-grid">
                                    <div class="set-field">
                                        <label for="code">Kode NAS</label>
                                        <input class="set-input" id="code" name="code" type="text" value="{{ old('code') }}" placeholder="KIY-PPP-01" required>
                                        <span class="hint">Unik, dipakai sebagai <code>shortname</code> di clients.conf.</span>
                                    </div>
                                    <div class="set-field">
                                        <label for="name">Nama router</label>
                                        <input class="set-input" id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Jaringan KiyNet Pop Cikedung" required>
                                    </div>
                                    <div class="set-field">
                                        <label for="site_label">Lokasi</label>
                                        <input class="set-input" id="site_label" name="site_label" type="text" value="{{ old('site_label') }}">
                                    </div>
                                    <div class="set-field">
                                        <label for="management_ip">Alamat NAS (sumber ke FreeRADIUS)</label>
                                        <input class="set-input" id="management_ip" name="management_ip" type="text" value="{{ old('management_ip') }}" placeholder="103.28.14.77 atau 10.99.0.1" required>
                                        <span class="hint">IP router yang menjadi sumber paket ke FreeRADIUS. Loopback, link-local, multicast, dan hostname ditolak.</span>
                                    </div>
                                    <div class="set-field">
                                        <label for="nas_identifier">NAS Identifier</label>
                                        <input class="set-input" id="nas_identifier" name="nas_identifier" type="text" value="{{ old('nas_identifier') }}">
                                        <span class="hint">Kosongkan: pakai kode NAS.</span>
                                    </div>
                                    <div class="set-field">
                                        <label for="interim_interval_seconds">Interim update (detik)</label>
                                        <input class="set-input" id="interim_interval_seconds" name="interim_interval_seconds" type="number" min="60" max="3600" value="{{ old('interim_interval_seconds', 300) }}">
                                        <span class="hint">Harus sama dengan <code>interim-update</code> di router.</span>
                                    </div>
                                    <div class="set-field">
                                        <label for="model">Model</label>
                                        <input class="set-input" id="model" name="model" type="text" value="{{ old('model') }}" placeholder="RB5009 / CCR2004">
                                    </div>
                                    <div class="set-field">
                                        <label for="routeros_version">Versi RouterOS</label>
                                        <input class="set-input" id="routeros_version" name="routeros_version" type="text" value="{{ old('routeros_version') }}" placeholder="7.16">
                                    </div>
                                    <div class="set-field">
                                        <label for="api_port">Port API</label>
                                        <input class="set-input" id="api_port" name="api_port" type="number" min="1" max="65535" value="{{ old('api_port', 8728) }}">
                                    </div>
                                    <div class="set-field">
                                        <label for="accounting_enabled">Accounting</label>
                                        <span class="set-check">
                                            <input id="accounting_enabled" name="accounting_enabled" type="checkbox" value="1" @checked(old('accounting_enabled', true))>
                                            <label for="accounting_enabled">Accounting aktif</label>
                                        </span>
                                    </div>
                                    <div class="set-field">
                                        <label for="api_username">User API RouterOS</label>
                                        <input class="set-input" id="api_username" name="api_username" type="text" value="{{ old('api_username') }}" autocomplete="off">
                                    </div>
                                    <div class="set-field">
                                        <label for="api_password">Password API RouterOS</label>
                                        <input class="set-input" id="api_password" name="api_password" type="password" autocomplete="new-password">
                                        <span class="hint">Disimpan terenkripsi; hanya untuk operasi API yang sudah diverifikasi di lab.</span>
                                    </div>
                                </div>

                                <div class="set-note" style="margin-top:14px">
                                    <i class="bi bi-info-circle"></i>
                                    <span>Tombol <strong>Uji koneksi</strong> hanya memeriksa apakah alamat dan port API router menjawab; ia tidak login dan tidak membaca secret, dan <em>Last seen</em> dari hasil uji bukan bukti bahwa paket RADIUS/accounting sudah mengalir.</span>
                                </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="set-btn set-btn--ghost" data-bs-dismiss="modal">Batal</button>
                                <button class="set-btn set-btn--primary" type="submit"><i class="bi bi-check2-circle"></i> Daftarkan router</button>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
            </div>
        </section>
    </div>
@endsection
