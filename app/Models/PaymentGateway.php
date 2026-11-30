<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kanal pembayaran yang aktif (QRIS, virtual account, transfer manual).
 *
 * Tabel `payment_gateway` sudah ada sejak skema awal tetapi belum punya model;
 * sekarang menjadi registry kanal yang dipakai saat membuat payment intent dan
 * saat admin mencatat pelunasan dari halaman Billing.
 */
class PaymentGateway extends Model
{
    protected $table = 'payment_gateway';

    protected $fillable = ['provider', 'nama_kanal', 'credential_encrypted', 'is_active', 'konfigurasi'];

    protected $hidden = ['credential_encrypted'];

    protected $casts = [
        'is_active' => 'boolean',
        'konfigurasi' => 'array',
    ];

    /**
     * Nama metode pembayaran yang dilayani kanal ini (`qris`,
     * `virtual_account`, `transfer_manual`).
     *
     * @return list<string>
     */
    public function methods(): array
    {
        $methods = $this->konfigurasi['methods'] ?? [];

        return is_array($methods) ? array_values(array_filter($methods, 'is_string')) : [];
    }
}
