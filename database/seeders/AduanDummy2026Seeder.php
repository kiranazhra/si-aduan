<?php

namespace Database\Seeders;

use App\Enums\JenisRiwayat;
use App\Enums\PeranPengguna;
use App\Enums\PrioritasAduan;
use App\Enums\StatusAduan;
use App\Models\Aduan;
use App\Models\Kategori;
use App\Models\PesanWhatsapp;
use App\Models\RiwayatAduan;
use App\Models\Unit;
use App\Models\User;
use App\Support\AkunUnit;
use App\Support\Wa;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * DATA DUMMY aduan tahun 2026, Januari sampai Oktober (untuk mencoba Rekap, grafik grading, dan dashboard).
 *
 * Jalankan:   php artisan db:seed --class=AduanDummy2026Seeder
 *
 * Hapus lagi (di php artisan tinker). Hanya aduan dummy yang terhapus; aduan uji yang kamu buat sendiri aman:
 *   $n = json_decode(file_get_contents(storage_path('app/dummy/aduan-2026.json')), true);
 *   App\Models\Aduan::withTrashed()->whereIn('nomor_tiket', $n)->forceDelete();
 *   unlink(storage_path('app/dummy/aduan-2026.json'));
 *
 * Catatan:
 *  - Tidak ikut dijalankan oleh DatabaseSeeder; harus dipanggil sendiri. Tidak menyentuh aduan yang sudah ada.
 *  - Daftar nomor tiket dummy disimpan di storage/app/dummy/aduan-2026.json. File ini dipakai untuk mencegah
 *    data dobel dan untuk menghapus data dummy dengan tepat.
 *  - Aduan lama (sampai sekitar 3 pekan lalu) semuanya SELESAI. Aduan terbaru sengaja dibuat bervariasi
 *    (Selesai / Dikoordinasikan / Diproses) supaya dashboard dan "tiket berjalan" terlihat hidup.
 *    Semua waktu kejadian tidak pernah melewati waktu saat seeder dijalankan.
 *  - Setiap aduan lengkap dengan riwayat, jawaban unit, solusi, rating, dan log WhatsApp sesuai statusnya.
 *  - Nama, nomor WhatsApp, dan alamat pelapor adalah karangan. Nomor WA memakai pola 62812-0000-xxxx
 *    supaya tidak menyasar nomor orang sungguhan.
 */
class AduanDummy2026Seeder extends Seeder
{
    private const TAHUN       = 2026;
    private const BULAN_AKHIR = 10;
    private const JUMLAH      = 190;
    private const SEED        = 2026;

    /** Lokasi kejadian (nama unit, huruf kecil) dan bobot kemunculannya. */
    private const LOKASI = [
        'rawat jalan' => 10, 'ibnu sina (igd)' => 12, 'instalasi farmasi' => 8, 'apotek rajal' => 6, 'apotek ranap' => 2,
        'poli anak' => 6, 'poli penyakit dalam' => 7, 'poli bedah' => 4, 'poli obgyn / kandungan' => 5, 'poli jantung' => 3,
        'poli paru' => 2, 'poli mata' => 3, 'poli tht' => 2, 'poli syaraf' => 3, 'poli gigi dan mulut' => 3,
        'poli orthopedi' => 2, 'poli kulit dan kelamin' => 2, 'poliklinik 1' => 3, 'poliklinik 2' => 3,
        'al - afiat lt.1' => 5, 'al - afiat lt.2 (nifas)' => 3, 'al - afiat lt.3' => 4, 'al - adn lt.2' => 3,
        'al - adn lt.3' => 3, 'darussalam' => 3, 'laboratorium pk' => 4, 'radiologi' => 3, 'fisioterapi' => 2,
        'hemodialisa' => 2, 'loket bpjs' => 6, 'loket rawat inap' => 2, 'resepsionis' => 3, 'kasir' => 3, 'gizi' => 2,
    ];

    /** Unit yang biasanya menangani, berdasarkan kode kategori. Bila tidak ada/ tidak ditemukan, unit lokasi kejadian yang menangani. */
    private const PENANGAN = [
        'SP' => ['ipsrs'],
        'KM' => ['satpam'],
        'KK' => ['kesling'],
        'BY' => ['kasir', 'loket bpjs', 'pihak ke 3 / tim jkn'],
        'IL' => ['resepsionis', 'loket bpjs'],
        'UM' => ['unit pengaduan'],
    ];

    /** Bobot kategori (kode kategori => bobot). Kode lain memakai bobot 6. */
    private const BOBOT_KATEGORI = ['SO' => 16, 'EP' => 12, 'IL' => 14, 'SP' => 16, 'KM' => 5, 'KK' => 14, 'BY' => 9, 'UM' => 8];

    private const NAMA = [
        'Rahmat Hidayat', 'Noor Hidayah', 'Siti Aminah', 'Muhammad Yusuf', 'Ahmad Fauzi', 'Rina Wati', 'Gusti Ahmad',
        'Norhasanah', 'Abdul Rahman', 'Fitriani', 'Rudiansyah', 'Mulyadi', 'Sri Wahyuni', 'Noorjannah', 'Budi Santoso',
        'Hj. Aisyah', 'Aminah Rahmawati', 'Irfan Maulana', 'Siti Maimunah', 'Dewi Lestari', 'Hairul Anwar', 'Masrah',
        'Yuliana', 'Saifullah', 'Nurul Hikmah', 'Syahrani', 'Eka Prasetya', 'Maya Sari', 'H. Abdul Gani', 'Lina Marlina',
        'Rizky Ramadhan', 'Erni Susanti', 'Jainudin', 'Rabiatul Adawiyah', 'Wahyu Pratama', 'Hamdani', 'Normaliani',
        'Putri Anggraini', 'Fajar Nugroho', 'Santi Kartika',
    ];

