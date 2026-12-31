<?php

namespace App\Support;

use App\Models\Aduan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Penyaringan, pengurutan, dan rekap ketepatan waktu. Batas waktu bergantung pada hari kerja,
 * jadi dihitung di PHP (Aduan::ketepatan), bukan lewat SQL.
 */
class KetepatanWaktu
{
    /** Batasi query pada aduan dengan keterangan waktu tertentu. Nilai tidak dikenal = tanpa saringan. */
    public static function saring(Builder $query, string $waktu): Builder
    {
        if (! isset(Aduan::WAKTU_LABEL[$waktu])) {
            return $query;
        }

        $ids = (clone $query)->get()->filter(fn (Aduan $a) => $a->ketepatan() === $waktu)->modelKeys();

        return $query->whereKey($ids);
    }

    /**
     * Urutan kerja: yang belum selesai di atas (belum digrading dulu agar segera dinilai,
     * lalu batas waktu paling dekat / paling lama terlewat), kemudian yang selesai (terbaru dulu).
     */
    public static function urutMendesak(Collection $tiket): Collection
    {
        return $tiket->sortBy(function (Aduan $a) {
            if ($a->status === \App\Enums\StatusAduan::Selesai) {
                return [2, -($a->selesai_pada?->timestamp ?? 0)];
            }
            $batas = $a->batasWaktu();

            return $batas ? [1, $batas->timestamp] : [0, $a->dibuat_pada->timestamp];
        })->values();
    }

    /** Jumlah per keterangan waktu. */
    public static function jumlah(Collection $tiket): array
    {
        $hasil = array_fill_keys(array_keys(Aduan::WAKTU_LABEL), 0);
        foreach ($tiket as $a) {
            $hasil[$a->ketepatan()]++;
        }

        return $hasil;
    }

    /** Persentase tepat waktu dari aduan yang sudah bisa dinilai (tepat + terlambat); null bila belum ada. */
    public static function persen(array $jumlah): ?int
    {
        $dinilai = $jumlah['tepat'] + $jumlah['terlambat'];

        return $dinilai ? (int) round($jumlah['tepat'] / $dinilai * 100) : null;
    }

    /** Satu baris per unit penanganan. */
    public static function perUnit(Collection $tiket): Collection
    {
        return $tiket->groupBy(fn (Aduan $a) => $a->unit->nama ?? 'Belum diteruskan ke unit')
            ->map(function (Collection $grup, string $nama) {
                $j = self::jumlah($grup);

                return (object) ($j + ['nama' => $nama, 'total' => $grup->count(), 'persen' => self::persen($j)]);
            })
            ->sortByDesc('total')->values();
    }
}
