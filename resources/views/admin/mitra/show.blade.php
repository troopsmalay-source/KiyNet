@extends('layouts.kinet')

@section('page-title', 'Detail Mitra')

@push('styles')
    <link href="{{ asset('assets/css/cst-internal.css') }}?v=10" rel="stylesheet">
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=13" rel="stylesheet">
@endpush

@section('content')
    @php $canManageUsers = auth()->user()?->hasRole(['super_admin', 'admin']) || auth()->user()?->can('partner.users.manage'); @endphp
    <div class="mitra-module">
        <nav class="dashboard-breadcrumb mitra-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}">Beranda</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <a href="{{ route('admin.mitra.index') }}">Data Mitra</a>
            <i class="bi bi-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">{{ $mitra->nama_mitra }}</span>
        </nav>

        <section class="mitra-page-card">
            <x-page-heading :title="$mitra->nama_mitra" description="Detail identitas, wilayah, komisi, dan pelanggan mitra.">
                <a class="btn btn-outline-secondary" href="{{ route('admin.mitra.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
                <a class="btn btn-primary" href="{{ route('admin.mitra.edit', $mitra) }}"><i class="bi bi-pencil"></i> Edit mitra</a>
            </x-page-heading>

            <section class="mitra-summary-grid" aria-label="Ringkasan mitra">
                <div class="mitra-summary-card">
                    <span class="mitra-summary-icon is-blue"><i class="bi bi-people"></i></span>
                    <span class="mitra-summary-copy"><span>Total pelanggan</span><strong>{{ number_format($stats['pelanggan_total'], 0, ',', '.') }}</strong><small>Seluruh pelanggan mitra</small></span>
                </div>
                <div class="mitra-summary-card">
                    <span class="mitra-summary-icon is-green"><i class="bi bi-person-check"></i></span>
                    <span class="mitra-summary-copy"><span>Pelanggan aktif</span><strong>{{ number_format($stats['pelanggan_active'], 0, ',', '.') }}</strong><small>Layanan berjalan</small></span>
                </div>
                <div class="mitra-summary-card">
                    <span class="mitra-summary-icon is-gray"><i class="bi bi-slash-circle"></i></span>
                    <span class="mitra-summary-copy"><span>Terisolir</span><strong>{{ number_format($stats['pelanggan_isolated'], 0, ',', '.') }}</strong><small>Menunggu pembayaran</small></span>
                </div>
                <div class="mitra-summary-card">
                    <span class="mitra-summary-icon is-purple"><i class="bi bi-cash-coin"></i></span>
                    <span class="mitra-summary-copy"><span>Saldo komisi</span><strong>Rp {{ number_format((float) $mitra->saldo_komisi, 0, ',', '.') }}</strong><small>{{ $mitra->komisi_persen }}% · {{ $mitra->sistem_komisi === 'flat' ? 'nominal tetap' : 'persentase' }}</small></span>
                </div>
            </section>

            <div class="cst-module">
                <section class="cst-card cst-table-card mitra-table-panel mitra-info-card mb-3" aria-label="Informasi mitra">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Informasi mitra</h3>
                            <p>Identitas, wilayah, dan skema komisi mitra.</p>
                        </div>
                    </header>
                    <div class="row g-0">
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Kode mitra</span>
                            <strong class="table-primary-text">{{ $mitra->kode_mitra }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Status mitra</span>
                            @php
                                $statusTone = match ($mitra->status) {
                                    'aktif' => 'is-active',
                                    'pending' => 'is-warning',
                                    'suspended' => 'is-danger',
                                    default => 'is-inactive',
                                };
                            @endphp
                            <span class="status-badge {{ $statusTone }}">{{ ucfirst($mitra->status) }}</span>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Penanggung jawab</span>
                            <strong>{{ $mitra->nama_pic ?: '—' }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Nomor HP</span>
                            <strong>{{ $mitra->no_hp ?: '—' }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Email</span>
                            <strong>{{ $mitra->email ?: '—' }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Cabang induk</span>
                            <strong>{{ $mitra->cabang?->nama_cabang ?? '—' }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Area mitra</span>
                            <strong>{{ $mitra->area ?: '—' }}</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Skema komisi</span>
                            <strong>{{ $mitra->komisi_persen }}% ({{ $mitra->sistem_komisi === 'flat' ? 'nominal tetap' : 'persentase' }})</strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Rekening</span>
                            <strong>
                                @if ($mitra->rekening_bank || $mitra->rekening_nomor)
                                    {{ $mitra->rekening_bank ?: '—' }} · {{ $mitra->rekening_nomor ?: '—' }} · {{ $mitra->rekening_nama ?: '—' }}
                                @else
                                    —
                                @endif
                            </strong>
                        </div>
                        <div class="col-md-6 p-4 border-bottom">
                            <span class="d-block mb-1 text-secondary small">Kontrak bandwidth</span>
                            <strong>{{ $stats['committed_mbps'] }} Mbps · Rp {{ number_format($stats['contract_monthly'], 0, ',', '.') }}/bulan</strong>
                        </div>
                        <div class="col-12 p-4">
                            <span class="d-block mb-1 text-secondary small">Alamat</span>
                            <strong>{{ $mitra->alamat ?: '—' }}</strong>
                        </div>
                    </div>
                </section>

                <section class="cst-card cst-table-card mitra-table-panel mb-3" aria-label="Pelanggan mitra">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Pelanggan mitra</h3>
                            <p>{{ number_format($stats['pelanggan_total'], 0, ',', '.') }} pelanggan terhubung ke mitra ini.</p>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr><th>Kode</th><th>Nama pelanggan</th><th>Nomor HP</th><th>Paket</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($pelanggan as $row)
                                <tr>
                                    <td><a href="{{ route('admin.pelanggan.show', $row) }}">{{ $row->kode_pelanggan }}</a></td>
                                    <td>{{ $row->nama_pelanggan }}</td>
                                    <td>{{ $row->no_hp ?: '—' }}</td>
                                    <td>{{ $row->langganan->first()?->paketInternet?->nama_paket ?? '—' }}</td>
                                    <td><span class="status-badge {{ in_array($row->status, ['active', 'aktif'], true) ? 'is-active' : ($row->status === 'isolated' ? 'is-danger' : 'is-inactive') }}">{{ $row->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada pelanggan terhubung.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="cst-card cst-table-card mitra-table-panel mb-3" aria-label="Login admin mitra">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Login admin mitra</h3>
                            <p>Akun login yang terhubung ke mitra ini.</p>
                        </div>
                        @if ($canManageUsers)
                            <div class="mitra-table-tools">
                                <button type="button" class="btn btn-primary" data-login-user-add><i class="bi bi-person-plus"></i> Tambah login</button>
                            </div>
                        @endif
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr><th>Nama</th><th>Email</th><th>Status</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($mitra->users as $user)
                                <tr data-login-row="{{ $user->id }}">
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td><span class="status-badge {{ $user->is_active ? 'is-active' : 'is-inactive' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="text-end">
                                        @if ($canManageUsers)
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-login-edit="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" data-active="{{ $user->is_active ? '1' : '0' }}"><i class="bi bi-pencil"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-login-delete="{{ $user->id }}"><i class="bi bi-trash"></i></button>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada akun login mitra.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="cst-card cst-table-card mitra-table-panel" aria-label="Kontrak mitra">
                    <header class="cst-table-head mitra-table-heading">
                        <div>
                            <h3>Kontrak bandwidth</h3>
                            <p>Riwayat kontrak komitmen bandwidth mitra.</p>
                        </div>
                    </header>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle cst-table mitra-table">
                            <thead>
                                <tr><th>Committed</th><th>Harga / Mbps</th><th>Nilai bulanan</th><th>Mulai</th><th>Berakhir</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($contracts as $contract)
                                <tr>
                                    <td>{{ number_format((int) $contract->committed_mbps, 0, ',', '.') }} Mbps</td>
                                    <td>Rp {{ number_format((int) $contract->price_idr_per_mbps, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((int) $contract->committed_mbps * (int) $contract->price_idr_per_mbps, 0, ',', '.') }}</td>
                                    <td>{{ $contract->starts_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ $contract->ends_at?->format('d/m/Y') ?? '—' }}</td>
                                    <td>{{ $contract->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada kontrak tercatat.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </section>
    </div>

    @if ($canManageUsers)
        <div class="modal fade" id="loginUserModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="loginUserForm" method="post">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="loginUserTitle">Tambah login admin mitra</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-secondary small" id="loginUserIntro">Buat akun login untuk admin mitra ini.</p>
                        <div class="mb-3">
                            <label class="form-label" for="loginUserName">Nama</label>
                            <input class="form-control" id="loginUserName" name="name" required maxlength="150">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="loginUserEmail">Email</label>
                            <input class="form-control" id="loginUserEmail" name="email" type="email" required maxlength="255">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="loginUserPassword">Kata sandi</label>
                            <input class="form-control" id="loginUserPassword" name="password" type="password" minlength="8">
                            <div class="form-text" id="loginUserPasswordHint">Minimal 8 karakter.</div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" id="loginUserActive" name="is_active" type="checkbox" value="1" checked>
                            <label class="form-check-label" for="loginUserActive">Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="loginUserSubmit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                (() => {
                    const partnerId = {{ $mitra->id }};
                    const base = '{{ url("mitra/{$mitra->id}/users") }}';
                    const csrf = document.querySelector('meta[name="csrf-token"]').content;
                    const modal = new bootstrap.Modal(document.getElementById('loginUserModal'));
                    const form = document.getElementById('loginUserForm');
                    const title = document.getElementById('loginUserTitle');
                    const intro = document.getElementById('loginUserIntro');
                    const submitBtn = document.getElementById('loginUserSubmit');
                    const nameInput = document.getElementById('loginUserName');
                    const emailInput = document.getElementById('loginUserEmail');
                    const passInput = document.getElementById('loginUserPassword');
                    const passHint = document.getElementById('loginUserPasswordHint');
                    const activeInput = document.getElementById('loginUserActive');
                    let editingId = null;

                    const request = (url, method, body) => {
                        const payload = body ? new URLSearchParams({ ...body, _token: csrf }) : new URLSearchParams({ _token: csrf });
                        return fetch(url, {
                            method,
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                            body: payload,
                        }).then(async (res) => {
                            if (!res.ok) {
                                const json = await res.json().catch(() => ({}));
                                throw new Error(json?.message || `Permintaan gagal (${res.status}).`);
                            }
                            return res.json();
                        });
                    };

                    const openCreate = () => {
                        editingId = null;
                        form.dataset.mode = 'create';
                        title.textContent = 'Tambah login admin mitra';
                        intro.textContent = 'Buat akun login untuk admin mitra ini.';
                        submitBtn.textContent = 'Simpan';
                        passInput.required = true;
                        passInput.placeholder = '';
                        passHint.textContent = 'Minimal 8 karakter.';
                        form.reset();
                        activeInput.checked = true;
                        modal.show();
                    };

                    const openEdit = (btn) => {
                        editingId = btn.dataset.loginEdit;
                        form.dataset.mode = 'edit';
                        title.textContent = 'Edit login admin mitra';
                        intro.textContent = 'Perbarui akun login mitra ini.';
                        submitBtn.textContent = 'Simpan perubahan';
                        nameInput.value = btn.dataset.name ?? '';
                        emailInput.value = btn.dataset.email ?? '';
                        passInput.value = '';
                        passInput.required = false;
                        passInput.placeholder = 'Biarkan kosong bila tidak diubah';
                        passHint.textContent = 'Kosongkan bila tidak ingin mengubah kata sandi.';
                        activeInput.checked = btn.dataset.active === '1';
                        modal.show();
                    };

                    const rowFor = (id) => document.querySelector(`[data-login-row="${id}"]`);

                    const renderRow = (user) => {
                        const active = user.is_active;
                        let row = rowFor(user.id);
                        if (!row) {
                            row = document.createElement('tr');
                            row.dataset.loginRow = user.id;
                            row.innerHTML = `
                                <td></td><td></td>
                                <td><span class="status-badge"></span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-login-edit><i class="bi bi-pencil"></i></button>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-login-delete><i class="bi bi-trash"></i></button>
                                </td>`;
                            row.querySelector('[data-login-edit]').addEventListener('click', (e) => openEdit(e.currentTarget));
                            row.querySelector('[data-login-delete]').addEventListener('click', (e) => removeRow(e.currentTarget));
                        }
                        const cells = row.querySelectorAll('td');
                        cells[0].textContent = user.name;
                        cells[1].textContent = user.email;
                        const badge = row.querySelector('.status-badge');
                        badge.textContent = active ? 'Aktif' : 'Nonaktif';
                        badge.className = 'status-badge ' + (active ? 'is-active' : 'is-inactive');
                        const editBtn = row.querySelector('[data-login-edit]');
                        editBtn.dataset.loginEdit = user.id;
                        editBtn.dataset.name = user.name;
                        editBtn.dataset.email = user.email;
                        editBtn.dataset.active = active ? '1' : '0';
                    };

                    const removeRow = async (btn) => {
                        const id = btn.dataset.loginDelete;
                        if (!confirm('Hapus akun login mitra ini?')) return;
                        try {
                            await request(`${base}/${id}`, 'DELETE');
                            rowFor(id)?.remove();
                        } catch (err) {
                            alert(err.message);
                        }
                    };

                    document.querySelector('[data-login-user-add]')?.addEventListener('click', openCreate);
                    document.querySelectorAll('[data-login-edit]').forEach((b) => b.addEventListener('click', (e) => openEdit(e.currentTarget)));
                    document.querySelectorAll('[data-login-delete]').forEach((b) => b.addEventListener('click', (e) => removeRow(e.currentTarget)));

                    form.addEventListener('submit', async (event) => {
                        event.preventDefault();
                        const body = { name: nameInput.value, email: emailInput.value, is_active: activeInput.checked };
                        if (passInput.value || form.dataset.mode === 'create') body.password = passInput.value;
                        try {
                            const json = form.dataset.mode === 'edit'
                                ? await request(`${base}/${editingId}`, 'PUT', body)
                                : await request(base, 'POST', body);
                            renderRow(json.data);
                            modal.hide();
                        } catch (err) {
                            alert(err.message);
                        }
                    });
                })();
            </script>
        @endpush
    @endif
@endsection
