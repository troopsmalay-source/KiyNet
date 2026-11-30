<?php

namespace Database\Seeders;

use App\Domain\Billing\Services\PaymentGatewayRegistry;
use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

/**
 * Kanal pembayaran awal. Idempotent: dijalankan ulang tidak menggandakan baris
 * dan tidak menimpa konfigurasi yang sudah diubah operator.
 */
class PaymentGatewaySeeder extends Seeder
{
    public function run(): void
    {
        foreach (PaymentGatewayRegistry::defaults() as $gateway) {
            PaymentGateway::query()->firstOrCreate(
                ['provider' => $gateway['provider'], 'nama_kanal' => $gateway['nama_kanal']],
                [
                    'konfigurasi' => $gateway['konfigurasi'],
                    'is_active' => true,
                ],
            );
        }
    }
}
