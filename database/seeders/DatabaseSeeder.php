<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Buat Admin Utama
        \App\Models\User::create([
            'name' => 'Administrator',
            'email' => 'admin@pbb.com',
            'password' => \Illuminate\Support\Facades\Hash::make('admin123'),
            'role' => 'admin',
            'dusun_id' => null,
        ]);

        // 2. Buat Data Dusun Sampel
        $dusunA = \App\Models\Dusun::create(['nama_dusun' => 'Dusun Krajan']);
        $dusunB = \App\Models\Dusun::create(['nama_dusun' => 'Dusun Parangan']);

        // 3. Buat Data Kadus Sampel
        \App\Models\User::create([
            'name' => 'Budi Kadus',
            'email' => 'kadus@pbb.com',
            'password' => \Illuminate\Support\Facades\Hash::make('kadus123'),
            'role' => 'kadus',
            'dusun_id' => $dusunA->id,
        ]);

        // 4. Buat Metode Pembayaran Sampel
        \App\Models\MetodePembayaran::create([
            'nama' => 'Bank BRI',
            'jenis' => 'Transfer',
            'nomor' => '0021-01-000123-50-1',
            'pemilik' => 'Bendahara Desa',
            'is_active' => true
        ]);

        \App\Models\MetodePembayaran::create([
            'nama' => 'DANA',
            'jenis' => 'E-Wallet',
            'nomor' => '081234567890',
            'pemilik' => 'Desa Digital',
            'is_active' => true
        ]);
    }
}
