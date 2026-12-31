<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaAduan;
use App\Enums\PrioritasAduan;
use App\Http\Controllers\Controller;
use App\Models\Aduan;
use App\Models\Kategori;
use App\Models\Unit;
use App\Support\KetepatanWaktu;
use App\Support\PeriodeFilter;
use App\Support\XlsxExport;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Semua halaman Rekap & Laporan. Angka dihitung langsung dari tabel `aduan`.
 * Filter yang didukung di semua halaman:
 *   ?dari=2025-03-01&sampai=2026-11-15  (rentang tanggal; bawaan: 1 Januari - 31 Desember tahun berjalan)
 *   ?unit_id=5           (opsional - kunci ke satu unit/poli; kosong = semua unit)
 *   ?q=kata              (pencarian)
 *   ?export=csv          (unduh Excel .xlsx; nilai "csv" dipertahankan agar tautan lama tetap jalan)
 */
class RekapController extends Controller
{
    private const STATUS = ['diproses', 'dikoordinasikan', 'selesai'];

    private const MEDIA_WARNA = [
        'portal'      => '#0f2e5a',
        'whatsapp'    => '#25d366',
        'email'       => '#3b82f6',
        'kotak_saran' => '#f59e0b',
    ];

    private const MEDIA_IKON = [
        'portal'      => 'computer',
        'whatsapp'    => 'chat',
        'email'       => 'email',
        'kotak_saran' => 'inbox',
    ];

    // ─────────────────────────────────────────────────────────
    //  Halaman
    // ─────────────────────────────────────────────────────────

    public function hub(Request $request)
    {
        return view('admin.rekap.hub', $this->umum($request));
    }

    public function data(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);
        $dasar = fn () => $this->dasar($u['dari'], $u['sampai'], $u['unitId']);

        $perStatus = $dasar()
            ->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');

        [$grafikJudul, $grafik] = $this->grafikWaktu($dasar(), $u['dari'], $u['sampai']);

        $tabel = $dasar()->with(['kategori', 'lokasi', 'unit'])
            ->when($q !== '', fn (Builder $x) => $this->cariTiket($x, $q))
            ->latest('dibuat_pada')->latest('id');

        if ($this->ekspor($request)) {
            return $this->csvTiket("rekap-data-aduan-{$u['dari']}-sd-{$u['sampai']}.xlsx", $tabel, $u, 'Rekap Data Aduan');
        }

