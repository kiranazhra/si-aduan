<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan penting: unit harus ada sebelum akun petugas unit.
        $this->call([
            UnitSeeder::class,
            PenanggungJawabDummySeeder::class,
            DataAwalSeeder::class,
        ]);

        // Akun demo hanya untuk development.
        if (app()->environment('local')) {
            $this->call(AkunDemoSeeder::class);
        }

        // Pastikan setiap unit punya akun petugas (yang sudah punya dilewati).
        \App\Support\AkunUnit::buatSemua();
    }
}
