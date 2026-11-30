<?php

namespace Database\Seeders;

use App\Models\Cabang;
use Illuminate\Database\Seeder;

class CabangSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['kode_cabang' => 'BR001', 'nama_cabang' => 'Cabang Medan', 'alamat' => 'Jl. Sisingamangaraja, Medan', 'status' => 'aktif'],
            ['kode_cabang' => 'BR002', 'nama_cabang' => 'Cabang Binjai', 'alamat' => 'Jl. Jenderal Sudirman, Binjai', 'status' => 'aktif'],
            ['kode_cabang' => 'BR003', 'nama_cabang' => 'Cabang Deli Serdang', 'alamat' => 'Jl. Medan-Batang Kuis, Deli Serdang', 'status' => 'aktif'],
        ] as $sample) {
            Cabang::withTrashed()->firstOrCreate(
                ['kode_cabang' => $sample['kode_cabang']],
                $sample,
            )?->restore();
        }
    }
}
