<div class="no-print grid grid-cols-1 lg:grid-cols-2 gap-4" x-data="pratinjauRekap()" @keydown.escape.window="tutup()">
    @foreach ([
        'semua'     => ['Rekap Kesimpulan Semua Aduan',     $total . ' aduan beserta keterangan waktunya'],
        'ketepatan' => ['Ketepatan Waktu Penanganan Aduan', 'Tepat waktu ' . $waktu['tepat'] . ' · Terlambat ' . $waktu['terlambat'] . ' · rincian per unit'],
    ] as $kunci => [$judulKartu, $ket])
        @php $tautan = request()->fullUrlWithQuery(['bagian' => $kunci, 'page' => null]); @endphp
        <div class="kartu-pratinjau">
            <button type="button" class="kartu-foto" @click="perbesar('{{ $kunci }}', $el)"
                    aria-label="Perbesar pratinjau {{ $judulKartu }}">
                @include('admin.rekap._lembar', ['jenis' => $kunci, 'judul' => $judulKartu])
                <span class="material-icons-outlined kartu-kaca" aria-hidden="true">zoom_in</span>
            </button>
            <a href="{{ $tautan }}" class="kartu-teks">
                <span class="block text-base font-bold text-navy">{{ $judulKartu }}</span>
                <span class="block text-sm text-slate-500 mt-1">{{ $ket }}</span>
            </a>

            <template x-teleport="body">
                <div class="zoom-latar no-print" x-show="aktif === '{{ $kunci }}'" x-cloak x-transition.opacity.duration.250ms
                     @click.self="tutup()" role="dialog" aria-modal="true" aria-label="Pratinjau {{ $judulKartu }}">
                    <div class="zoom-kotak" data-zoom="{{ $kunci }}">
                        @include('admin.rekap._lembar', ['jenis' => $kunci, 'judul' => $judulKartu])
                        <div class="zoom-aksi">
                            <button type="button" class="zoom-tutup" @click="tutup()">Tutup</button>
                            <a href="{{ $tautan }}" class="zoom-buka">Buka tabel</a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endforeach
</div>

<style>
    .kartu-pratinjau { display: flex; flex-direction: column; overflow: hidden; background: #fff; border: 2px solid #f1f5f9; border-radius: 1rem; box-shadow: 0 1px 3px rgba(15,46,90,.08); transition: border-color .2s; }
    .kartu-pratinjau:hover, .kartu-pratinjau:focus-within { border-color: #0f2e5a; }
    .kartu-foto { position: relative; display: block; width: 100%; padding: 1.25rem 1.25rem 0; background: #e8eef6; cursor: zoom-in; overflow: hidden; }
    .kartu-foto .lembar { transition: transform .3s ease; transform-origin: center bottom; }
    .kartu-foto:hover .lembar { transform: scale(1.03); }
    .kartu-kaca { position: absolute; right: .75rem; bottom: .75rem; padding: .4rem; border-radius: 999px; background: #0f2e5a; color: #fff; }
    .kartu-teks { display: block; padding: 1rem 1.25rem 1.25rem; }

    .lembar { display: block; container-type: inline-size; aspect-ratio: 297 / 210; overflow: hidden; background: #fff; box-shadow: 0 4px 14px rgba(15,46,90,.18); text-align: left; color: #111; }
    .lembar-isi { display: flex; flex-direction: column; padding: 4cqw; font-size: 1.55cqw; line-height: 1.35; }
    .lembar-kop { display: flex; align-items: center; gap: 2cqw; text-align: center; border-bottom: .5cqw double #000; padding-bottom: 1.2cqw; }
    .lembar-kop img { height: 6.5cqw; width: auto; }
    .lembar-kop > span { flex: 1; display: flex; flex-direction: column; }
    .lembar-kop b { font-size: 2.2cqw; }
    .lembar-judul { text-align: center; text-transform: uppercase; margin-top: 1.5cqw; font-size: 1.8cqw; }
    .lembar-periode { text-align: center; margin-bottom: 1.5cqw; }
    .lembar-tabel { display: block; border-top: 1px solid #94a3b8; border-left: 1px solid #94a3b8; }
    .lembar-baris { display: grid; grid-template-columns: 1.5fr 1.3fr 1fr 1.2fr 1.1fr 1.1fr; }
    .lembar-baris:has(> :nth-child(7)) { grid-template-columns: 2.4fr repeat(6, 1fr); }
    .lembar-baris > span { padding: .6cqw .8cqw; border-right: 1px solid #94a3b8; border-bottom: 1px solid #94a3b8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .lembar-kepala { background: #e2e8f0; font-weight: 700; }
    .lembar-kepala > span { white-space: normal; }
    .lembar-kosong { display: block; padding: 2cqw; text-align: center; border-right: 1px solid #94a3b8; border-bottom: 1px solid #94a3b8; }
    .lembar-sisa { margin-top: 1cqw; text-align: right; color: #475569; }

    .zoom-latar { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; background: rgba(15,46,90,.6); }
    /* Lebar dibatasi tinggi layar juga, agar lembar dan tombol selalu muat */
    .zoom-kotak { width: min(100%, 1100px, calc((100vh - 7rem) * 297 / 210)); transform-origin: top left; }
    .zoom-aksi { display: flex; justify-content: flex-end; gap: .5rem; margin-top: .75rem; }
    .zoom-aksi > * { padding: .5rem 1.25rem; border-radius: .5rem; font-weight: 700; }
    .zoom-tutup { background: #fff; color: #0f2e5a; }
    .zoom-buka { background: #16a34a; color: #fff; }
</style>

<script>
    // Animasi zoom: lembar membesar dari posisi fotonya di card, dan kembali ke sana saat ditutup.
    function pratinjauRekap() {
        return {
            aktif: null,
            foto: null,
            perbesar(kunci, tombol) {
                this.aktif = kunci;
                this.foto = tombol;
                this.$nextTick(() => requestAnimationFrame(() => {
                    this.gerak(false);
                    document.querySelector(`[data-zoom="${kunci}"] .zoom-buka`).focus({ preventScroll: true });
                }));
            },
            tutup() {
                if (! this.aktif) return;
                this.gerak(true);
                this.aktif = null;
                this.foto.focus({ preventScroll: true });
            },
            gerak(balik) {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                const kotak = document.querySelector(`[data-zoom="${this.aktif}"]`);
                const asal = this.foto.querySelector('.lembar').getBoundingClientRect();
                const tujuan = kotak.getBoundingClientRect();
                if (! tujuan.width) return;
                const kecil = `translate(${asal.left - tujuan.left}px, ${asal.top - tujuan.top}px) scale(${asal.width / tujuan.width})`;
                kotak.animate(
                    [{ transform: balik ? 'none' : kecil }, { transform: balik ? kecil : 'none' }],
                    { duration: balik ? 250 : 350, easing: 'cubic-bezier(.2,.8,.2,1)' }
                );
            },
        };
    }
</script>
