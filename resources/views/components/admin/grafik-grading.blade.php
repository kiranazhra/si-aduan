{{--
    Grafik grading aduan: donat + rincian per warna (Merah / Kuning / Hijau / Belum digrading).
    Dipakai di Dashboard Admin, Dashboard Unit, dan Rekap Grading Unit.

    Pakai: <x-admin.grafik-grading :merah="12" :kuning="5" :hijau="3" :kosong="0" />
    Tambah `mendatar` untuk tata letak donat di kiri dan rincian di kanan (kartu yang lebar).
--}}
@props(['merah' => 0, 'kuning' => 0, 'hijau' => 0, 'kosong' => 0, 'ukuran' => 150, 'tebal' => 24, 'mendatar' => false])
@php
    $irisan = [
        ['name' => 'Merah',  'ket' => \App\Enums\PrioritasAduan::Tinggi->waktuLabel(), 'value' => (int) $merah,  'color' => '#ef4444', 'opsional' => false],
        ['name' => 'Kuning', 'ket' => \App\Enums\PrioritasAduan::Sedang->waktuLabel(), 'value' => (int) $kuning, 'color' => '#fbbf24', 'opsional' => false],
        ['name' => 'Hijau',  'ket' => \App\Enums\PrioritasAduan::Rendah->waktuLabel(), 'value' => (int) $hijau,  'color' => '#10b981', 'opsional' => false],
        // Baris ini hanya muncul bila memang ada aduan yang belum digrading.
        ['name' => 'Belum digrading', 'ket' => null, 'value' => (int) $kosong, 'color' => '#94a3b8', 'opsional' => true],
    ];

    $total = collect($irisan)->sum('value');

    $irisan = collect($irisan)->map(function (array $d) use ($total) {
        $d['pct'] = $total > 0 ? (int) round($d['value'] / $total * 100) : 0;
        return $d;
    });

    $rincian = $irisan->filter(fn (array $d) => ! $d['opsional'] || $d['value'] > 0);
@endphp

<div class="{{ $mendatar ? 'flex flex-col sm:flex-row items-center gap-6' : 'space-y-4' }}">
    <div class="{{ $mendatar ? 'shrink-0' : 'flex justify-center' }}">
        <div class="relative" style="width: {{ $ukuran }}px; height: {{ $ukuran }}px;">
            <x-admin.donut :items="$irisan->all()" :ukuran="$ukuran" :tebal="$tebal" />
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <div class="text-2xl font-extrabold text-navy tabular-nums leading-none">{{ $total }}</div>
                <div class="text-xs text-slate-500 mt-1">tiket</div>
            </div>
        </div>
    </div>

    <div class="w-full flex-1 space-y-3">
        @foreach ($rincian as $d)
            <div>
                <div class="flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $d['color'] }};"></span>
                        <span class="font-semibold text-slate-700">{{ $d['name'] }}</span>
                        @if ($d['ket'])
                            <span class="text-slate-500 truncate">· {{ $d['ket'] }}</span>
                        @endif
                    </div>
                    <div class="tabular-nums shrink-0">
                        <span class="font-bold text-navy">{{ $d['value'] }}</span>
                        <span class="text-slate-500 inline-block w-9 text-right">{{ $d['pct'] }}%</span>
                    </div>
                </div>
                <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1">
                    <div class="h-full rounded-full" @style(['width: ' . $d['pct'] . '%', 'background-color: ' . $d['color']])></div>
                </div>
            </div>
        @endforeach
    </div>
</div>
