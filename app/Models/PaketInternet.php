<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaketInternet extends Model {
    protected $table = 'paket_internet';

    protected $fillable = [
        'kode_paket', 'nama_paket', 'download_mbps', 'upload_mbps', 'harga', 'deskripsi', 'is_active',
        'harga_instalasi', 'biaya_perangkat', 'profile_jaringan', 'vlan_id', 'prorata',
        'pajak_persen', 'masa_aktif_hari', 'komisi_mitra', 'is_promo', 'promo_mulai',
        'promo_selesai', 'harga_promo', 'biaya_tambahan', 'denda_keterlambatan', 'biaya_relokasi',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'harga_instalasi' => 'decimal:2',
        'biaya_perangkat' => 'decimal:2',
        'harga_promo' => 'decimal:2',
        'pajak_persen' => 'decimal:2',
        'komisi_mitra' => 'decimal:2',
        'biaya_tambahan' => 'decimal:2',
        'denda_keterlambatan' => 'decimal:2',
        'biaya_relokasi' => 'decimal:2',
        'prorata' => 'boolean',
        'is_active' => 'boolean',
        'is_promo' => 'boolean',
        'promo_mulai' => 'date',
        'promo_selesai' => 'date',
        'vlan_id' => 'integer',
        'masa_aktif_hari' => 'integer',
    ];

    /**
     * Harga bulanan efektif: promo bila masih dalam periode promo.
     * Tax belum termasuk; invoice menambah pajak saat terbit.
     */
    public function hargaEfektif(?string $today = null): float {
        $today ??= now()->toDateString();
        if ($this->is_promo && $this->harga_promo !== null
            && ($this->promo_mulai === null || $this->promo_mulai->toDateString() <= $today)
            && ($this->promo_selesai === null || $this->promo_selesai->toDateString() >= $today)) {
            return (float) $this->harga_promo;
        }

        return (float) $this->harga;
    }
}
