<?php

namespace App\Console\Commands;

use App\Models\Aduan;
use App\Models\PesanWhatsapp;
use App\Support\Wa;
use Database\Seeders\AduanDummy2026Seeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ReflectionMethod;

/**
 * Ganti aduan uji coba ("test", "xZX", ketikan acak) dengan data contoh yang wajar,
 * dan beri lampiran ilustrasi pada setiap aduan yang belum punya.
 *
 *   php artisan aduan:rapikan              pratinjau saja
 *   php artisan aduan:rapikan --terapkan   simpan perubahan
 *
 * Gambar ada di database/seeders/lampiran. Boleh ditimpa dengan foto sendiri (nama file sama).
 */
class RapikanData extends Command
{
    protected $signature = 'aduan:rapikan {--terapkan : Simpan perubahan}
        {--tiket=* : Nomor tiket yang ikut diganti walau tidak terdeteksi}
        {--kecuali=* : Nomor tiket yang isinya jangan diganti}';

    protected $description = 'Rapikan data uji coba dan tambahkan lampiran contoh';

    /** Gambar untuk tiap contoh aduan, urutannya sama dengan bank() di seeder dummy. */
    private const GAMBAR = [
        'SO' => ['antrean', 'jam', 'lab', 'obat', 'loket', 'jam'],
        'EP' => ['petugas', 'petugas', 'ponsel', 'petugas', 'antrean'],
        'IL' => ['jadwal', 'loket', 'petunjuk', 'tagihan', 'online'],
        'SP' => ['ac', 'lift', 'toiletrusak', 'kursi', 'lampu', 'air'],
        'KM' => ['helm', 'parkir', 'besuk', 'malam'],
        'KK' => ['toiletkotor', 'sampah', 'licin', 'seprai', 'kecoa'],
        'BY' => ['tagihan', 'apotek', 'tagihan', 'tagihan', 'ambulans'],
        'UM' => ['jadwal', 'apresiasi', 'saran', 'saran'],
    ];

    /** Untuk aduan yang ditulis sendiri: dicocokkan dari kata di judul dan uraian. */
    private const KATA = [
        'ac' => '\bac\b|panas|pengap', 'lift' => '\blift\b', 'air' => '\bair\b|keran', 'toiletkotor' => 'toilet|\bwc\b',
        'lampu' => 'lampu|gelap', 'kursi' => 'kursi', 'sampah' => 'sampah', 'licin' => 'licin', 'seprai' => 'seprai|sprei',
        'kecoa' => 'kecoa|tikus', 'helm' => 'helm|hilang', 'parkir' => 'parkir', 'besuk' => 'besuk', 'antrean' => 'antre|antri',
        'obat' => 'obat', 'lab' => 'laborat', 'tagihan' => 'biaya|tagihan|bayar', 'jadwal' => 'jadwal', 'petugas' => 'petugas|perawat|ramah',
    ];

    private const NAMA = ['Rahmat Hidayat', 'Noor Hidayah', 'Siti Aminah', 'Muhammad Yusuf', 'Rina Wati', 'Abdul Rahman', 'Sri Wahyuni', 'Hairul Anwar'];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Perintah data contoh tidak dijalankan di production.');