        return view('admin.rekap.data', $u + [
            'q'         => $q,
            'total'     => (int) $perStatus->sum(),
            'perStatus' => [
                'diproses'        => (int) ($perStatus['diproses'] ?? 0),
                'dikoordinasikan' => (int) ($perStatus['dikoordinasikan'] ?? 0),
                'selesai'         => (int) ($perStatus['selesai'] ?? 0),
            ],
            'grafikJudul' => $grafikJudul,
            'grafik'      => $grafik,
            'tiket'     => (clone $tabel)->paginate(15)->withQueryString(),
            'jumlahSemua' => (int) $perStatus->sum(),
        ]);
    }

    /**
     * Data grafik batang: per bulan, atau per tahun bila rentangnya lebih dari 24 bulan.
     *
     * @return array{0: string, 1: array<int, array{label: string, nilai: int}>}
     */
    private function grafikWaktu(Builder $query, string $dari, string $sampai): array
    {
        [$awal, $akhir] = $this->periode($dari, $sampai);
        $awal->startOfMonth();

        $perTahun = ($akhir->year - $awal->year) * 12 + $akhir->month - $awal->month >= 24;
        $bedaTahun = $awal->year !== $akhir->year;

        $db = $query->selectRaw('YEAR(dibuat_pada) AS t, MONTH(dibuat_pada) AS b, COUNT(*) AS jumlah')
            ->groupBy('t', 'b')->get()
            ->groupBy(fn ($r) => $perTahun ? (string) $r->t : $r->t . '-' . (int) $r->b)
            ->map(fn ($g) => (int) $g->sum('jumlah'));

        $data = [];
        if ($perTahun) {
            for ($t = $awal->year; $t <= $akhir->year; $t++) {
                $data[] = ['label' => (string) $t, 'nilai' => $db[(string) $t] ?? 0];
            }
        } else {
            for ($c = $awal->copy(); $c <= $akhir; $c->addMonthNoOverflow()) {
                $data[] = [
                    'label' => mb_substr(PeriodeFilter::BULAN[$c->month], 0, 3) . ($bedaTahun ? ' ' . $c->format('y') : ''),
                    'nilai' => $db[$c->year . '-' . $c->month] ?? 0,
                ];
            }
        }

        return [$perTahun ? 'Aduan per Tahun' : 'Aduan per Bulan', $data];
    }

    public function kategori(Request $request)
    {
        $u          = $this->umum($request);
        $q          = $this->kataCari($request);
        $kategoriId = $this->kategoriId($request);

        // Halaman ini dikelompokkan per kategori, jadi filternya kategori (bukan unit).
        // $totalAduan tetap dihitung dari SEMUA kategori supaya kolom % Total tidak berubah saat memilih satu kategori.
        $totalAduan = $this->dasar($u['dari'], $u['sampai'])->count();
        $baris = $this->hitungPerGrup(Kategori::query(), $u, $q, $totalAduan, 'aduan', $kategoriId);

        if ($this->ekspor($request)) {
            return XlsxExport::unduh("rekap-kategori-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Kategori', 'Total', 'Diterima', 'Dikoordinasikan', 'Selesai', '% Total'],
                $baris->map(fn ($r) => [$r->nama, $r->total, $r->diproses, $r->dikoordinasikan, $r->selesai, $r->pct . '%']), $this->kop('Rekap Kategori Aduan', $u));
        }

        return view('admin.rekap.kategori', $u + [
            'q'              => $q,
            'baris'          => $baris,
            'totalAduan'     => $totalAduan,
            'jumlahKategori' => Kategori::count(),
            'tertinggi'      => (int) ($baris->max('total') ?? 0),
            'kategoriId'     => $kategoriId,
            'daftarKategori' => Kategori::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function lokasi(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);

        $totalAduan = $this->dasar($u['dari'], $u['sampai'], $u['unitId'])->count();
        // Lokasi kejadian sekarang dari tabel unit (98 unit/poli), lewat relasi aduanLokasi
        // (aduan.lokasi_id), beda dari relasi aduan() yang dipakai untuk unit penanganan.
        $baris = $this->hitungPerGrup(Unit::query(), $u, $q, $totalAduan, 'aduanLokasi');

        if ($this->ekspor($request)) {
            return XlsxExport::unduh("rekap-lokasi-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Lokasi', 'Total', 'Diterima', 'Dikoordinasikan', 'Selesai', '% Total'],
                $baris->map(fn ($r) => [$r->nama, $r->total, $r->diproses, $r->dikoordinasikan, $r->selesai, $r->pct . '%']), $this->kop('Rekap Lokasi / Ruangan', $u));
        }

        $tertinggi = $baris->first();

        return view('admin.rekap.lokasi', $u + [
            'q'               => $q,
            'baris'           => $baris,
            'totalAduan'      => $totalAduan,
            'jumlahLokasi'    => Unit::count(),
            'namaTertinggi'   => ($tertinggi && $tertinggi->total > 0) ? $tertinggi->nama : null,
            'jumlahTertinggi' => (int) ($tertinggi->total ?? 0),
            'belumSelesai'    => $this->dasar($u['dari'], $u['sampai'], $u['unitId'])
                ->where('status', '!=', 'selesai')->count(),
        ]);
    }

    public function media(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);

        $db = $this->dasar($u['dari'], $u['sampai'], $u['unitId'])
            ->selectRaw("media, COUNT(*) AS total, SUM(status = 'selesai') AS selesai")
            ->groupBy('media')->get()->keyBy('media');

        $totalAduan = (int) $db->sum('total');

        $semua = collect(MediaAduan::cases())->map(function (MediaAduan $m) use ($db, $totalAduan) {
            $total = (int) ($db[$m->value]->total ?? 0);

            return (object) [
                'kode'    => $m->value,
                'nama'    => $m->label(),
                'warna'   => self::MEDIA_WARNA[$m->value],
                'ikon'    => self::MEDIA_IKON[$m->value],
                'total'   => $total,
                'selesai' => (int) ($db[$m->value]->selesai ?? 0),
                'pct'     => $totalAduan ? (int) round($total / $totalAduan * 100) : 0,
            ];
        });

        $baris = $q === ''
            ? $semua
            : $semua->filter(fn ($r) => str_contains(mb_strtolower($r->nama), mb_strtolower($q)))->values();

        if ($this->ekspor($request)) {
            return XlsxExport::unduh("rekap-media-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Saluran', 'Total', 'Selesai', '% Total'],
                $baris->map(fn ($r) => [$r->nama, $r->total, $r->selesai, $r->pct . '%']), $this->kop('Rekap Media / Sarana', $u));
        }

        return view('admin.rekap.media', $u + [
            'q'          => $q,
            'baris'      => $baris,
            'semua'      => $semua,
            'totalAduan' => $totalAduan,
        ]);
    }

    /**
     * Rekap penilaian pelayanan (bintang 1-5) dari pelapor.
     * Kartu & sebaran mengikuti semua filter (termasuk unit); tabel per unit membandingkan
     * SEMUA unit, jadi filter unit_id sengaja tidak diterapkan di tabel itu (sama seperti grading).
     */
    public function rating(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);

        $sebaranDb = $this->dasar($u['dari'], $u['sampai'], $u['unitId'])
            ->whereNotNull('rating')
            ->selectRaw('rating, COUNT(*) AS jumlah')->groupBy('rating')->pluck('jumlah', 'rating');

        $totalUlasan = (int) $sebaranDb->sum();
        $jumlahBintang = 0;
        foreach ($sebaranDb as $bintang => $jml) {
            $jumlahBintang += (int) $bintang * (int) $jml;
        }
        $rata = $totalUlasan ? round($jumlahBintang / $totalUlasan, 2) : null;

        $sebaran = collect([5, 4, 3, 2, 1])->map(fn (int $n) => (object) [
            'nilai'  => $n,
            'label'  => Aduan::RATING_LABEL[$n],
            'jumlah' => (int) ($sebaranDb[$n] ?? 0),
            'pct'    => $totalUlasan ? (int) round(($sebaranDb[$n] ?? 0) / $totalUlasan * 100) : 0,
        ]);

        $puas = (int) ($sebaranDb[5] ?? 0) + (int) ($sebaranDb[4] ?? 0);
        $persenPuas = $totalUlasan ? (int) round($puas / $totalUlasan * 100) : 0;

        $semua = $this->hitungRatingUnit($u['dari'], $u['sampai']);
        $baris = $q === ''
            ? $semua
            : $semua->filter(fn ($r) => str_contains(mb_strtolower($r->nama), mb_strtolower($q)))->values();

        if ($this->ekspor($request)) {
            return XlsxExport::unduh("rekap-rating-unit-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Unit', 'Jumlah Ulasan', 'Rata-rata (dari 5)', 'Sangat Puas (5)', 'Puas (4)', 'Cukup Puas (3)', 'Kurang Puas (2)', 'Tidak Puas (1)'],
                $baris->map(fn ($r) => [$r->nama, $r->total, $r->rata, $r->per[5], $r->per[4], $r->per[3], $r->per[2], $r->per[1]]), $this->kop('Rekap Rating Pelayanan per Unit', $u));
        }

        return view('admin.rekap.rating', $u + [
            'q'           => $q,
            'baris'       => $baris,
            'semua'       => $semua,
            'sebaran'     => $sebaran,
            'totalUlasan' => $totalUlasan,
            'rata'        => $rata,
            'persenPuas'  => $persenPuas,
            'totalAduan'  => $this->dasar($u['dari'], $u['sampai'], $u['unitId'])->count(),
        ]);
    }

    public function grading(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);

        $semua = $this->hitungGradingUnit($u['dari'], $u['sampai'], $u['unitId']);
        $baris = $q === ''
            ? $semua
            : $semua->filter(fn ($r) => str_contains(mb_strtolower($r->nama), mb_strtolower($q)))->values();

        if ($this->ekspor($request)) {
            return XlsxExport::unduh("rekap-grading-unit-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Unit', 'Total Aduan', 'Merah (1x24 Jam)', 'Kuning (3 Hari Kerja)', 'Hijau (7 Hari Kerja)', 'Belum Digrading', 'Tepat Waktu', 'Terlambat', '% Tepat Waktu'],
                $baris->map(fn ($r) => [$r->nama, $r->total, $r->merah, $r->kuning, $r->hijau, $r->kosong, $r->tepat, $r->terlambat, $r->persen === null ? '-' : $r->persen . '%']), $this->kop('Rekap Grading Unit', $u));
        }

        return view('admin.rekap.grading', $u + [
            'q'      => $q,
            'baris'  => $baris,
            'semua'  => $semua,
            'jumlah' => [
                'merah'  => $baris->sum('merah'),
                'kuning' => $baris->sum('kuning'),
                'hijau'  => $baris->sum('hijau'),
                'kosong' => $baris->sum('kosong'),
            ],
        ]);
    }

    public function kesimpulan(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);
        $dasar = fn () => $this->dasar($u['dari'], $u['sampai'], $u['unitId']);

        $perStatus = $dasar()
            ->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $tabel = $dasar()->with(['kategori', 'lokasi', 'unit'])
            ->when($q !== '', fn (Builder $x) => $this->cariTiket($x, $q))
            ->latest('dibuat_pada')->latest('id');

        // Halaman awal berisi card; tiap card membuka halaman tabelnya sendiri.
        $bagian = in_array($request->query('bagian'), ['semua', 'ketepatan'], true) ? $request->query('bagian') : null; // null = halaman pilihan card

        if ($bagian === 'ketepatan' && $this->ekspor($request)) {
            return XlsxExport::unduh("ketepatan-waktu-{$u['dari']}-sd-{$u['sampai']}.xlsx",
                ['Unit', 'Total', 'Tepat Waktu', 'Terlambat', 'Dalam Batas', 'Belum Digrading', '% Tepat Waktu'],
                KetepatanWaktu::perUnit($tabel->get())->map(fn ($r) => [$r->nama, $r->total, $r->tepat, $r->terlambat, $r->berjalan, $r->belum, $r->persen === null ? '-' : $r->persen . '%']),
                $this->kop('Ketepatan Waktu Penanganan Aduan', $u));
        }

        if ($this->ekspor($request)) {
            return $this->csvTiket("rekap-kesimpulan-{$u['dari']}-sd-{$u['sampai']}.xlsx", $tabel, $u, 'Kesimpulan', true);
        }

        return view('admin.rekap.kesimpulan', $u + [
            'bagian'    => $bagian,
            'semuaAduan' => (clone $tabel)->get(),
            'waktu'     => KetepatanWaktu::jumlah($dasar()->get()),
            'q'         => $q,
            'total'     => (int) $perStatus->sum(),
            'perStatus' => [
                'diproses'        => (int) ($perStatus['diproses'] ?? 0),
                'dikoordinasikan' => (int) ($perStatus['dikoordinasikan'] ?? 0),
                'selesai'         => (int) ($perStatus['selesai'] ?? 0),
            ],
            'tiket'     => (clone $tabel)->paginate(15)->withQueryString(),
            'semuaAduan' => (clone $tabel)->get(),
        ]);
    }

    public function berkas(Request $request)
    {
        $u = $this->umum($request);
        $q = $this->kataCari($request);

        $daftar = [
            ['nama' => 'Rekap Data Aduan',        'ket' => 'Seluruh tiket beserta status dan prioritas', 'rute' => 'admin.recap.data'],
            ['nama' => 'Rekap Kategori Aduan',    'ket' => 'Jumlah aduan per kategori pelayanan',        'rute' => 'admin.recap.category'],
            ['nama' => 'Rekap Lokasi / Ruangan',  'ket' => 'Jumlah aduan per lokasi kejadian',           'rute' => 'admin.recap.room'],
            ['nama' => 'Grading Unit',            'ket' => 'Penilaian kinerja setiap unit pelayanan',    'rute' => 'admin.recap.grading'],
            ['nama' => 'Rating Pelayanan',        'ket' => 'Penilaian bintang dari pelapor per unit',    'rute' => 'admin.recap.rating'],
            ['nama' => 'Kesimpulan',               'ket' => 'Total per status dan daftar tiket lengkap beserta waktu selesai', 'rute' => 'admin.recap.conclusion'],
        ];

        if ($q !== '') {
            $daftar = array_values(array_filter($daftar, fn ($d) => str_contains(mb_strtolower($d['nama']), mb_strtolower($q))));
        }

        return view('admin.rekap.berkas', $u + ['q' => $q, 'daftar' => $daftar]);
    }

    /** Isi jendela "Detail" (daftar tiket) — dimuat lewat fetch dari halaman rekap. */
    public function detail(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);
        $unitId  = $this->unitId($request);
        $by      = (string) $request->query('by', 'semua');
        $nilai   = (string) $request->query('nilai', '');

        $q = $this->dasar($dari, $sampai, $unitId)->with('kategori');

        switch ($by) {
            case 'semua':
                break;
            case 'belum':
                $q->where('status', '!=', 'selesai');
                break;
            case 'waktu':
                abort_unless(in_array($nilai, ['tepat', 'terlambat'], true), 404);
                KetepatanWaktu::saring($q, $nilai);
                break;
            case 'status':
                abort_unless(in_array($nilai, self::STATUS, true), 404);
                $q->where('status', $nilai);
                break;
            case 'kategori':
                $q->where('kategori_id', (int) $nilai);
                break;
            case 'lokasi':
                $q->where('lokasi_id', (int) $nilai);
                break;
            case 'media':
                abort_unless(MediaAduan::tryFrom($nilai) !== null, 404);
                $q->where('media', $nilai);
                break;
            case 'unit':
                // nilai 0 = aduan yang belum diteruskan ke unit
                $nilai === '0' ? $q->whereNull('unit_id') : $q->where('unit_id', (int) $nilai);
                break;
            case 'rating':
                abort_unless(in_array((int) $nilai, [1, 2, 3, 4, 5], true), 404);
                $q->where('rating', (int) $nilai);
                break;
            case 'ratingunit':
                // nilai 0 = aduan yang belum diteruskan ke unit
                $q->whereNotNull('rating');
                $nilai === '0' ? $q->whereNull('unit_id') : $q->where('unit_id', (int) $nilai);
                break;
            default:
                abort(404);
        }

        $jumlah = (clone $q)->count();
        $rows   = $q->latest('dibuat_pada')->latest('id')->limit(200)->get();

        return response()->json([
            'jumlah' => $jumlah,
            'html'   => view('admin.rekap._detail', [
                'rows'         => $rows,
                'jumlah'       => $jumlah,
                'tampilRating' => in_array($by, ['rating', 'ratingunit'], true),
            ])->render(),
        ]);
    }

    // ─────────────────────────────────────────────────────────
    //  Bantuan - filter tahun / bulan / tanggal / unit
    // ─────────────────────────────────────────────────────────

    /**
     * Rentang tanggal aktif (Y-m-d). Bawaan: tahun berjalan penuh.
     * Hanya "dari" diisi = sampai hari ini; hanya "sampai" diisi = dari 1 Januari tahun itu;
     * urutan terbalik ditukar otomatis.
     *
     * @return array{0: string, 1: string}
     */
    private function rentang(Request $request): array
    {
        $baca = function (string $nama) use ($request): ?string {
            $t = (string) $request->query($nama, '');

            return preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/', $t, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $t : null;
        };

        $dari   = $baca('dari');
        $sampai = $baca('sampai');

        if ($dari === null && $sampai === null) {
            return [now()->startOfYear()->format('Y-m-d'), now()->endOfYear()->format('Y-m-d')];
        }

        $sampai ??= max($dari, now()->format('Y-m-d'));
        $dari ??= substr($sampai, 0, 4) . '-01-01';

        return $dari <= $sampai ? [$dari, $sampai] : [$sampai, $dari];
    }

    /** Unit/Poli aktif (id) atau null jika "Semua Unit". */
    private function unitId(Request $request): ?int
    {
        $u = $request->query('unit_id');

        return $u !== null && $u !== '' ? (int) $u : null;
    }

    private function kategoriId(Request $request): ?int
    {
        $k = $request->query('kategori_id');

        return $k !== null && $k !== '' ? (int) $k : null;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periode(string $dari, string $sampai): array
    {
        return [Carbon::parse($dari)->startOfDay(), Carbon::parse($sampai)->endOfDay()];
    }

    /** Query dasar dengan SEMUA filter (periode + unit) sudah diterapkan. */
    private function dasar(string $dari, string $sampai, ?int $unitId = null): Builder
    {
        return Aduan::query()
            ->whereBetween('dibuat_pada', $this->periode($dari, $sampai))
            ->when($unitId !== null, fn (Builder $q) => $q->where('unit_id', $unitId));
    }

    /**
     * @return array{dari:string, sampai:string, periode:string, unitId:?int,
     *               daftarUnit:\Illuminate\Support\Collection}
     */
    private function umum(Request $request): array
    {
        [$dari, $sampai] = $this->rentang($request);

        return [
            'dari'       => $dari,
            'sampai'     => $sampai,
            'periode'    => PeriodeFilter::labelRentang($dari, $sampai),
            'unitId'     => $this->unitId($request),
            'daftarUnit' => Unit::orderBy('nama')->get(['id', 'nama']),
        ];
    }

    /**
     * Data kop surat untuk unduhan Excel: judul, keterangan (periode, unit, waktu cetak, pencetak) dan
     * penandatangan. Isinya sama dengan kop yang tampil di cetakan PDF (components/admin/kop-cetak).
     *
     * @param  array<string, mixed>  $u  hasil umum()
     * @return array{judul:string, keterangan:string, oleh:string, tanggal:string}
     */
    private function kop(string $judul, array $u): array
    {
        $unit = 'Semua Unit';
        if (! empty($u['unitId'])) {
            $unit = collect($u['daftarUnit'])->firstWhere('id', (int) $u['unitId'])->nama ?? $unit;
        }

        $sekarang = now()->locale('id');
        $oleh     = (string) (auth()->user()->name ?? '');

        return [
            'judul'      => $judul,
            'keterangan' => "Periode: {$u['periode']} · Unit: {$unit} · Dicetak: " . $sekarang->translatedFormat('j F Y, H.i') . ' oleh ' . $oleh,
            'oleh'       => $oleh,
            'tanggal'    => $sekarang->translatedFormat('j F Y'),
        ];
    }

    private function kataCari(Request $request): string
    {
        return trim((string) $request->query('q', ''));
    }

    private function ekspor(Request $request): bool
    {
        return $request->query('export') === 'csv';
    }

    private function cariTiket(Builder $x, string $q): Builder
    {
        return $x->where(function ($w) use ($q) {
            $w->where('nomor_tiket', 'like', "%{$q}%")
              ->orWhere('nama_pelapor', 'like', "%{$q}%")
              ->orWhere('judul', 'like', "%{$q}%");
        });
    }

    /**
     * Hitung aduan per Kategori / Unit-Lokasi (semua baris master tetap tampil, walau 0).
     * $relasi: nama relasi yang dipakai untuk withCount — 'aduan' (default, dipakai Kategori
     * dan Unit-sebagai-penanganan) atau 'aduanLokasi' (Unit-sebagai-lokasi-kejadian).
     */
    private function hitungPerGrup(Builder $master, array $u, string $q, int $totalAduan, string $relasi = 'aduan', ?int $filterId = null)
    {
        $p = $this->periode($u['dari'], $u['sampai']);
        $unitId = $u['unitId'];

        return $master
            ->when($filterId, fn (Builder $x) => $x->where('id', $filterId))
            ->when($q !== '', fn (Builder $x) => $x->where('nama', 'like', "%{$q}%"))
            ->withCount([
                "{$relasi} as total"           => fn ($x) => $x->whereBetween('dibuat_pada', $p)->when($unitId, fn ($y) => $y->where('unit_id', $unitId)),
                "{$relasi} as diproses"        => fn ($x) => $x->whereBetween('dibuat_pada', $p)->when($unitId, fn ($y) => $y->where('unit_id', $unitId))->where('status', 'diproses'),
                "{$relasi} as dikoordinasikan" => fn ($x) => $x->whereBetween('dibuat_pada', $p)->when($unitId, fn ($y) => $y->where('unit_id', $unitId))->where('status', 'dikoordinasikan'),
                "{$relasi} as selesai"         => fn ($x) => $x->whereBetween('dibuat_pada', $p)->when($unitId, fn ($y) => $y->where('unit_id', $unitId))->where('status', 'selesai'),
            ])
            ->get()
            ->each(fn ($r) => $r->pct = $totalAduan ? (int) round($r->total / $totalAduan * 100) : 0)
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Jumlah aduan per grading (Merah/Kuning/Hijau) di tiap unit.
     * Grading berasal dari kolom `prioritas`, yang diisi Admin saat meneruskan tiket ke unit.
     */
    private function hitungGradingUnit(string $dari, string $sampai, ?int $unitId = null)
    {
        $p = $this->periode($dari, $sampai);

        $data = Aduan::query()->whereBetween('dibuat_pada', $p)
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->selectRaw("unit_id, COUNT(*) AS total, "
                . "SUM(prioritas = '" . PrioritasAduan::Tinggi->value . "') AS merah, "
                . "SUM(prioritas = '" . PrioritasAduan::Sedang->value . "') AS kuning, "
                . "SUM(prioritas = '" . PrioritasAduan::Rendah->value . "') AS hijau, "
                . "SUM(prioritas IS NULL) AS kosong")
            ->groupBy('unit_id')->get();

        $nama = Unit::whereIn('id', $data->pluck('unit_id')->filter())->pluck('nama', 'id');

        $waktu = $this->dasar($dari, $sampai, $unitId)->get()
            ->groupBy(fn (Aduan $a) => (int) $a->unit_id)
            ->map(fn ($grup) => KetepatanWaktu::jumlah($grup));

        return $data->map(fn ($d) => (object) [
            'unit_id' => (int) $d->unit_id,
            'nama'    => $d->unit_id ? ($nama[$d->unit_id] ?? 'Unit #' . $d->unit_id) : 'Belum diteruskan ke unit',
            'tepat'     => $waktu[(int) $d->unit_id]['tepat'] ?? 0,
            'terlambat' => $waktu[(int) $d->unit_id]['terlambat'] ?? 0,
            'persen'    => KetepatanWaktu::persen($waktu[(int) $d->unit_id]),
            'total'   => (int) $d->total,
            'merah'   => (int) $d->merah,
            'kuning'  => (int) $d->kuning,
            'hijau'   => (int) $d->hijau,
            'kosong'  => (int) $d->kosong,
        ])->sortByDesc('total')->values();
    }

    /** Rata-rata dan sebaran bintang per unit. Aduan yang belum diteruskan ke unit ditampilkan sebagai satu baris terpisah. */
    private function hitungRatingUnit(string $dari, string $sampai)
    {
        $data = Aduan::query()
            ->whereBetween('dibuat_pada', $this->periode($dari, $sampai))
            ->whereNotNull('rating')
            ->selectRaw('unit_id, COUNT(*) AS total, AVG(rating) AS rata, '
                . 'SUM(rating = 5) AS r5, SUM(rating = 4) AS r4, SUM(rating = 3) AS r3, SUM(rating = 2) AS r2, SUM(rating = 1) AS r1')
            ->groupBy('unit_id')->get();

        $nama = Unit::whereIn('id', $data->pluck('unit_id')->filter())->pluck('nama', 'id');

        return $data->map(fn ($d) => (object) [
            'unit_id' => $d->unit_id ?? 0,
            'nama'    => $d->unit_id ? ($nama[$d->unit_id] ?? 'Unit #' . $d->unit_id) : 'Belum diteruskan ke unit',
            'total'   => (int) $d->total,
            'rata'    => round((float) $d->rata, 2),
            'per'     => [5 => (int) $d->r5, 4 => (int) $d->r4, 3 => (int) $d->r3, 2 => (int) $d->r2, 1 => (int) $d->r1],
        ])->sortByDesc('rata')->values();
    }

    private function csvTiket(string $namaFile, Builder $tabel, array $u, string $judul, bool $denganWaktu = false)
    {
        $header = ['No. Tiket', 'Pelapor', 'Tanggal', 'Judul', 'Kategori', 'Lokasi', 'Unit', 'Status', 'Grading', 'Batas Waktu', 'Keterangan'];
        if ($denganWaktu) {
            $header[] = 'Waktu Selesai (hari)';
        }

        $isi = function (Aduan $a) use ($denganWaktu) {
            $r = [
                $a->nomor_tiket,
                $a->anonim ? 'Anonim' : $a->nama_pelapor,
                $a->dibuat_pada->locale('id')->translatedFormat('d M Y'),
                $a->judul,
                $a->kategori->nama ?? '-',
                $a->lokasi->nama ?? '-',
                $a->unit->nama ?? '-',
                $a->status->label(),
                $a->prioritas?->label() ?? 'Belum digrading',
                $a->labelBatasWaktu(),
                $a->labelKetepatan(),
            ];
            if ($denganWaktu) {
                $r[] = $a->lamaPenyelesaianHari() ?? '-';
            }

            return $r;
        };

        $semua = $tabel->get();
        $baris = $semua->map($isi)->all();

        return XlsxExport::unduh($namaFile, $header, $baris, $this->kop($judul, $u));
    }
}
