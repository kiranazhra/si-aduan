<?php

namespace App\Enums;

/**
 * Status aduan (hanya 3):
 *  - Diterima        : aduan sudah masuk, menunggu diperiksa dan diteruskan admin (status awal).
 *                      Nilai di database tetap 'diproses' supaya data lama tidak perlu diubah.
 *  - Dikoordinasikan : aduan sudah diteruskan ke unit terkait
 *  - Selesai         : aduan sudah dijawab dan ditutup
 */
enum StatusAduan: string
{
    case Diproses        = 'diproses';
    case Dikoordinasikan = 'dikoordinasikan';
    case Selesai         = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::Diproses        => 'Diterima',
            self::Dikoordinasikan => 'Dikoordinasikan',
            self::Selesai         => 'Selesai',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Diproses        => 'warning',
            self::Dikoordinasikan => 'info',
            self::Selesai         => 'success',
        };
    }

    /** Tombol "Teruskan ke Unit" hanya muncul saat aduan masih berstatus Diterima. */
    public function bolehDiteruskan(): bool
    {
        return $this === self::Diproses;
    }
}