            return self::FAILURE;
        }

        $bank  = (new ReflectionMethod(AduanDummy2026Seeder::class, 'bank'))->invoke(new AduanDummy2026Seeder);
        $semua = Aduan::with(['kategori', 'lokasi', 'unit', 'lampiran', 'riwayat'])->orderBy('id')->get();
        $pakai = [];
        $ganti = [];

        foreach ($semua as $a) {
            $acak = $this->acak($a->judul, 2) || $this->acak($a->uraian, 4) || (! $a->anonim && $this->acak($a->nama_pelapor, 1));
            if (($acak || in_array($a->nomor_tiket, $this->option('tiket'))) && ! in_array($a->nomor_tiket, $this->option('kecuali'))) {
                $ganti[$a->id] = true;
            }
        }

        $this->table(['No. Tiket', 'Judul lama', 'Uraian lama'], $semua->filter(fn ($a) => isset($ganti[$a->id]))
            ->map(fn ($a) => [$a->nomor_tiket, mb_strimwidth($a->judul, 0, 30, '…'), mb_strimwidth($a->uraian, 0, 40, '…')]));
        $this->info(count($ganti) . ' aduan akan diganti isinya; ' . $semua->filter(fn ($a) => $a->lampiran->isEmpty())->count() . ' aduan belum punya lampiran.');

        if (! $this->option('terapkan')) {
            $this->warn('Belum ada yang diubah. Periksa daftar di atas, lalu jalankan dengan --terapkan.');

            return self::SUCCESS;
        }

        $cadangan = 'cadangan/aduan-' . now()->format('Ymd-His') . '.json';
        Storage::disk('local')->put($cadangan, $semua->toJson(JSON_PRETTY_PRINT));

        DB::transaction(function () use ($semua, $ganti, $bank, &$pakai) {
            foreach ($semua as $a) {
                $kode = $a->kategori?->kodeTiket();
                $kode = isset($bank[$kode]) ? $kode : 'UM';

                if (isset($ganti[$a->id])) {
                    // Bergiliran supaya contoh tidak kembar.
                    $i    = ($pakai[$kode] = ($pakai[$kode] ?? -1) + 1) % count($bank[$kode]);
                    $isi  = str_replace('{lokasi}', $a->lokasi->nama ?? 'unit pelayanan', $bank[$kode][$i]);
                    $this->gantiIsi($a, $isi);
                    $gambar = self::GAMBAR[$kode][$i];
                    $a->lampiran()->delete(); // file lama tetap ada di storage
                } else {
                    $this->gantiCatatanAcak($a, $bank[$kode][0]['solusi']);
                    if ($a->lampiran->isNotEmpty()) {
                        continue;
                    }
                    $gambar = $this->pilihGambar($a, $bank);
                }

                $this->lampirkan($a, $gambar);
            }
        });

        $this->info("Selesai. Data lama disimpan di storage/app (disk local): {$cadangan}");

        return self::SUCCESS;
    }

    /** Terlalu pendek, berisi kata uji coba, atau ketikan acak. */
    private function acak(?string $teks, int $minKata): bool
    {
        $teks = trim((string) $teks);

        return str_word_count($teks) < $minKata
            || preg_match('/\b(te?st(ing)?|asd\w*|qwe\w*|x+z+x*|dummy|lorem)\b/i', $teks)
            || preg_match('/[bcdfghjklmpqrstvwxz]{5,}/i', $teks)
            || preg_match('/\b[a-z]+[A-Z]{2,}\b/', $teks);
    }

    private function gantiIsi(Aduan $a, array $isi): void
    {
        $a->timestamps = false;
        $data = ['judul' => $isi['judul'], 'uraian' => $isi['uraian']];

        if (! $a->anonim) {
            $data['nama_pelapor']   = self::NAMA[$a->id % count(self::NAMA)];
            $data['no_wa_pelapor']  = '628120000' . sprintf('%04d', $a->id % 10000); // nomor karangan
            $data['alamat_pelapor'] = 'Kec. Barabai, Hulu Sungai Tengah';
        }
        if (filled($a->solusi)) {
            $data['solusi'] = $isi['solusi'];
        }
        $a->update($data);
        $a->timestamps = true; // bila false, dibuat_pada terbaca sebagai teks, bukan tanggal
        $a->riwayat()->whereNotNull('catatan')->update(['catatan' => $isi['solusi']]);

        foreach (PesanWhatsapp::where('aduan_id', $a->id)->get() as $p) {
            $keUnit = $p->jenis_penerima === 'unit';
            $p->update($keUnit
                ? ['isi_pesan' => Wa::pesanDisposisi($a, $a->prioritas)]
                : ['isi_pesan' => Wa::pesanSolusi($a, (string) $a->solusi), 'no_wa_penerima' => $a->no_wa_pelapor ?? '']);
        }
    }

    private function gantiCatatanAcak(Aduan $a, string $pengganti): void
    {
        if (filled($a->solusi) && $this->acak($a->solusi, 3)) {
            $a->timestamps = false;
            $a->update(['solusi' => $pengganti]);
            $a->timestamps = true;
        }
        foreach ($a->riwayat as $r) {
            if (filled($r->catatan) && $this->acak($r->catatan, 3)) {
                $r->update(['catatan' => $pengganti]);
            }
        }
    }

    private function pilihGambar(Aduan $a, array $bank): string
    {
        // Cari di semua kategori, karena kode kategori di database bisa berbeda.
        foreach ($bank as $k => $contoh) {
            foreach ($contoh as $i => $c) {
                $pola = str_replace('\{lokasi\}', '.+', preg_quote($c['judul'], '/'));
                if (preg_match("/^{$pola}$/iu", $a->judul)) {
                    return self::GAMBAR[$k][$i];
                }
            }
        }
        foreach ([$a->judul, $a->uraian] as $teks) {
            foreach (self::KATA as $gambar => $pola) {
                if (preg_match("/{$pola}/i", $teks)) {
                    return $gambar;
                }
            }
        }

        return 'saran';
    }

    private function lampirkan(Aduan $a, string $gambar): void
    {
        $isi  = file_get_contents(database_path("seeders/lampiran/{$gambar}.jpg"));
        $path = "lampiran-aduan/contoh-{$a->id}-{$gambar}.jpg";
        Storage::disk('public')->put($path, $isi);

        $a->lampiran()->create([
            'alamat_file' => $path,
            'nama_file'   => "bukti-{$gambar}.jpg",
            'jenis_file'  => 'image/jpeg',
            'ukuran'      => strlen($isi),
        ]);
    }
}
