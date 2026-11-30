@section('page-title', 'Profil akun')

@extends('layouts.kinet')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
    <link href="{{ asset('assets/css/customer-management.css') }}?v=22" rel="stylesheet">
    <link href="{{ asset('assets/css/settings.css') }}?v=2" rel="stylesheet">
@endpush

@section('content')
    <div class="mitra-module settings-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Profil akun</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading title="Profil akun" description="Kelola informasi profil dan keamanan akun Anda." />

            <div class="cst-module">
                <div class="row g-3 align-items-start">
                    <div class="col-lg-6">
                        <section class="cst-card cst-table-card mitra-table-panel h-100" aria-label="Informasi profil">
                            <header class="cst-table-head mitra-table-heading">
                                <div>
                                    <h3>Informasi profil</h3>
                                    <p>Perbarui nama dan alamat email akun Anda.</p>
                                </div>
                            </header>
                            <div class="set-panel-body">
                                @include('profile.partials.update-profile-information-form')
                            </div>
                        </section>
                    </div>

                    <div class="col-lg-6">
                        <section class="cst-card cst-table-card mitra-table-panel h-100" aria-label="Ubah kata sandi">
                            <header class="cst-table-head mitra-table-heading">
                                <div>
                                    <h3>Ubah kata sandi</h3>
                                    <p>Gunakan kata sandi yang kuat untuk menjaga keamanan akun.</p>
                                </div>
                            </header>
                            <div class="set-panel-body">
                                @include('profile.partials.update-password-form')
                            </div>
                        </section>
                    </div>
                </div>

                @if ($canViewMitraAccounts)
                <section class="cst-card cst-table-card mitra-table-panel mt-3" aria-label="User login">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-box-arrow-in-right"></i> User Login</h3>
                            <p>{{ $canManageMitraAccounts ? 'Kelola akun login mitra &amp; admin mitra pada platform.' : 'Akun login milik mitra Anda beserta admin mitranya.' }}</p>
                        </div>
                        <span class="set-badge set-badge--neutral">{{ $mitraAccounts->count().' akun mitra' }}</span>
                    </header>

                    @if ($canAddAdminMitra)
                    <div class="set-panel-body">
                        @if (session('status') === 'mitra-user-created')
                            <div class="set-status set-status--ok" role="status" style="margin-bottom:10px">
                                <i class="bi bi-check-circle-fill"></i>
                                <div class="set-status-copy"><strong>Akun login admin mitra dibuat</strong><span>{{ session('mitra_user_email') }}</span></div>
                            </div>
                        @endif
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addMitraAccountModal">
                            <i class="bi bi-person-plus me-1"></i> Tambah Admin Mitra
                        </button>
                    </div>
                    @endif

                    @if (session('status') === 'mitra-user-deleted')
                        <div class="set-status set-status--ok" role="status" style="margin:0 20px 10px">
                            <i class="bi bi-check-circle-fill"></i>
                            <div class="set-status-copy"><strong>Akun login dihapus</strong></div>
                        </div>
                    @endif

                    <div class="cst-table-scroll">
                        <form method="POST" action="{{ route('profile.mitra-accounts.bulk-destroy') }}" id="bulkDeleteMitraForm">
                            @csrf
                            @method('DELETE')
                            <table class="cst-table">
                                <thead>
                                    <tr>
                                        <th style="width:34px">
                                            @if ($mitraAccounts->where('can_delete', true)->isNotEmpty())
                                            <input type="checkbox" id="bulkDeleteAll" aria-label="Pilih semua yang boleh dihapus">
                                            @endif
                                        </th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        @if ($canManageMitraAccounts)<th>Mitra</th>@endif
                                        <th>Status</th>
                                        @if ($canManageMitraAccounts)<th class="text-end">Aksi</th>@endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($mitraAccounts as $acct)
                                        <tr>
                                            <td>
                                                @if ($acct->can_delete)
                                                    <input type="checkbox" name="ids[]" value="{{ $acct->id }}" class="bulk-delete-row" aria-label="Hapus {{ $acct->name }}">
                                                @endif
                                            </td>
                                            <td>{{ $acct->name }}@if($acct->id === auth()->id()) <span class="set-badge set-badge--neutral">Anda</span>@endif</td>
                                            <td>{{ $acct->email }}</td>
                                            @if ($canManageMitraAccounts)<td>{{ $acct->mitra?->nama_mitra ?? '—' }}</td>@endif
                                            <td>
                                                <span class="set-badge {{ $acct->is_active ? 'set-badge--ok' : 'set-badge--neutral' }}">
                                                    {{ $acct->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            @if ($canManageMitraAccounts)
                                            <td class="text-end">
                                                <form method="POST" action="{{ route('profile.mitra-accounts.toggle', $acct) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm {{ $acct->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" type="submit">
                                                        {{ $acct->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            </td>
                                            @endif
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada Admin Mitra yang ditambahkan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                            <div class="set-panel-foot" id="bulkDeleteBar" hidden style="padding:12px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:space-between;gap:10px">
                                <span class="hint" id="bulkDeleteCount">0 dipilih</span>
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus akun login terpilih? Tindakan ini tidak dapat dibatalkan.')">
                                    <i class="bi bi-trash"></i> Hapus Akun
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
                @endif

                <section class="cst-card profile-session-card mt-3" aria-label="Sesi login aktif">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3><i class="bi bi-broadcast"></i> Sesi login aktif akun ini</h3>
                            <p>Perangkat yang masih mengingat sesi akun ini, diurutkan dari yang terakhir aktif.</p>
                        </div>
                        <span class="set-badge set-badge--neutral">{{ $logins->count() }} sesi</span>
                    </header>
                    <div class="set-panel-body">
                        <div class="cst-card">
                            <div class="cst-table-scroll">
                        <table class="cst-table">
                            <thead>
                                <tr>
                                    <th>Perangkat / Browser</th>
                                    <th>Alamat IP</th>
                                    <th>Terakhir aktif</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($logins as $login)
                                    @php
                                        $agent = (string) $login->user_agent;
                                        $browser = match (true) {
                                            str_contains($agent, 'Edg/') => 'Microsoft Edge',
                                            str_contains($agent, 'Chrome') && ! str_contains($agent, 'Chromium') => 'Google Chrome',
                                            str_contains($agent, 'Firefox') => 'Mozilla Firefox',
                                            str_contains($agent, 'Safari') => 'Safari',
                                            $agent !== '' => 'Perangkat tidak dikenal',
                                            default => '—',
                                        };
                                    @endphp
                                    <tr>
                                        <td>{{ $browser }}<div class="cst-table-sub">{{ Str::limit($agent ?: '—', 90) }}</div></td>
                                        <td><code>{{ $login->ip_address ?: '—' }}</code></td>
                                        <td>{{ $login->last_activity->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                        <td>
                                            @if ($login->is_current)
                                                <span class="set-badge set-badge--ok">Sesi ini</span>
                                            @else
                                                <span class="set-badge set-badge--neutral">Aktif</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat sesi login.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            @if ($canAddAdminMitra)
            <div class="modal fade cst-modal" id="addMitraAccountModal" tabindex="-1" aria-labelledby="addMitraAccountModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                    <form class="modal-content" method="POST" action="{{ route('profile.mitra-accounts.store') }}">
                        @csrf
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="addMitraAccountModalLabel">Tambah Admin Mitra</h5>
                                <p class="cst-modal-sub">{{ $canManageMitraAccounts ? 'Buat akun login baru untuk mitra &amp; admin mitra.' : 'Buat akun login Admin Mitra untuk mitra Anda.' }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            @if ($errors->any())
                                <div class="cst-form-error" role="alert">
                                    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                    <span>Periksa kembali isian berikut: {{ $errors->first() }}</span>
                                </div>
                            @endif

                            <div class="cst-form-grid">
                                <div class="cst-field cst-field--full">
                                    <label for="mitra_id">Mitra <em>*</em></label>
                                    @if ($canManageMitraAccounts)
                                        <select class="form-select" id="mitra_id" name="mitra_id" required autocomplete="off">
                                            <option value="">Pilih mitra</option>
                                            @foreach ($mitras as $m)
                                                <option value="{{ $m->id }}" @selected(old('mitra_id') == $m->id)>{{ $m->nama_mitra }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        {{-- Mitra: mitra_id terkunci ke mitranya sendiri. --}}
                                        <input type="hidden" id="mitra_id" name="mitra_id" value="{{ auth()->user()->mitra_id }}">
                                        <input type="text" class="form-control" value="{{ auth()->user()->mitra?->nama_mitra }}" readonly>
                                    @endif
                                </div>
                                <div class="cst-field">
                                    <label for="mu_name">Nama <em>*</em></label>
                                    <input type="text" class="form-control" id="mu_name" name="name" value="{{ old('name') }}" placeholder="Nama admin mitra" required maxlength="150" autocomplete="off">
                                </div>
                                <div class="cst-field">
                                    <label for="mu_email">Email <em>*</em></label>
                                    <input type="email" class="form-control" id="mu_email" name="email" value="{{ old('email') }}" placeholder="nama@mitra.id" required maxlength="255" autocomplete="off">
                                </div>
                                <div class="cst-field">
                                    <label for="mu_password">Kata Sandi <em>*</em></label>
                                    <input type="password" class="form-control" id="mu_password" name="password" autocomplete="new-password" minlength="8" required maxlength="64">
                                    <span class="cst-field-hint">Minimal 8 karakter.</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="cst-btn cst-btn--ghost" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="cst-btn cst-btn--primary">
                                <i class="bi bi-check-lg" aria-hidden="true"></i> Tambah Admin Mitra
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('bulkDeleteMitraForm');
        if (!form) return;
        const rows = Array.from(form.querySelectorAll('.bulk-delete-row'));
        const selectAll = document.getElementById('bulkDeleteAll');
        const bar = document.getElementById('bulkDeleteBar');
        const count = document.getElementById('bulkDeleteCount');

        const sync = () => {
            const checked = rows.filter(r => r.checked);
            count.textContent = checked.length + ' dipilih';
            bar.hidden = checked.length === 0;
            if (selectAll) selectAll.checked = checked.length > 0 && checked.length === rows.length;
        };

        rows.forEach(r => r.addEventListener('change', sync));
        if (selectAll) {
            selectAll.addEventListener('change', () => {
                rows.forEach(r => { r.checked = selectAll.checked; });
                sync();
            });
        }
        sync();
    })();
</script>
@endpush
