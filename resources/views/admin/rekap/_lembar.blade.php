{{-- Lembar pratinjau mirip PDF (A4 mendatar). Ukuran huruf mengikuti lebar lembar. $jenis: 'semua' | 'ketepatan' --}}
@php
    if ($jenis === 'semua') {
        $kepala = ['No. Tiket', 'Pelapor', 'Tanggal', 'Unit', 'Status', 'Keterangan'];
        $baris  = $semuaAduan->take(10)->map(fn ($r) => [
            $r->nomor_tiket,
            $r->anonim ? 'Anonim' : $r->nama_pelapor,
            $r->dibuat_pada->locale('id')->translatedFormat('d M Y'),
            $r->unit->nama ?? '—',
            $r->status->label(),
            $r->labelKetepatan(),
        ]);
        $sisa = $semuaAduan->count() - $baris->count();
    } else {
        $kepala = ['Unit', 'Total', 'Tepat Waktu', 'Terlambat', 'Dalam Batas', 'Belum Digrading', '% Tepat'];
        $perUnit = \App\Support\KetepatanWaktu::perUnit($semuaAduan);
        $baris   = $perUnit->take(10)->map(fn ($r) => [
            $r->nama, $r->total, $r->tepat, $r->terlambat, $r->berjalan, $r->belum,
            $r->persen === null ? '-' : $r->persen . '%',
        ]);
        $sisa = $perUnit->count() - $baris->count();
    }
@endphp
<span class="lembar">
    <span class="lembar-isi">
        <span class="lembar-kop">
            <img src="{{ asset('images/logo-hst.png') }}" alt="">
            <span>
                <span>PEMERINTAH KABUPATEN HULU SUNGAI TENGAH</span>
                <b>UPT RSUD H. DAMANHURI BARABAI</b>
            </span>
        </span>
        <b class="lembar-judul">{{ $judul }}</b>
        <span class="lembar-periode">Periode {{ $periode }}</span>
        <span class="lembar-tabel">
            <span class="lembar-baris lembar-kepala">
                @foreach ($kepala as $h)<span>{{ $h }}</span>@endforeach
            </span>
            @forelse ($baris as $sel)
                <span class="lembar-baris">
                    @foreach ($sel as $s)<span>{{ $s }}</span>@endforeach
                </span>
            @empty
                <span class="lembar-kosong">Tidak ada data.</span>
            @endforelse
        </span>
        @if ($sisa > 0)
            <span class="lembar-sisa">+ {{ $sisa }} baris lagi</span>
        @endif
    </span>
</span>
