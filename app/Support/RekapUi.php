<?php

namespace App\Support;

use Illuminate\Support\Js;

class RekapUi
{
    /**
     * Isi atribut @click untuk membuka jendela "Detail" di halaman rekap.
     * Ikut membawa filter rentang tanggal dan Unit yang sedang aktif di halaman,
     * supaya isi jendela detail konsisten dengan filter yang dipilih pengguna.
     *
     * Contoh: <button @click="{{ RekapUi::detail('Selesai', 'status', 'selesai', $dari, $sampai, $unitId) }}">
     */
    public static function detail(
        string $judul,
        string $by,
        string|int|null $nilai,
        string $dari,
        string $sampai,
        ?int $unitId = null,
    ): string {
        $param = ['dari' => $dari, 'sampai' => $sampai, 'by' => $by];

        if ($nilai !== null) {
            $param['nilai'] = $nilai;
        }
        if ($unitId !== null) {
            $param['unit_id'] = $unitId;
        }

        return "\$dispatch('buka-detail', " . Js::from([
            'judul' => $judul,
            'url'   => route('admin.recap.detail', $param),
        ]) . ')';
    }
}
