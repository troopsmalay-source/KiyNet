@extends('layouts.kinet')

@section('page-title', 'Edit Mitra')

@push('styles')
    <link href="{{ asset('assets/css/mitra-management.css') }}?v=1" rel="stylesheet">
@endpush

@section('content')
    <x-page-heading title="Edit mitra" description="Perbarui kontak, wilayah, komisi, dan status operasional mitra.">
        <a class="btn btn-outline-secondary" href="{{ route('admin.mitra.index') }}"><i class="bi bi-arrow-left"></i> Kembali ke data mitra</a>
        <a class="btn btn-primary" href="{{ route('admin.mitra.show', $mitra) }}"><i class="bi bi-eye"></i> Lihat detail</a>
    </x-page-heading>

    <form method="POST" action="{{ route('admin.mitra.update', $mitra) }}" class="page-panel mitra-form-panel">
        @csrf
        @method('PUT')
        <div class="mitra-form-intro">
            <h3>Informasi mitra</h3>
            <p>Kode mitra <strong>{{ $mitra->kode_mitra }}</strong> tidak berubah saat informasi diperbarui.</p>
        </div>
        <div class="mitra-form-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nama_mitra">Nama mitra <span class="text-danger">*</span></label>
                    <input id="nama_mitra" class="form-control" name="nama_mitra" value="{{ old('nama_mitra', $mitra->nama_mitra) }}" maxlength="150" autocomplete="organization" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nama_pic">Nama penanggung jawab</label>
                    <input id="nama_pic" class="form-control" name="nama_pic" value="{{ old('nama_pic', $mitra->nama_pic) }}" maxlength="150" autocomplete="name">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="no_hp">Nomor HP</label>
                    <input id="no_hp" class="form-control" name="no_hp" value="{{ old('no_hp', $mitra->no_hp) }}" maxlength="25" inputmode="tel" autocomplete="tel">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input id="email" class="form-control" name="email" type="email" value="{{ old('email', $mitra->email) }}" maxlength="255" autocomplete="email">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status mitra</label>
                    <select id="status" class="form-select" name="status" required>
                        @foreach (['pending', 'aktif', 'suspended', 'nonaktif'] as $statusOption)
                            <option value="{{ $statusOption }}" @selected(old('status', $mitra->status) === $statusOption)>{{ ucfirst($statusOption) }}</option>
                        @endforeach
                    </select>
                    <p class="mitra-field-note">Pelanggan dan riwayat mitra tetap tersimpan saat status diubah menjadi nonaktif.</p>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cabang_id">Cabang induk</label>
                    <select id="cabang_id" class="form-select" name="cabang_id">
                        <option value="">— Tanpa cabang —</option>
                        @foreach ($cabang as $item)
                            <option value="{{ $item->id }}" @selected(old('cabang_id', $mitra->cabang_id) == $item->id)>{{ $item->kode_cabang }} — {{ $item->nama_cabang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="alamat">Alamat</label>
                    <textarea id="alamat" class="form-control" name="alamat" rows="3" autocomplete="street-address">{{ old('alamat', $mitra->alamat) }}</textarea>
                </div>
            </div>

            <div class="mitra-form-intro mt-4">
                <h3>Wilayah &amp; komisi</h3>
                <p>Area kerja dan skema komisi yang dipakai saat menghitung hak mitra.</p>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="area">Area mitra</label>
                    <input id="area" class="form-control" name="area" value="{{ old('area', $mitra->area) }}" maxlength="150" placeholder="Contoh: Medan Kota">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="komisi_persen">Komisi (%)</label>
                    <input id="komisi_persen" class="form-control" name="komisi_persen" type="number" step="0.01" min="0" max="100" value="{{ old('komisi_persen', $mitra->komisi_persen ?? 0) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="sistem_komisi">Sistem komisi</label>
                    <select id="sistem_komisi" class="form-select" name="sistem_komisi" required>
                        @foreach (['persen' => 'Persentase', 'flat' => 'Nominal tetap'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('sistem_komisi', $mitra->sistem_komisi ?? 'persen') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="saldo_komisi">Saldo komisi (Rp)</label>
                    <input id="saldo_komisi" class="form-control" name="saldo_komisi" type="number" step="0.01" min="0" value="{{ old('saldo_komisi', $mitra->saldo_komisi ?? 0) }}">
                </div>
            </div>

            <div class="mitra-form-intro mt-4">
                <h3>Rekening mitra</h3>
                <p>Digunakan sebagai tujuan pencairan komisi.</p>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="rekening_bank">Bank</label>
                    <input id="rekening_bank" class="form-control" name="rekening_bank" value="{{ old('rekening_bank', $mitra->rekening_bank) }}" maxlength="60" placeholder="Contoh: BCA">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rekening_nomor">Nomor rekening</label>
                    <input id="rekening_nomor" class="form-control" name="rekening_nomor" value="{{ old('rekening_nomor', $mitra->rekening_nomor) }}" maxlength="60" inputmode="numeric">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="rekening_nama">Nama pemilik rekening</label>
                    <input id="rekening_nama" class="form-control" name="rekening_nama" value="{{ old('rekening_nama', $mitra->rekening_nama) }}" maxlength="120">
                </div>
            </div>

            <div class="mitra-form-footer">
                <a class="btn btn-outline-secondary" href="{{ route('admin.mitra.index') }}">Batal</a>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Simpan perubahan</button>
            </div>
        </div>
    </form>
@endsection
