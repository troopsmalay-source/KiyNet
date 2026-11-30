<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pengingat tagihan yang dikirim per kanal.
 *
 * Tabel `pengingat_tagihan` sudah ada sejak skema awal; sekarang dipakai sebagai
 * log pengiriman (WhatsApp/SMS/email) supaya status kirim bisa diaudit, bukan
 * hanya tersimpan sebagai baris di `activity_logs`.
 */
class PengingatTagihan extends Model
{
    protected $table = 'pengingat_tagihan';

    protected $fillable = ['tagihan_id', 'kanal', 'tujuan', 'jenis_pengingat', 'status', 'response_provider', 'dikirim_at'];

    protected $casts = ['dikirim_at' => 'datetime'];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }
}
