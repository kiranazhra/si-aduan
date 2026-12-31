@extends('layouts.admin')

@section('title', 'Rekap Grading Unit')

@section('content')
<style media="print">@page { size: A4 portrait; margin: 8mm 10mm; }</style>
@php
    $kartu = [
        ['label' => 'Merah',  'sub' => '1x24 Jam',    'nilai' => $jumlah['merah'],  'cls' => 'bg-red-50 text-red-600',     'titik' => 'bg-red-500'],
        ['label' => 'Kuning', 'sub' => '3 Hari Kerja', 'nilai' => $jumlah['kuning'], 'cls' => 'bg-amber-50 text-amber-600', 'titik' => 'bg-amber-400'],
        ['label' => 'Hijau',  'sub' => '7 Hari Kerja', 'nilai' => $jumlah['hijau'],  'cls' => 'bg-emerald-50 text-emerald-600', 'titik' => 'bg-emerald-500'],
        ['label' => 'Belum Digrading', 'sub' => null, 'nilai' => $jumlah['kosong'], 'cls' => 'bg-slate-100 text-slate-500', 'titik' => 'bg-slate-400'],
    ];
@endphp

<div class="space-y-6">
    <div class="no-print">
    <x-admin.judul sejajar judul="Rekap Grading Unit" sub="Jumlah aduan per grading (Merah/Kuning/Hijau) di tiap unit pelayanan">
        <x-admin.filter-periode
                :dari="$dari" :sampai="$sampai" :unitId="$unitId"
                :daftarUnit="$daftarUnit" />
    </x-admin.judul>
    </div>

    <div class="no-print grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($kartu as $k)
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm px-4 py-3 flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $k['cls'] }}">
                    <span class="w-3.5 h-3.5 rounded-full {{ $k['titik'] }}"></span>
                </div>
                <div class="min-w-0">
                    <div class="text-2xl font-extrabold text-navy leading-none tabular-nums">{{ $k['nilai'] }}</div>
                    <div class="text-xs text-slate-500 mt-1 truncate">{{ $k['label'] }}{{ $k['sub'] ? ' · ' . $k['sub'] : '' }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($baris->isNotEmpty())
        @php
            $jmlUnit = $baris->count();
            $maks    = max(1, (int) $baris->max('total'));
            $langkah = $maks <= 5 ? 1 : (int) ceil($maks / 5);
            $puncak  = (int) (ceil(($maks + max(1, $maks * 0.1)) / $langkah) * $langkah); // sisakan ruang di atas batang tertinggi
            $skala   = range(0, $puncak, $langkah);
            $tampak     = 340; // tinggi jendela grafik (px). Bila isi grafik lebih tinggi, muncul bilah geser tegak di sisi kiri
            $pxPerAduan = 18;  // tinggi 1 aduan pada sumbu (px); perbesar bila ingin batang lebih tinggi
            $tinggi     = max(240, $puncak * $pxPerAduan); // tinggi area batang (px)
            $lebarMin   = max(320, $jmlUnit * 72 + 40);
            // Urutan tumpukan dari atas ke bawah: yang paling mendesak di atas.
            $segmen  = [['merah', '#ef4444', 'Merah'], ['kuning', '#fbbf24', 'Kuning'], ['hijau', '#10b981', 'Hijau'], ['kosong', '#94a3b8', 'Belum digrading']];
        @endphp
        <div class="no-print grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                <div class="text-sm font-bold text-navy mb-4">Komposisi Grading</div>
                <x-admin.grafik-grading :merah="$jumlah['merah']" :kuning="$jumlah['kuning']" :hijau="$jumlah['hijau']" :kosong="$jumlah['kosong']" />
            </div>

            <div class="lg:col-span-2 min-w-0 bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 mb-5">
                    <div class="text-sm font-bold text-navy">Grading per Unit</div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                        @foreach ($segmen as [$kunci, $warna, $nama])
                            @if ($kunci !== 'kosong' || $jumlah['kosong'] > 0)
                                <span class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm" style="background-color: {{ $warna }};"></span>{{ $nama }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>

                {{-- Satu batang = satu unit. Tinggi batang = jumlah aduan, warna tumpukan = grading. --}}
                {{-- Jendela grafik bisa digeser: bilah tegak di sisi kiri (melihat batang yang tinggi) dan bilah datar di bawah. --}}
                <div x-data x-init="$nextTick(() => { const g = $refs.grafik; g.scrollLeft = -g.scrollWidth; g.scrollTop = g.scrollHeight; })">
                    <div x-ref="grafik" class="overflow-auto" style="direction: rtl; height: {{ $tampak }}px;">
                    <div class="flex pt-6" style="direction: ltr; min-width: {{ $lebarMin }}px;">

                        {{-- Sumbu jumlah aduan --}}
                        <div class="relative w-9 shrink-0" style="height: {{ $tinggi }}px;">
                            @foreach ($skala as $n)
                                <span class="absolute right-2 text-xs tabular-nums text-slate-500 -translate-y-1/2"
                                      style="bottom: {{ round($n / $puncak * 100, 2) }}%;">{{ $n }}</span>
                            @endforeach
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="relative border-b border-slate-300" style="height: {{ $tinggi }}px;">
                                @foreach ($skala as $n)
                                    @if ($n > 0)
                                        <div class="absolute inset-x-0 border-t border-dashed border-slate-200"
                                             style="bottom: {{ round($n / $puncak * 100, 2) }}%;"></div>
                                    @endif
                                @endforeach

                                <div class="absolute inset-0 grid" style="grid-template-columns: repeat({{ $jmlUnit }}, minmax(0, 1fr));">
                                    @foreach ($baris as $u)
                                        @php $pct = round($u->total / $puncak * 100, 2); @endphp
                                        <div class="relative"
                                             title="{{ $u->nama }}: Merah {{ $u->merah }}, Kuning {{ $u->kuning }}, Hijau {{ $u->hijau }}{{ $u->kosong ? ', Belum digrading ' . $u->kosong : '' }}">
                                            <div class="absolute inset-x-0 text-center text-xs font-bold tabular-nums text-navy"
                                                 style="bottom: calc({{ $pct }}% + 4px);">{{ $u->total }}</div>
                                            <div class="absolute bottom-0 left-1/2 -translate-x-1/2 w-9 flex flex-col rounded-t-md overflow-hidden"
                                                 style="height: {{ $pct }}%;">
                                                @foreach ($segmen as [$kunci, $warna, $nama])
                                                    @if ($u->$kunci > 0)
                                                        <div class="basis-0" style="flex-grow: {{ $u->$kunci }}; background-color: {{ $warna }};"></div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Nama unit di bawah tiap batang --}}
                            <div class="grid pt-2 sticky bottom-0 z-20 bg-white" style="grid-template-columns: repeat({{ $jmlUnit }}, minmax(0, 1fr));">
                                @foreach ($baris as $u)
                                    <div class="px-1 text-center text-xs leading-tight text-slate-600 line-clamp-2 break-words" title="{{ $u->nama }}">{{ $u->nama }}</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <x-admin.kop-cetak judul="Rekap Grading Unit" :dari="$dari" :sampai="$sampai" :unitId="$unitId" :daftarUnit="$daftarUnit" />
    <div class="print-title no-print text-base font-bold text-navy">Rekap Grading Unit — {{ $periode }}</div>
    <div class="rekap-tabel bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 no-print">
            <x-admin.export-bar :q="$q" :count="$baris->count()" :total="$semua->count()" placeholder="Cari nama unit…" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        @foreach (['Unit', 'Total Aduan', 'Merah', 'Kuning', 'Hijau', 'Belum Digrading', 'Tepat Waktu', 'Terlambat', '% Tepat Waktu'] as $h)
                            <th class="text-left py-3 px-4 text-xs font-bold text-slate-400 whitespace-nowrap">{{ $h }}</th>
                        @endforeach
                        <th class="no-print text-left py-3 px-4 text-xs font-bold text-slate-400 whitespace-nowrap"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($baris as $u)
                        <tr class="border-b border-slate-50 hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-semibold text-navy">{{ $u->nama }}</td>
                            <td class="py-3 px-4 font-bold tabular-nums text-navy">{{ $u->total }}</td>
                            <td class="py-3 px-4 text-red-600 font-semibold tabular-nums">{{ $u->merah }}</td>
                            <td class="py-3 px-4 text-amber-600 font-semibold tabular-nums">{{ $u->kuning }}</td>
                            <td class="py-3 px-4 text-emerald-600 font-semibold tabular-nums">{{ $u->hijau }}</td>
                            <td class="py-3 px-4 text-slate-400 tabular-nums">{{ $u->kosong }}</td>
                            <td class="py-3 px-4 text-emerald-600 font-semibold tabular-nums">{{ $u->tepat }}</td>
                            <td class="py-3 px-4 text-red-600 font-semibold tabular-nums">{{ $u->terlambat }}</td>
                            <td class="py-3 px-4 font-bold tabular-nums">{{ $u->persen === null ? '-' : $u->persen . '%' }}</td>
                            <td class="no-print py-3 px-4">
                                <button type="button" @click="{{ \App\Support\RekapUi::detail($u->nama, 'unit', $u->unit_id, $dari, $sampai, $unitId) }}"
                                        class="text-xs text-emerald-700 border border-emerald-200 rounded-lg px-2.5 py-1 hover:bg-emerald-50 transition font-semibold whitespace-nowrap flex items-center gap-1">
                                    <span class="material-icons-outlined" style="font-size: 15px;">open_in_new</span>Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="py-10 text-center text-slate-400 text-sm">
                            <span class="material-icons-outlined block mb-2 text-slate-200" style="font-size: 38px;">search_off</span>
                            Belum ada aduan pada periode {{ $periode }}.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-admin.ttd-cetak />

    <x-admin.detail-modal />
</div>
@endsection