    private const ALAMAT = [
        'Jl. Pangeran Hidayatullah, Barabai', 'Kel. Barabai Darat, Kec. Barabai', 'Desa Pandawan, Kec. Pandawan',
        'Desa Birayang, Kec. Batang Alai Selatan', 'Kec. Labuan Amas Selatan', 'Kec. Labuan Amas Utara',
        'Desa Haruyan, Kec. Haruyan', 'Kec. Batang Alai Utara', 'Kec. Limpasu', 'Kec. Hantakan',
        'Jl. Brigjen H. Hasan Basry, Barabai', 'Kel. Barabai Timur, Kec. Barabai', 'Desa Walangsi, Kec. Barabai',
        'Jl. Murakata, Barabai',
    ];

    private const PENUTUP = [
        'Mohon ditindaklanjuti.', 'Semoga ada perbaikan ke depannya.', 'Terima kasih atas perhatiannya.',
        'Harapan kami hal ini tidak terulang.', '', '',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Seeder data dummy tidak dijalankan di environment production.');
            return;
        }

        // Aduan 2026 sudah berisi aduan uji sungguhan, jadi "sudah dobel atau belum" dicek lewat daftar nomor tiket dummy.
        $penanda = storage_path('app/dummy/aduan-' . self::TAHUN . '.json');

        if (is_file($penanda)) {
            $nomorLama = json_decode((string) file_get_contents($penanda), true) ?: [];

            if ($nomorLama !== [] && Aduan::withTrashed()->whereIn('nomor_tiket', array_slice($nomorLama, 0, 20))->exists()) {
                $this->command?->warn('Data dummy ' . self::TAHUN . ' sudah pernah dibuat, seeder dilewati supaya data tidak dobel.');
                $this->command?->warn('Cara menghapusnya ada di bagian atas file seeder ini.');
                return;
            }
        }

        // Pastikan setiap unit punya akun petugas (aman diulang), karena jawaban unit ditulis atas nama petugas.
        AkunUnit::buatSemua();

        $kategori  = Kategori::query()->where('aktif', true)->orderBy('urutan')->get();
        $semuaUnit = Unit::query()->where('aktif', true)->get();

        if ($kategori->isEmpty() || $semuaUnit->isEmpty()) {
            $this->command?->error('Tabel kategori atau unit masih kosong. Jalankan dulu: php artisan db:seed');
            return;
        }

        $unitNama = $semuaUnit->keyBy(fn (Unit $u) => mb_strtolower(trim($u->nama)));

        // Kolam lokasi: hanya unit yang benar-benar ada. Bila tidak ada satu pun, pakai semua unit.
        $kolamLokasi = [];
        foreach (self::LOKASI as $nama => $bobot) {
            if ($unitNama->has($nama)) {
                $kolamLokasi[$unitNama[$nama]->id] = $bobot;
            }
        }
        if ($kolamLokasi === []) {
            foreach ($semuaUnit as $u) {
                $kolamLokasi[$u->id] = 1;
            }
        }
        $unitById = $semuaUnit->keyBy('id');

        $petugasPerUnit = User::query()
            ->where('peran', PeranPengguna::PetugasUnit->value)
            ->whereNotNull('unit_id')
            ->orderBy('id')
            ->get()
            ->groupBy('unit_id');

        $pengelola = User::query()
            ->whereIn('peran', [PeranPengguna::SuperAdmin->value, PeranPengguna::Operator->value])
            ->where('aktif', true)
            ->orderBy('id')
            ->get()
            ->values()
            ->all();

        $bank = $this->bank();

        mt_srand(self::SEED);

        // Tidak ada kejadian yang boleh bertanggal di masa depan.
        $sekarang = Carbon::now()->subHour();

        // Tentukan waktu masuk semua aduan lebih dulu, diurutkan, supaya nomor urut (id) ikut berurutan menurut waktu.
        $waktuMasuk = [];
        for ($i = 0; $i < self::JUMLAH; $i++) {
            $waktuMasuk[] = $this->waktuMasukAcak($sekarang);
        }
        usort($waktuMasuk, fn (Carbon $a, Carbon $b) => $a->getTimestamp() <=> $b->getTimestamp());

