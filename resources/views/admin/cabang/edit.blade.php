@extends('layouts.kinet')

@section('page-title', 'Edit Cabang')

@section('content')
    <x-page-heading title="Edit cabang" description="Perbarui identitas, admin, dan cakupan wilayah cabang.">
        <a class="btn btn-outline-secondary" href="{{ route('admin.cabang-area.index') }}"><i class="bi bi-arrow-left"></i> Kembali</a>
        <a class="btn btn-primary" href="{{ route('admin.cabang-area.show', $cabang) }}"><i class="bi bi-eye"></i> Lihat detail</a>
    </x-page-heading>

    <form method="POST" action="{{ route('admin.cabang-area.update', $cabang) }}" class="page-panel">
        @csrf
        @method('PUT')
        <div class="page-panel-header">
            <h3 class="h6 mb-1">Identitas cabang</h3>
            <p class="text-muted small mb-0">Kode cabang <strong>{{ $cabang->kode_cabang }}</strong> dapat diubah selama belum dipakai laporan lain.</p>
        </div>
        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="kode_cabang">Kode cabang <span class="text-danger">*</span></label>
                    <input id="kode_cabang" class="form-control" name="kode_cabang" value="{{ old('kode_cabang', $cabang->kode_cabang) }}" maxlength="30" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="nama_cabang">Nama cabang <span class="text-danger">*</span></label>
                    <input id="nama_cabang" class="form-control" name="nama_cabang" value="{{ old('nama_cabang', $cabang->nama_cabang) }}" maxlength="150" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="admin_user_id">Admin cabang</label>
                    <select id="admin_user_id" class="form-select" name="admin_user_id">
                        <option value="">— Belum ditentukan —</option>
                        @foreach ($admins as $admin)
                            <option value="{{ $admin->id }}" @selected(old('admin_user_id', $cabang->admin_user_id) == $admin->id)>{{ $admin->name }} ({{ $admin->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="status">Status</label>
                    <select id="status" class="form-select" name="status" required>
                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $cabang->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="alamat">Alamat</label>
                    <textarea id="alamat" class="form-control" name="alamat" rows="2">{{ old('alamat', $cabang->alamat) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="area_coverage">Area coverage</label>
                    <textarea id="area_coverage" class="form-control" name="area_coverage" rows="3" placeholder="Satu wilayah per baris">{{ old('area_coverage', $cabang->area_coverage) }}</textarea>
                </div>
            </div>

            <div class="d-flex justify-content-between gap-2 pt-3 mt-4 border-top">
                <a class="btn btn-outline-secondary" href="{{ route('admin.cabang-area.index') }}">Batal</a>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Simpan perubahan</button>
            </div>
        </div>
    </form>
@endsection
