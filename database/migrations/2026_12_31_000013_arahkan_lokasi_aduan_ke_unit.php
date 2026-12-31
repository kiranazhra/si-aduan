<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pilihan lokasi di form sudah memakai tabel unit, jadi foreign key aduan.lokasi_id ikut diarahkan ke sana. */
return new class extends Migration
{
    public function up(): void
    {
        $lama = collect(Schema::getForeignKeys('aduan'))
            ->contains(fn (array $fk) => $fk['columns'] === ['lokasi_id'] && $fk['foreign_table'] === 'lokasi');

        // Database yang foreign key-nya sudah disesuaikan tidak disentuh.
        if (! $lama) {
            return;
        }

        Schema::table('aduan', function (Blueprint $table) {
            $table->dropForeign(['lokasi_id']);
            $table->foreign('lokasi_id')->references('id')->on('unit')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Sengaja dikosongkan: data aduan sudah menunjuk ke tabel unit.
    }
};