        $nomorTerpakai = [];
        $ringkas = [
            'bulan'     => array_fill(1, 12, 0),
            'status'    => ['diproses' => 0, 'dikoordinasikan' => 0, 'selesai' => 0],
            'grading'   => ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0],
            'rating'    => [],
            'terlambat' => 0,
        ];

        DB::transaction(function () use ($waktuMasuk, $kategori, $unitById, $unitNama, $kolamLokasi, $petugasPerUnit, $pengelola, $bank, $sekarang, &$nomorTerpakai, &$ringkas) {
            foreach ($waktuMasuk as $dibuat) {
                // ── Isi aduan ──────────────────────────────────────
                $kat     = $this->pilihKategori($kategori);
                $kodeKat = $kat->kodeTiket();
                $item    = $this->pilih($bank[$kodeKat] ?? $bank['UM']);

                $lokasiId = (int) $this->bobot($kolamLokasi);
                if ($kodeKat === 'KM' && $unitNama->has('satpam') && mt_rand(1, 100) <= 60) {
                    $lokasiId = $unitNama['satpam']->id;
                }
                $lokasi  = $unitById[$lokasiId];
                $namaLok = $this->namaLuwes($lokasi->nama);

                $judul  = str_replace('{lokasi}', $namaLok, $item['judul']);
                $uraian = trim(str_replace('{lokasi}', $namaLok, $item['uraian']) . ' ' . $this->pilih(self::PENUTUP));
                $solusi = str_replace('{lokasi}', $namaLok, $item['solusi']);

                $media  = $this->bobot(['portal' => 52, 'whatsapp' => 20, 'email' => 8, 'kotak_saran' => 20]);
                $anonim = mt_rand(1, 100) <= ($media === 'kotak_saran' ? 60 : 20);

                $namaPelapor = $anonim ? null : $this->pilih(self::NAMA);
                $waPelapor   = ($anonim || mt_rand(1, 100) > 85) ? null : '628120000' . sprintf('%04d', mt_rand(0, 9999));
                $alamat      = ($anonim || mt_rand(1, 100) > 60) ? null : $this->pilih(self::ALAMAT);
                $adaWa       = ! $anonim && $waPelapor;

                $status            = $this->tentukanStatus($dibuat, $sekarang);
                $kejadian          = $dibuat->copy()->subMinutes(mt_rand(30, 60 * 24 * 3));
                $pengelolaTerpilih = $pengelola !== [] ? $this->pilih($pengelola) : null;

                // ── Alur penanganan, sesuai status ─────────────────
                $grading = $unit = $petugasUnit = $diteruskan = $mulaiUnit = $selesai = $solusiDikirim = $rating = null;
                $terlambat = false;

                if ($status !== StatusAduan::Diproses) {
                    $bobotGrading = match ($kodeKat) {
                        'KM', 'SO', 'EP' => ['tinggi' => 22, 'sedang' => 48, 'rendah' => 30],
                        'UM', 'IL', 'KK' => ['tinggi' => 4,  'sedang' => 30, 'rendah' => 66],
                        default          => ['tinggi' => 12, 'sedang' => 40, 'rendah' => 48],
                    };
                    $grading     = PrioritasAduan::from((string) $this->bobot($bobotGrading));
                    $unit        = $this->pilihUnitPenangan($kodeKat, $lokasi, $unitNama);
                    $petugasUnit = $petugasPerUnit->get($unit->id)?->first();

                    $diteruskan = $this->jamKerja($dibuat->copy()->addMinutes(mt_rand(20, 600)));
                    if ($diteruskan->gt($sekarang)) {
                        $diteruskan = $sekarang->copy();
                    }
                    $mulaiUnit = $diteruskan->copy()->addMinutes(40);

                    if ($status === StatusAduan::Selesai) {
                        $batas = $grading->batasWaktu($dibuat);

                        if (mt_rand(1, 100) <= 86 && $batas->copy()->subMinutes(20)->gt($mulaiUnit->copy()->addHour())) {
                            $rentang = (int) abs($mulaiUnit->diffInMinutes($batas->copy()->subMinutes(20)));
                            $selesai = $mulaiUnit->copy()->addMinutes(mt_rand(0, $rentang));
                        } else {
                            $selesai = $batas->copy()->addMinutes(mt_rand(60, 60 * 36));
                        }
                        $selesai = $this->jamKerja($selesai);
                        if ($selesai->lte($mulaiUnit)) {
                            $selesai = $mulaiUnit->copy()->addMinutes(30);
                        }
                        $solusiDikirim = $this->jamKerja($selesai->copy()->addMinutes(mt_rand(10, 120)));

                        if ($solusiDikirim->gt($sekarang)) {
                            // Belum sempat selesai pada saat data dibuat: aduan masih berjalan di unit.
                            $status        = StatusAduan::Dikoordinasikan;
                            $selesai       = null;
                            $solusiDikirim = null;
                        } else {
                            $terlambat = $selesai->gt($batas);

                            if (mt_rand(1, 100) <= 65) {
                                $rating = (int) $this->bobot($terlambat
                                    ? [5 => 10, 4 => 25, 3 => 30, 2 => 20, 1 => 15]
                                    : [5 => 40, 4 => 35, 3 => 15, 2 => 7, 1 => 3]);
                            }
                        }
                    }
                }

                // ── Simpan aduan (tanpa event, karena nomor tiket dan riwayat diisi manual bertanggal 2026) ──
                $aduan = new Aduan([
                    'nomor_tiket'         => $this->nomorTiket($dibuat, $kat->kodeTiket(), $lokasi->kodeTiket(), $nomorTerpakai),
                    'anonim'              => $anonim,
                    'nama_pelapor'        => $namaPelapor,
                    'no_wa_pelapor'       => $waPelapor,
                    'alamat_pelapor'      => $alamat,
                    'kategori_id'         => $kat->id,
                    'lokasi_id'           => $lokasi->id,
                    'tanggal_kejadian'    => $kejadian,
                    'judul'               => $judul,
                    'uraian'              => $uraian,
                    'rating'              => $rating,
                    'media'               => $media,
                    'prioritas'           => $grading,
                    'status'              => $status,
                    'unit_id'             => $unit?->id,
                    'diteruskan_oleh'     => $diteruskan ? $pengelolaTerpilih?->id : null,
                    'diteruskan_pada'     => $diteruskan,
                    'solusi'              => $selesai ? $solusi : null,
                    'diselesaikan_oleh'   => $selesai ? $pengelolaTerpilih?->id : null,
                    'solusi_dikirim_pada' => $solusiDikirim,
                    'selesai_pada'        => $selesai,
                ]);
                $aduan->dibuat_pada = $dibuat;
                $aduan->diubah_pada = $solusiDikirim ?? $diteruskan ?? $dibuat;
                $aduan->saveQuietly();
                $aduan->load(['kategori', 'lokasi']);

                // ── Riwayat, urut seperti alur di aplikasi ─────────
                $this->riwayat($aduan, JenisRiwayat::Diterima, 'Aduan diterima sistem', StatusAduan::Diproses, $dibuat);

                if ($unit) {
                    $this->riwayat(
                        $aduan, JenisRiwayat::Diteruskan,
                        "Diteruskan ke {$unit->nama} · Grading {$grading->label()} ({$grading->waktuLabel()})",
                        StatusAduan::Dikoordinasikan, $diteruskan, $pengelolaTerpilih?->id, $unit->id,
                    );

                    $akhirInterim = $selesai ?? $sekarang;
                    if ($petugasUnit && $mulaiUnit->lt($akhirInterim) && mt_rand(1, 100) <= 45) {
                        $selisih = max(1, (int) abs($mulaiUnit->diffInMinutes($akhirInterim)) - 5);
                        $this->riwayat(
                            $aduan, JenisRiwayat::Tanggapan, "Tanggapan dari {$petugasUnit->name}",
                            StatusAduan::Dikoordinasikan, $mulaiUnit->copy()->addMinutes(mt_rand(0, $selisih)),
                            $petugasUnit->id, $unit->id, 'Aduan sudah kami terima dan sedang kami tindaklanjuti.',
                        );
                    }

                    if ($selesai) {
                        // Jawaban saat menandai Selesai: inilah yang dibaca form solusi admin sebagai "jawaban unit".
                        if ($petugasUnit) {
                            $this->riwayat(
                                $aduan, JenisRiwayat::Tanggapan, "Tanggapan dari {$petugasUnit->name}",
                                StatusAduan::Selesai, $selesai, $petugasUnit->id, $unit->id, $solusi,
                            );
                        } else {
                            $this->riwayat(
                                $aduan, JenisRiwayat::StatusDiubah, 'Status diubah menjadi Selesai',
                                StatusAduan::Selesai, $selesai, $pengelolaTerpilih?->id, $unit->id,
                            );
                        }

                        $this->riwayat(
                            $aduan, JenisRiwayat::SolusiDikirim,
                            $adaWa ? 'Solusi dikirim ke WhatsApp pelapor' : 'Solusi disimpan (pelapor tanpa WhatsApp, solusi tampil di Cek Status)',
                            StatusAduan::Selesai, $solusiDikirim, $pengelolaTerpilih?->id,
                        );
                    }

                    // ── Log WhatsApp ───────────────────────────────
                    $this->pesan($aduan, 'unit', Wa::normalisasi($unit->no_wa) ?? '', Wa::pesanDisposisi($aduan, $grading), $diteruskan, $pengelolaTerpilih?->id);

                    if ($selesai && $adaWa) {
                        $this->pesan($aduan, 'pelapor', Wa::normalisasi($waPelapor) ?? '', Wa::pesanSolusi($aduan, $solusi), $solusiDikirim, $pengelolaTerpilih?->id);
                    }
                }

                // ── Ringkasan untuk laporan di terminal ────────────
                $ringkas['bulan'][(int) $dibuat->format('n')]++;
                $ringkas['status'][$status->value]++;
                $ringkas['terlambat'] += $terlambat ? 1 : 0;
                if ($grading) {
                    $ringkas['grading'][$grading->value]++;
                }
                if ($rating) {
                    $ringkas['rating'][] = $rating;
                }
            }
        });

        mt_srand(); // kembalikan ke angka acak biasa

        // Simpan daftar nomor tiket dummy: dipakai untuk mencegah dobel dan untuk menghapus data dummy dengan tepat.
        File::ensureDirectoryExists(dirname($penanda));
        File::put($penanda, json_encode(array_keys($nomorTerpakai)));

        $this->laporan($ringkas);
    }

    // ── Pembantu: waktu dan status ─────────────────────────────

    /** Waktu masuk acak antara 1 Januari dan akhir Oktober, tidak pernah melewati $sekarang. */
    private function waktuMasukAcak(Carbon $sekarang): Carbon
    {
        for ($coba = 0; $coba < 100; $coba++) {
            $bulan = (int) $this->bobot([1 => 7, 2 => 7, 3 => 8, 4 => 7, 5 => 9, 6 => 8, 7 => 9, 8 => 9, 9 => 9, 10 => 10]);
            $jam   = (int) $this->bobot([7 => 6, 8 => 12, 9 => 14, 10 => 14, 11 => 12, 12 => 8, 13 => 9, 14 => 10, 15 => 8, 16 => 6, 17 => 4, 18 => 3, 19 => 3, 20 => 2]);
            $hari  = mt_rand(1, Carbon::create(self::TAHUN, $bulan, 1)->daysInMonth);
            $waktu = Carbon::create(self::TAHUN, $bulan, $hari, $jam, mt_rand(0, 59), mt_rand(0, 59));

            if ($waktu->lte($sekarang)) {
                return $waktu;
            }
        }

        return $sekarang->copy();
    }

    /** Aduan lama pasti selesai; makin baru, makin besar kemungkinan masih berjalan. */
    private function tentukanStatus(Carbon $dibuat, Carbon $sekarang): StatusAduan
    {
        $hari = (int) abs($dibuat->diffInDays($sekarang));

        $bobot = match (true) {
            $hari >= 24 => ['selesai' => 100],
            $hari >= 14 => ['selesai' => 85, 'dikoordinasikan' => 12, 'diproses' => 3],
            default     => ['selesai' => 55, 'dikoordinasikan' => 30, 'diproses' => 15],
        };

        return StatusAduan::from((string) $this->bobot($bobot));
    }

    /** Petugas tidak bekerja tengah malam: geser ke pagi berikutnya. */
    private function jamKerja(Carbon $waktu): Carbon
    {
        $t = $waktu->copy();

        if ($t->hour < 7) {
            $t->setTime(7, mt_rand(0, 59));
        } elseif ($t->hour >= 21) {
            $t->addDay()->setTime(7, mt_rand(0, 59));
        }

        return $t;
    }

    // ── Pembantu: pemilihan ────────────────────────────────────

    /** Pilih satu elemen array secara acak (memakai mt_rand supaya mengikuti SEED). */
    private function pilih(array $daftar): mixed
    {
        $daftar = array_values($daftar);

        return $daftar[mt_rand(0, count($daftar) - 1)];
    }

    /** Pilih satu kunci array menurut bobotnya. @param array<int|string,int> $bobot */
    private function bobot(array $bobot): int|string
    {
        $sisa = mt_rand(1, array_sum($bobot));

        foreach ($bobot as $kunci => $nilai) {
            $sisa -= $nilai;
            if ($sisa <= 0) {
                return $kunci;
            }
        }

        return array_key_last($bobot);
    }

    private function pilihKategori($kategori): Kategori
    {
        $bobot = [];
        foreach ($kategori as $i => $k) {
            $bobot[$i] = self::BOBOT_KATEGORI[$k->kodeTiket()] ?? 6;
        }

        return $kategori[$this->bobot($bobot)];
    }

    private function pilihUnitPenangan(string $kodeKategori, Unit $lokasi, $unitNama): Unit
    {
        $kandidat = [];
        foreach (self::PENANGAN[$kodeKategori] ?? [] as $nama) {
            if ($unitNama->has($nama)) {
                $kandidat[] = $unitNama[$nama];
            }
        }

        // Kategori lain, atau unit khusus tidak ditemukan: unit lokasi kejadian yang menangani.
        // Untuk kategori yang punya unit khusus, 20% tetap ditangani unit lokasi kejadian.
        if ($kandidat === [] || mt_rand(1, 100) <= 20) {
            return $lokasi;
        }

        return $this->pilih($kandidat);
    }

    // ── Pembantu: penulisan data ───────────────────────────────

    private function nomorTiket(Carbon $dibuat, string $kodeKategori, string $kodeLokasi, array &$terpakai): string
    {
        $awal  = $dibuat->format('dmy') . '-' . ($kodeKategori ?: 'XX') . '-' . ($kodeLokasi ?: 'XXX') . '-';
        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $acak = '';
            for ($i = 0; $i < 4; $i++) {
                $acak .= $abjad[mt_rand(0, strlen($abjad) - 1)];
            }
            $nomor = $awal . $acak;
        } while (isset($terpakai[$nomor]) || Aduan::withTrashed()->where('nomor_tiket', $nomor)->exists());

        $terpakai[$nomor] = true;

        return $nomor;
    }

    private function riwayat(Aduan $aduan, JenisRiwayat $jenis, string $judul, StatusAduan $status, Carbon $waktu, ?int $petugasId = null, ?int $unitId = null, ?string $catatan = null): void
    {
        $baris = new RiwayatAduan([
            'aduan_id'   => $aduan->id,
            'petugas_id' => $petugasId,
            'unit_id'    => $unitId,
            'jenis'      => $jenis,
            'judul'      => $judul,
            'catatan'    => $catatan,
            'status'     => $status,
        ]);
        $baris->dibuat_pada = $waktu;
        $baris->diubah_pada = $waktu;
        $baris->save();
    }

    private function pesan(Aduan $aduan, string $penerima, string $noWa, string $isi, Carbon $waktu, ?int $pengirimId): void
    {
        $pesan = new PesanWhatsapp([
            'aduan_id'       => $aduan->id,
            'dikirim_oleh'   => $pengirimId,
            'jenis_penerima' => $penerima,
            'no_wa_penerima' => $noWa,
            'isi_pesan'      => $isi,
            'status'         => 'dibuka',
        ]);
        $pesan->dibuat_pada = $waktu;
        $pesan->diubah_pada = $waktu;
        $pesan->save();
    }

    /** "POLI ANAK" -> "Poli Anak", singkatan umum tetap huruf besar (IGD, BPJS, ...). */
    private function namaLuwes(string $nama): string
    {
        $judul = mb_convert_case(mb_strtolower($nama), MB_CASE_TITLE, 'UTF-8');

        return preg_replace_callback(
            '/\b(Igd|Icu|Nicu|Picu|Bpjs|Jkn|Tht|Mcu|Vct|Hiv|Dots|Ipsrs|Cssd|Ict|Ppi|Rs|Lt|Pk|Obgyn)\b/u',
            fn (array $m) => mb_strtoupper($m[1]),
            $judul
        );
    }

    private function laporan(array $ringkas): void
    {
        if (! $this->command) {
            return;
        }

        $nama = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        $perBulan = [];
        foreach (array_slice($ringkas['bulan'], 0, self::BULAN_AKHIR, true) as $b => $n) {
            $perBulan[] = "{$nama[$b]} {$n}";
        }

        $rataRating = $ringkas['rating'] ? round(array_sum($ringkas['rating']) / count($ringkas['rating']), 1) : '-';

        $this->command->info('Selesai: ' . self::JUMLAH . ' aduan dummy tahun ' . self::TAHUN . ' (Januari sampai Oktober) dibuat.');
        $this->command->line('Per bulan   : ' . implode(', ', $perBulan));
        $this->command->line("Status      : Selesai {$ringkas['status']['selesai']}, Dikoordinasikan {$ringkas['status']['dikoordinasikan']}, Diproses {$ringkas['status']['diproses']}");
        $this->command->line("Grading     : Merah {$ringkas['grading']['tinggi']}, Kuning {$ringkas['grading']['sedang']}, Hijau {$ringkas['grading']['rendah']} (aduan Diproses belum digrading)");
        $this->command->line("Terlambat   : {$ringkas['terlambat']} aduan selesai melewati batas waktu grading");
        $this->command->line('Rating      : ' . count($ringkas['rating']) . " ulasan, rata-rata {$rataRating}");
    }

    // ── Isi aduan per kode kategori ────────────────────────────

    /** @return array<string, array<int, array{judul:string, uraian:string, solusi:string}>> */
    private function bank(): array
    {
        return [
            // Standar Pelayanan Operasional (SPO)
            'SO' => [
                ['judul' => 'Antrean pendaftaran di {lokasi} terlalu lama',
                 'uraian' => 'Saya datang pukul 07.00 untuk mendaftar tetapi baru dipanggil hampir tiga jam kemudian. Tidak ada informasi berapa lama harus menunggu, sementara pasien lansia harus duduk cukup lama.',
                 'solusi' => 'Terima kasih atas masukannya. Kami telah menambah petugas pada jam sibuk dan memasang papan estimasi waktu tunggu di area antrean.'],
                ['judul' => 'Dokter di {lokasi} datang terlambat',
                 'uraian' => 'Jadwal praktik tertulis mulai pukul 08.00, namun dokter baru tiba sekitar pukul 10.30 tanpa pemberitahuan kepada pasien yang sudah menunggu.',
                 'solusi' => 'Kami telah menyampaikan teguran dan meminta jadwal praktik ditaati. Bila ada keterlambatan, petugas akan menginformasikan kepada pasien yang menunggu.'],
                ['judul' => 'Hasil pemeriksaan laboratorium lama keluar',
                 'uraian' => 'Hasil laboratorium yang dijanjikan selesai dalam dua jam baru bisa diambil setelah empat jam, sehingga jadwal kontrol ke dokter tertunda.',
                 'solusi' => 'Kami telah mengevaluasi alur pemeriksaan dan menambah petugas pengantar hasil. Pasien kini mendapat perkiraan waktu hasil saat pengambilan sampel.'],
                ['judul' => 'Proses obat dan berkas pulang rawat inap sangat lama',
                 'uraian' => 'Keluarga menunggu lebih dari lima jam setelah dokter mengizinkan pulang karena obat dan berkas administrasi belum siap.',
                 'solusi' => 'Kami memperbaiki koordinasi antara ruangan, farmasi, dan kasir agar obat serta berkas pulang disiapkan sejak dokter menyetujui kepulangan pasien.'],
                ['judul' => 'Pasien dioper-oper antar loket di {lokasi}',
                 'uraian' => 'Saya diminta bolak-balik ke tiga loket berbeda hanya untuk mengurus surat kontrol karena arahan petugas berbeda-beda.',
                 'solusi' => 'Kami telah menyamakan informasi alur pelayanan kepada seluruh petugas dan menempatkan petugas penunjuk arah di area pendaftaran.'],
                ['judul' => 'Penanganan pasien di {lokasi} kurang cepat',
                 'uraian' => 'Keluarga kami sudah menunggu cukup lama sementara kondisi pasien semakin lemah, dan petugas belum juga memeriksa.',
                 'solusi' => 'Kami telah mengingatkan petugas untuk menilai pasien sesuai tingkat kegawatan dan mengevaluasi pembagian jaga pada jam sibuk.'],
            ],

            // Etika Petugas
            'EP' => [
                ['judul' => 'Petugas di {lokasi} kurang ramah',
                 'uraian' => 'Saat bertanya tentang persyaratan berkas, petugas menjawab dengan nada tinggi dan terkesan terburu-buru sehingga kami sungkan bertanya lagi.',
                 'solusi' => 'Kami mohon maaf. Petugas yang bersangkutan telah dibina dan seluruh petugas diingatkan kembali untuk menerapkan budaya senyum, salam, sapa, sopan, dan santun.'],
                ['judul' => 'Perawat tidak menjelaskan tindakan kepada pasien',
                 'uraian' => 'Perawat melakukan tindakan tanpa menjelaskan tujuan dan prosedurnya terlebih dahulu sehingga pasien menjadi cemas.',
                 'solusi' => 'Kami telah mengingatkan seluruh perawat untuk menjelaskan tindakan dan meminta persetujuan pasien sebelum melakukannya.'],
                ['judul' => 'Petugas sibuk menggunakan ponsel saat melayani',
                 'uraian' => 'Ketika kami menanyakan sesuatu, petugas tetap memegang ponselnya dan menjawab sambil lalu.',
                 'solusi' => 'Petugas telah ditegur dan diingatkan untuk fokus saat melayani pasien. Penggunaan ponsel pribadi saat jam pelayanan kami batasi.'],
                ['judul' => 'Bahasa petugas kurang sopan kepada keluarga pasien',
                 'uraian' => 'Kata-kata petugas terdengar menyinggung ketika keluarga menanyakan kondisi pasien yang belum membaik.',
                 'solusi' => 'Kami telah memanggil petugas terkait dan memberikan pembinaan komunikasi efektif kepada petugas di unit tersebut.'],
                ['judul' => 'Pelayanan pasien BPJS dibedakan di {lokasi}',
                 'uraian' => 'Kami merasa dilayani berbeda dibanding pasien umum, terutama soal urutan dipanggil dan sikap petugas.',
                 'solusi' => 'Kami menegaskan bahwa seluruh pasien dilayani sama tanpa membedakan jenis penjaminan. Urutan pelayanan mengikuti nomor antrean.'],
            ],

            // Informasi Layanan
            'IL' => [
                ['judul' => 'Jadwal praktik dokter di {lokasi} tidak jelas',
                 'uraian' => 'Jadwal di papan pengumuman berbeda dengan informasi yang kami terima lewat telepon, sehingga kami datang saat dokter tidak praktik.',
                 'solusi' => 'Jadwal praktik dokter telah diperbarui di papan informasi dan kanal resmi rumah sakit. Perubahan jadwal akan diumumkan lebih awal.'],
                ['judul' => 'Alur rujukan BPJS tidak dijelaskan',
                 'uraian' => 'Kami tidak mendapat penjelasan tentang syarat rujukan dan masa berlakunya, sehingga harus kembali ke puskesmas untuk mengurus ulang.',
                 'solusi' => 'Kami menambahkan leaflet dan petugas informasi di loket BPJS yang menjelaskan syarat rujukan, masa berlaku, dan alur kontrol.'],
                ['judul' => 'Petunjuk arah ke {lokasi} kurang jelas',
                 'uraian' => 'Kami cukup lama berputar-putar mencari lokasi karena tidak ada petunjuk arah yang mudah dilihat dari pintu masuk.',
                 'solusi' => 'Kami telah memasang tambahan papan petunjuk arah dan menempatkan petugas informasi di area lobi.'],
                ['judul' => 'Perkiraan biaya rawat inap tidak diberikan',
                 'uraian' => 'Sebelum dirawat kami tidak mendapat gambaran biaya yang akan ditanggung sehingga kaget saat menerima rincian.',
                 'solusi' => 'Kami meminta petugas administrasi menyampaikan perkiraan biaya dan hak penjaminan kepada keluarga pasien saat pasien masuk ruang rawat.'],
                ['judul' => 'Pendaftaran online sulit digunakan',
                 'uraian' => 'Saya mencoba mendaftar lewat aplikasi tetapi nomor antrean tidak muncul dan tidak ada nomor yang bisa dihubungi untuk bertanya.',
                 'solusi' => 'Kendala telah kami teruskan ke tim IT. Kami juga menyediakan nomor layanan informasi pendaftaran yang dapat dihubungi pada jam kerja.'],
            ],

            // Sarana Prasarana
            'SP' => [
                ['judul' => 'AC di {lokasi} tidak dingin',
                 'uraian' => 'Ruang tunggu terasa sangat panas dan pengap, terutama saat ramai. Beberapa pasien sampai harus keluar ruangan untuk mencari udara segar.',
                 'solusi' => 'Tim IPSRS telah memeriksa dan memperbaiki pendingin ruangan. Kami juga menjadwalkan perawatan berkala unit pendingin.'],
                ['judul' => 'Lift sering rusak',
                 'uraian' => 'Lift menuju lantai atas beberapa kali tidak berfungsi sehingga keluarga harus membawa pasien lewat tangga.',
                 'solusi' => 'Lift telah diperbaiki teknisi dan dijadwalkan pemeliharaan rutin. Saat lift tidak berfungsi, petugas disiapkan untuk membantu pasien.'],
                ['judul' => 'Toilet di {lokasi} rusak',
                 'uraian' => 'Pintu toilet tidak bisa dikunci dan keran air tidak mengalir sehingga tidak nyaman digunakan pasien maupun keluarga.',
                 'solusi' => 'Kerusakan pintu dan keran telah diperbaiki. Pemeriksaan kondisi toilet kami masukkan dalam ronde harian.'],
                ['judul' => 'Kursi ruang tunggu di {lokasi} kurang',
                 'uraian' => 'Jumlah kursi tidak mencukupi saat ramai sehingga banyak pasien lansia harus berdiri atau duduk di lantai.',
                 'solusi' => 'Kami telah menambah kursi ruang tunggu dan menata ulang posisinya agar jalur pasien tetap lega.'],
                ['judul' => 'Lampu koridor menuju {lokasi} mati',
                 'uraian' => 'Koridor terasa gelap pada malam hari, cukup membahayakan terutama bagi pasien lansia yang berjalan sendiri.',
                 'solusi' => 'Lampu yang mati telah diganti, dan pemeriksaan penerangan koridor kami tambahkan pada pemeliharaan rutin.'],
                ['judul' => 'Air bersih di {lokasi} sering mati',
                 'uraian' => 'Air di kamar mandi sering tidak mengalir pada pagi hari sehingga keluarga harus membawa air dari luar.',
                 'solusi' => 'Tim teknis telah memeriksa pompa dan saluran air serta memperbaikinya. Aliran air di ruangan kami pantau secara berkala.'],
            ],

            // Keamanan
            'KM' => [
                ['judul' => 'Kehilangan helm di area parkir',
                 'uraian' => 'Helm yang saya tinggalkan di motor hilang saat mengantar keluarga berobat. Petugas parkir tidak berada di tempat saat saya kembali.',
                 'solusi' => 'Kami telah memeriksa rekaman CCTV bersama petugas keamanan dan menambah pengawasan di area parkir. Pengunjung kami imbau tidak meninggalkan barang berharga di kendaraan.'],
                ['judul' => 'Kendaraan parkir sembarangan menutup akses {lokasi}',
                 'uraian' => 'Beberapa kendaraan parkir di depan akses masuk sehingga ambulans dan kursi roda sulit lewat.',
                 'solusi' => 'Petugas keamanan telah menertibkan area tersebut dan memasang rambu larangan parkir.'],
                ['judul' => 'Jam besuk di {lokasi} tidak dijaga',
                 'uraian' => 'Pengunjung dalam jumlah banyak keluar masuk ruangan di luar jam besuk sehingga mengganggu istirahat pasien.',
                 'solusi' => 'Kami menambah petugas keamanan di ruang rawat dan memperketat pemeriksaan kartu penunggu serta jam besuk.'],
                ['judul' => 'Orang tidak dikenal berkeliaran di sekitar {lokasi}',
                 'uraian' => 'Pada malam hari ada beberapa orang yang tampak mencurigakan di sekitar ruangan sehingga kami merasa tidak aman.',
                 'solusi' => 'Patroli petugas keamanan pada malam hari telah ditingkatkan dan kami menambah titik pengawasan CCTV.'],
            ],

            // Kebersihan dan Kerapian
            'KK' => [
                ['judul' => 'Toilet di {lokasi} kotor dan berbau',
                 'uraian' => 'Toilet terlihat kotor dan berbau menyengat sejak pagi, dan tidak tersedia sabun maupun tisu.',
                 'solusi' => 'Petugas kebersihan telah membersihkan toilet dan jadwal pembersihan di unit tersebut ditambah. Perlengkapan kebersihan kami pastikan selalu tersedia.'],
                ['judul' => 'Sampah menumpuk di sekitar {lokasi}',
                 'uraian' => 'Tempat sampah penuh dan belum diangkut hingga sore hari sehingga baunya mengganggu dan mengundang lalat.',
                 'solusi' => 'Jadwal pengangkutan sampah telah disesuaikan dan jumlah tempat sampah ditambah di area tersebut.'],
                ['judul' => 'Lantai licin dan basah di {lokasi}',
                 'uraian' => 'Lantai basah tanpa tanda peringatan, dan hampir ada pasien yang terpeleset.',
                 'solusi' => 'Petugas kebersihan telah diinstruksikan memasang tanda lantai basah dan segera mengeringkan lantai setelah dipel.'],
                ['judul' => 'Seprai tempat tidur pasien kurang bersih',
                 'uraian' => 'Seprai yang diberikan terlihat bernoda dan berbau, dan baru diganti setelah kami meminta berkali-kali.',
                 'solusi' => 'Kami meminta petugas ruangan memeriksa kebersihan linen setiap pergantian shift dan menambah stok linen bersih.'],
                ['judul' => 'Ditemukan kecoa di ruang {lokasi}',
                 'uraian' => 'Kami melihat kecoa beberapa kali, termasuk di dekat tempat penyimpanan makanan pasien.',
                 'solusi' => 'Kami telah melakukan pengendalian hama di ruangan tersebut dan menjadwalkannya secara berkala.'],
            ],

            // Biaya
            'BY' => [
                ['judul' => 'Rincian tagihan tidak dijelaskan',
                 'uraian' => 'Saat menerima tagihan kami tidak diberi penjelasan rinci tentang komponen biaya sehingga bingung dengan jumlah yang harus dibayar.',
                 'solusi' => 'Kami telah menjelaskan rincian tagihan kepada pelapor dan meminta petugas kasir memberikan penjelasan komponen biaya setiap kali tagihan diserahkan.'],
                ['judul' => 'Diminta membeli obat di luar rumah sakit',
                 'uraian' => 'Sebagai pasien BPJS kami diminta membeli sebagian obat di apotek luar tanpa penjelasan yang jelas.',
                 'solusi' => 'Setelah ditelusuri, obat tersebut sedang kosong di gudang. Pengadaan sudah kami atur dan petugas diminta memberi penjelasan serta surat keterangan bila obat harus dibeli di luar.'],
                ['judul' => 'Uang muka rawat inap dirasa memberatkan',
                 'uraian' => 'Keluarga diminta membayar uang muka cukup besar saat masuk ruang rawat, padahal pasien terdaftar sebagai peserta BPJS.',
                 'solusi' => 'Kami telah meluruskan informasi dan mengingatkan petugas bahwa pasien peserta JKN aktif tidak dikenakan uang muka sesuai ketentuan.'],
                ['judul' => 'Selisih biaya naik kelas rawat tidak jelas',
                 'uraian' => 'Kami memilih naik kelas perawatan tetapi tidak mendapat penjelasan perhitungan selisih biayanya sebelum pasien pulang.',
                 'solusi' => 'Petugas administrasi telah menjelaskan perhitungan selisih biaya. Penjelasan serupa kami minta diberikan sebelum pasien dipindahkan ke kelas yang dipilih.'],
                ['judul' => 'Tarif ambulans tidak diinformasikan di awal',
                 'uraian' => 'Tarif baru kami ketahui setelah ambulans tiba di tujuan sehingga kami kesulitan menyiapkan biayanya.',
                 'solusi' => 'Kami meminta petugas menyampaikan tarif sebelum ambulans diberangkatkan dan memasang daftar tarif di loket permintaan ambulans.'],
            ],

            // Umum (saran, usulan, apresiasi)
            'UM' => [
                ['judul' => 'Saran penambahan jam pelayanan poli sore',
                 'uraian' => 'Banyak pasien yang bekerja hanya bisa berobat sore hari. Mohon dipertimbangkan membuka pelayanan poli pada sore hari untuk beberapa poli.',
                 'solusi' => 'Terima kasih atas sarannya. Usulan ini sudah kami sampaikan kepada manajemen untuk dikaji dari sisi ketersediaan dokter dan kebutuhan pasien.'],
                ['judul' => 'Apresiasi pelayanan di {lokasi}',
                 'uraian' => 'Kami ingin menyampaikan terima kasih atas pelayanan petugas yang ramah dan sabar membantu keluarga kami selama dirawat.',
                 'solusi' => 'Terima kasih atas apresiasinya. Ucapan Anda sudah kami sampaikan kepada petugas yang bersangkutan sebagai penyemangat untuk terus meningkatkan pelayanan.'],
                ['judul' => 'Usulan tempat makan dan musala di dekat {lokasi}',
                 'uraian' => 'Penunggu pasien kesulitan mencari tempat makan dan beribadah di dekat ruangan. Mohon disediakan fasilitas yang lebih dekat.',
                 'solusi' => 'Terima kasih atas usulannya. Kami catat sebagai bahan perencanaan penataan fasilitas pendukung bagi penunggu pasien.'],
                ['judul' => 'Saran layanan informasi lewat WhatsApp',
                 'uraian' => 'Akan lebih mudah bila informasi jadwal dokter dan antrean dapat dilihat lewat WhatsApp tanpa harus datang langsung ke rumah sakit.',
                 'solusi' => 'Terima kasih atas sarannya. Usulan ini kami teruskan kepada tim pengembangan layanan informasi rumah sakit.'],
            ],
        ];
    }
}
