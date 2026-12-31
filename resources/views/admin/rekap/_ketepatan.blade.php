{{-- Tabel ketepatan waktu: ringkasan per unit. Ikut tercetak di PDF. --}}
@php
    $j = \App\Support\KetepatanWaktu::jumlah($semuaAduan);
    $persen = \App\Support\KetepatanWaktu::persen($j);
@endphp
<div class="rekap-tabel bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100">
        <div class="text-sm font-bold text-navy">Ketepatan Waktu per Unit</div>
        <div class="text-xs text-slate-500 mt-1">
            Tepat waktu {{ $j['tepat'] }} · Terlambat {{ $j['terlambat'] }} · Dalam batas waktu {{ $j['berjalan'] }} · Belum digrading {{ $j['belum'] }}
            · Ketepatan {{ $persen === null ? '-' : $persen . '%' }}
        </div>
        <div class="text-xs text-slate-400 mt-1">Batas waktu dihitung sejak aduan diterima: Merah 1 × 24 jam, Kuning 3 hari kerja, Hijau 7 hari kerja (Senin–Sabtu; hari libur nasional belum diperhitungkan).</div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    @foreach (['Unit', 'Total', 'Tepat Waktu', 'Terlambat', 'Dalam Batas', 'Belum Digrading', '% Tepat Waktu'] as $h)
                        <th class="text-left py-3 px-4 text-xs font-bold text-slate-400">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse (\App\Support\KetepatanWaktu::perUnit($semuaAduan) as $u)
                    <tr class="border-b border-slate-50">
                        <td class="py-2 px-4 font-semibold text-navy">{{ $u->nama }}</td>
                        <td class="py-2 px-4 tabular-nums">{{ $u->total }}</td>
                        <td class="py-2 px-4 tabular-nums text-emerald-600 font-semibold">{{ $u->tepat }}</td>
                        <td class="py-2 px-4 tabular-nums text-red-600 font-semibold">{{ $u->terlambat }}</td>
                        <td class="py-2 px-4 tabular-nums">{{ $u->berjalan }}</td>
                        <td class="py-2 px-4 tabular-nums">{{ $u->belum }}</td>
                        <td class="py-2 px-4 tabular-nums font-bold">{{ $u->persen === null ? '-' : $u->persen . '%' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
