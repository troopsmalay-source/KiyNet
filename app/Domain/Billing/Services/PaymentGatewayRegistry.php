<?php

namespace App\Domain\Billing\Services;

use App\Models\PaymentGateway;

/**
 * Registry kanal pembayaran (tabel `payment_gateway`).
 *
 * Dipakai saat membuat payment intent dan saat admin mencatat pembayaran, supaya
 * setiap baris `pembayaran` menunjuk ke kanal yang benar-benar aktif. Kalau
 * belum ada kanal aktif untuk metodenya, hasilnya null — payment tetap dicatat
 * (transfer manual tidak butuh gateway), bukan gagal.
 */
class PaymentGatewayRegistry
{
    /**
     * Kanal aktif untuk satu metode pembayaran.
     */
    public function activeFor(string $method): ?PaymentGateway
    {
        return PaymentGateway::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->first(fn (PaymentGateway $gateway) => in_array($method, $gateway->methods(), true));
    }

    /**
     * Kanal aktif berdasarkan nama provider (mis. `midtrans`, `manual`).
     */
    public function activeByProvider(string $provider): ?PaymentGateway
    {
        return PaymentGateway::query()
            ->where('is_active', true)
            ->where('provider', $provider)
            ->orderBy('id')
            ->first();
    }

    /**
     * Id kanal aktif untuk metode, atau null bila tidak ada.
     */
    public function idFor(string $method): ?int
    {
        return $this->activeFor($method)?->getKey();
    }

    /**
     * Kanal bawaan per metode. Dipakai seeder agar instalasi baru langsung punya
     * registry yang bisa dipakai tanpa konfigurasi manual.
     *
     * @return array<int, array{provider: string, nama_kanal: string, konfigurasi: array<string, mixed>}>
     */
    public static function defaults(): array
    {
        return [
            [
                'provider' => 'manual',
                'nama_kanal' => 'Transfer Manual / Cash',
                'konfigurasi' => [
                    'methods' => ['transfer_manual', 'cash'],
                    'instructions' => 'Pembayaran diverifikasi admin dari mutasi bank atau kas.',
                ],
            ],
            [
                'provider' => 'midtrans',
                'nama_kanal' => 'Midtrans QRIS',
                'konfigurasi' => [
                    'methods' => ['qris'],
                    'checkout' => 'snap',
                ],
            ],
            [
                'provider' => 'midtrans',
                'nama_kanal' => 'Midtrans Virtual Account',
                'konfigurasi' => [
                    'methods' => ['virtual_account'],
                    'checkout' => 'snap',
                ],
            ],
        ];
    }
}
