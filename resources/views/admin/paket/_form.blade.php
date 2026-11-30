@php
    $isEdit = isset($paket);
    $val = fn (string $field, $default = null) => old($field, $isEdit ? $paket->{$field} : $default);
    // Input date butuh format Y-m-d; cast 'date' menghasilkan Carbon dengan jam.
    $dateVal = fn (string $field) => old($field, $isEdit && $paket->{$field} ? $paket->{$field}->format('Y-m-d') : null);
@endphp
<div class="paket-form-intro">
    <h3>Informasi paket</h3>
    @if ($isEdit)
        <p>Kode paket <strong>{{ $paket->kode_paket }}</strong> tidak berubah. Perubahan harga tidak mengubah tagihan historis yang sudah terbit; langganan tetap memakai harga snapshot-nya.</p>
    @else
        <p>Kode paket akan dibuat otomatis setelah data disimpan.</p>
    @endif
</div>
<div class="paket-form-body">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="nama_paket">Nama paket <span class="text-danger">*</span></label>
            <input id="nama_paket" class="form-control" name="nama_paket" value="{{ $val('nama_paket') }}" maxlength="100" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="harga">Harga per bulan (Rp) <span class="text-danger">*</span></label>
            <input id="harga" class="form-control" type="number" min="0" step="0.01" name="harga" value="{{ $val('harga') }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="download_mbps">Download (Mbps)</label>
            <input id="download_mbps" class="form-control" type="number" min="1" name="download_mbps" value="{{ $val('download_mbps') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="upload_mbps">Upload (Mbps)</label>
            <input id="upload_mbps" class="form-control" type="number" min="1" name="upload_mbps" value="{{ $val('upload_mbps') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="profile_jaringan">Profile jaringan</label>
            <input id="profile_jaringan" class="form-control" name="profile_jaringan" value="{{ $val('profile_jaringan') }}" maxlength="100" placeholder="mis. pppoe-home-10m">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="vlan_id">VLAN</label>
            <input id="vlan_id" class="form-control" type="number" min="1" max="4094" name="vlan_id" value="{{ $val('vlan_id') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="harga_instalasi">Harga instalasi (Rp)</label>
            <input id="harga_instalasi" class="form-control" type="number" min="0" step="0.01" name="harga_instalasi" value="{{ $val('harga_instalasi', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="biaya_perangkat">Biaya perangkat (Rp)</label>
            <input id="biaya_perangkat" class="form-control" type="number" min="0" step="0.01" name="biaya_perangkat" value="{{ $val('biaya_perangkat', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="biaya_tambahan">Biaya tambahan (Rp)</label>
            <input id="biaya_tambahan" class="form-control" type="number" min="0" step="0.01" name="biaya_tambahan" value="{{ $val('biaya_tambahan', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="denda_keterlambatan">Denda keterlambatan (Rp)</label>
            <input id="denda_keterlambatan" class="form-control" type="number" min="0" step="0.01" name="denda_keterlambatan" value="{{ $val('denda_keterlambatan', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="biaya_relokasi">Biaya relokasi (Rp)</label>
            <input id="biaya_relokasi" class="form-control" type="number" min="0" step="0.01" name="biaya_relokasi" value="{{ $val('biaya_relokasi', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="komisi_mitra">Komisi mitra (Rp)</label>
            <input id="komisi_mitra" class="form-control" type="number" min="0" step="0.01" name="komisi_mitra" value="{{ $val('komisi_mitra', 0) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="pajak_persen">Pajak (%)</label>
            <input id="pajak_persen" class="form-control" type="number" min="0" max="100" step="0.01" name="pajak_persen" value="{{ $val('pajak_persen', 0) }}">
            <p class="mitra-field-note">Dihitung saat invoice diterbitkan; invoice tersimpan sebagai snapshot.</p>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="masa_aktif_hari">Masa aktif (hari)</label>
            <input id="masa_aktif_hari" class="form-control" type="number" min="1" name="masa_aktif_hari" value="{{ $val('masa_aktif_hari', 30) }}" required>
        </div>
        <div class="col-md-3">
            <input type="hidden" name="prorata" value="0">
            <div class="form-check mt-4">
                <input class="form-check-input" id="prorata" type="checkbox" name="prorata" value="1" @checked($val('prorata'))>
                <label class="form-check-label" for="prorata">Prorata harian</label>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="promo_mulai">Promo mulai</label>
            <input id="promo_mulai" class="form-control" type="date" name="promo_mulai" value="{{ $dateVal('promo_mulai') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="promo_selesai">Promo selesai</label>
            <input id="promo_selesai" class="form-control" type="date" name="promo_selesai" value="{{ $dateVal('promo_selesai') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="harga_promo">Harga promo (Rp)</label>
            <input id="harga_promo" class="form-control" type="number" min="0" step="0.01" name="harga_promo" value="{{ $val('harga_promo') }}">
        </div>
        <div class="col-md-3">
            <input type="hidden" name="is_promo" value="0">
            <div class="form-check mt-4">
                <input class="form-check-input" id="is_promo" type="checkbox" name="is_promo" value="1" @checked($val('is_promo'))>
                <label class="form-check-label" for="is_promo">Paket promo</label>
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" class="form-control" name="deskripsi" rows="3">{{ $val('deskripsi') }}</textarea>
        </div>
        <div class="col-md-6">
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" id="is_active" type="checkbox" name="is_active" value="1" @checked($val('is_active', '1') === '1' || $val('is_active') === true)>
                <label class="form-check-label" for="is_active">Paket aktif dan tersedia untuk pelanggan baru</label>
            </div>
        </div>
    </div>
    <div class="paket-form-footer">
        <a class="btn btn-outline-secondary" href="{{ route('admin.paket.index') }}">Batal</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> {{ $isEdit ? 'Simpan perubahan' : 'Simpan paket' }}</button>
    </div>
</div>
