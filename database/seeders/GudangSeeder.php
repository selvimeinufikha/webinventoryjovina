<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GudangSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Gudang Masuk',
            'Gudang Penjualan',
            'Gudang Rusak',
            'Gudang Retur',
        ];

        foreach ($names as $name) {
            DB::table('gudang')->updateOrInsert(
                ['nama' => $name],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
