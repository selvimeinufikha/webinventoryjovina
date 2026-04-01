<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(GudangSeeder::class);

        // seed admin (bukan users)
        DB::table('admin')->insert([
            'nama_admin' => 'Dian',
            'email' => 'dianadmin@gmail.com',
            'username' => 'admin',
            'password' => Hash::make('dianjovina58'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

