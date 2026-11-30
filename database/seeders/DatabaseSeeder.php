<?php

namespace Database\Seeders;

use App\Models\PaymentGateway;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(KiNetSeeder::class);
        $this->call(CabangSeeder::class);
        $this->call(DemoAccountsSeeder::class);

        // Kanal bawaan hanya diisi untuk instalasi baru. Seeding ulang tidak
        // boleh menimpa atau melengkapi konfigurasi yang sudah diatur operator.
        if (PaymentGateway::query()->doesntExist()) {
            $this->call(PaymentGatewaySeeder::class);
        }
    }
}
