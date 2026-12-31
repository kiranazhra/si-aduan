<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur aduan anonim dan peran Operator dihapus.
 *  - Akun Operator dijadikan Viewer (hanya lihat) dan dinonaktifkan.
 *  - Aduan anonim lama diberi identitas contoh (di luar production), lalu kolom anonim dibuang.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('peran', 'operator')->update(['peran' => 'viewer', 'aktif' => false]);

        if (! Schema::hasColumn('aduan', 'anonim')) {
            return;
        }

        $nama = ['Rahmat Hidayat', 'Noor Hidayah', 'Siti Aminah', 'Muhammad Yusuf', 'Rina Wati', 'Abdul Rahman', 'Sri Wahyuni', 'Hairul Anwar'];
        $asli = app()->environment('production');

        foreach (DB::table('aduan')->where('anonim', true)->pluck('id') as $id) {
            DB::table('aduan')->where('id', $id)->update($asli ? ['nama_pelapor' => 'Tidak dicatat'] : [
                'nama_pelapor'   => $nama[$id % count($nama)],
                'no_wa_pelapor'  => '628120000' . sprintf('%04d', $id % 10000), // nomor karangan
                'alamat_pelapor' => 'Kec. Barabai, Hulu Sungai Tengah',
            ]);
        }

        Schema::table('aduan', fn (Blueprint $table) => $table->dropColumn('anonim'));
    }

    public function down(): void
    {
        Schema::table('aduan', fn (Blueprint $table) => $table->boolean('anonim')->default(false));
    }
};
