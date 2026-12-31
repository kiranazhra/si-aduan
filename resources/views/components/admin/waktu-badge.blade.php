@props(['aduan'])
@php
    $kode  = $aduan->ketepatan();
    $kelas = [
        'terlambat' => 'bg-red-100 text-red-700',
        'tepat'     => 'bg-emerald-100 text-emerald-700',
        'berjalan'  => 'bg-blue-100 text-blue-700',
        'belum'     => 'bg-slate-100 text-slate-500',
    ][$kode];
@endphp
<span class="text-xs font-semibold px-2 py-0.5 rounded-full whitespace-nowrap {{ $kelas }}"
      title="Batas waktu: {{ $aduan->labelBatasWaktu() }}">{{ $aduan->labelKetepatan() }}</span>
