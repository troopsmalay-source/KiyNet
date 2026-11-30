<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Katalog "Paket & Layanan" (halaman admin/packages). Berbeda dari
 * PaketInternet yang dipakai langganan/tagihan.
 */
class Package extends Model
{
    protected $table = 'packages';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id', 'nama', 'kategori', 'siklus_tagihan', 'is_active', 'is_custom', 'custom_pelanggan',
        'download_mbps', 'upload_mbps', 'mikrotik_profile', 'rate_limit', 'ip_pool', 'queue_priority',
        'harga', 'biaya_instalasi', 'biaya_addon', 'diskon_jenis', 'diskon_value',
        'diskon_berlaku_sampai', 'fup_enabled', 'fup_limit_gb', 'fup_throttle_rx',
        'fup_throttle_tx', 'fup_aksi',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
        'custom_pelanggan' => 'array',
        'download_mbps' => 'float',
        'upload_mbps' => 'float',
        'queue_priority' => 'integer',
        'harga' => 'float',
        'biaya_instalasi' => 'float',
        'biaya_addon' => 'float',
        'diskon_value' => 'float',
        'diskon_berlaku_sampai' => 'date',
        'fup_enabled' => 'boolean',
        'fup_limit_gb' => 'float',
        'fup_throttle_rx' => 'float',
        'fup_throttle_tx' => 'float',
    ];
}
