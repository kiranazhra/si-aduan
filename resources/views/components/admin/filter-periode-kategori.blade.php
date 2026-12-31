{{-- Filter halaman rekap: rentang tanggal (dari - sampai) dan Kategori. --}}
@props(['dari', 'sampai', 'kategoriId' => null, 'daftarKategori'])

@php
    $diubah = $kategoriId || $dari !== now()->startOfYear()->format('Y-m-d') || $sampai !== now()->endOfYear()->format('Y-m-d');
@endphp

<form method="GET" class="no-print flex flex-wrap lg:flex-nowrap items-center lg:justify-end gap-1.5">
    @foreach (request()->except(['dari', 'sampai', 'tahun', 'bulan', 'tanggal', 'kategori_id', 'page', 'export', 'cetak']) as $k => $v)
        @if (is_scalar($v))
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endif
    @endforeach

    <input type="date" name="dari" value="{{ $dari }}" min="2000-01-01" max="2099-12-31" title="Dari tanggal" aria-label="Dari tanggal"
           class="w-[9.25rem] border border-slate-200 rounded-xl px-2 py-2 text-xs bg-white focus:outline-none focus:border-navy transition">
    <span class="text-xs text-slate-400">s/d</span>
    <input type="date" name="sampai" value="{{ $sampai }}" min="2000-01-01" max="2099-12-31" title="Sampai tanggal" aria-label="Sampai tanggal"
           class="w-[9.25rem] border border-slate-200 rounded-xl px-2 py-2 text-xs bg-white focus:outline-none focus:border-navy transition">

    <select name="kategori_id" onchange="this.form.submit()" aria-label="Semua Kategori"
            class="border border-slate-200 rounded-xl px-2 py-2 text-xs bg-white focus:outline-none focus:border-navy transition w-32">
        <option value="">Semua Kategori</option>
        @foreach ($daftarKategori as $x)
            <option value="{{ $x->id }}" @selected($x->id == $kategoriId)>{{ $x->nama }}</option>
        @endforeach
    </select>

    <button type="submit" class="grad-btn text-white text-xs font-bold rounded-xl px-3 py-2">Terapkan</button>

    @if ($diubah)
        <a href="{{ url()->current() }}{{ request()->query('bagian') ? '?' . http_build_query(['bagian' => request()->query('bagian')]) : '' }}"
           title="Reset filter" aria-label="Reset filter" class="text-slate-400 hover:text-red-500 flex items-center">
            <span class="material-icons-outlined" style="font-size: 18px;">close</span>
        </a>
    @endif
</form>
