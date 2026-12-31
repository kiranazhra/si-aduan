@extends('layouts.admin')

@section('title', 'Kesimpulan')

@section('content')
<style>.hanya-cetak { display: none; } @media print { .hanya-cetak { display: table-row; } }</style>
@php
    $kartu = [
        ['ikon' => 'inbox',        'label' => 'Total Aduan',     'nilai' => $total,                        'by' => 'semua',  'v' => null,              'warna' => 'text-blue-600 bg-blue-50'],
        ['ikon' => 'autorenew',    'label' => 'Diterima',        'nilai' => $perStatus['diproses'],        'by' => 'status', 'v' => 'diproses',        'warna' => 'text-amber-600 bg-amber-50'],
        ['ikon' => 'swap_horiz',   'label' => 'Dikoordinasikan', 'nilai' => $perStatus['dikoordinasikan'], 'by' => 'status', 'v' => 'dikoordinasikan', 'warna' => 'text-blue-600 bg-blue-50'],
        ['ikon' => 'check_circle', 'label' => 'Selesai',         'nilai' => $perStatus['selesai'],         'by' => 'status', 'v' => 'selesai',         'warna' => 'text-emerald-600 bg-emerald-50'],
        ['ikon' => 'task_alt',     'label' => 'Tepat Waktu',     'nilai' => $waktu['tepat'],               'by' => 'waktu',  'v' => 'tepat',           'warna' => 'text-emerald-600 bg-emerald-50'],
        ['ikon' => 'schedule',     'label' => 'Terlambat',       'nilai' => $waktu['terlambat'],           'by' => 'waktu',  'v' => 'terlambat',       'warna' => 'text-red-600 bg-red-50'],
    ];
@endphp

<div class="space-y-6">
    <div class="no-print">
    <x-admin.judul sejajar
        :judul="['semua' => 'Rekap Kesimpulan Semua Aduan', 'ketepatan' => 'Ketepatan Waktu Penanganan Aduan'][$bagian] ?? 'Kesimpulan'"
        :sub="'Periode ' . $periode"
        :kembali="$bagian ? request()->fullUrlWithQuery(['bagian' => null, 'q' => null, 'page' => null]) : null">
        <x-admin.filter-periode
                :dari="$dari" :sampai="$sampai" :unitId="$unitId"
                :daftarUnit="$daftarUnit" />
    </x-admin.judul>
    </div>

    @if (! $bagian)
    {{-- KPI --}}
    <div class="no-print grid grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($kartu as $k)
            <button type="button" @click="{{ \App\Support\RekapUi::detail($k['label'], $k['by'], $k['v'], $dari, $sampai, $unitId) }}"
                    class="bg-white rounded-xl border border-slate-100 shadow-sm px-4 py-3 text-left hover:border-navy hover:shadow-md transition-all group flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $k['warna'] }}">
                    <span class="material-icons-outlined" style="font-size: 20px;">{{ $k['ikon'] }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-2xl font-extrabold text-navy leading-none tabular-nums">{{ $k['nilai'] }}</div>
                    <div class="text-xs text-slate-500 mt-1 truncate" title="{{ $k['label'] }} · {{ $periode }}">{{ $k['label'] }}</div>
                </div>
                <span class="material-icons-outlined text-slate-300 group-hover:text-emerald-500 transition shrink-0" style="font-size: 16px;">open_in_new</span>
            </button>
        @endforeach
    </div>

    {{-- Dua card besar: foto pratinjau PDF (klik untuk memperbesar), judul di bawahnya membuka tabel --}}
    @include('admin.rekap._pratinjau')

    @elseif ($bagian === 'semua')
    {{-- Tabel lengkap --}}
    <x-admin.kop-cetak judul="Kesimpulan" :dari="$dari" :sampai="$sampai" :unitId="$unitId" :daftarUnit="$daftarUnit" />
    <div class="print-title no-print text-xl font-bold text-navy">Kesimpulan — {{ $periode }}</div>
    <div class="rekap-tabel bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-slate-100 no-print">
            <x-admin.export-bar :q="$q" :count="$tiket->total()" :total="$total"
                placeholder="Cari no. tiket, pelapor, atau judul…" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-base">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        @foreach (['No. Tiket', 'Pelapor', 'Tanggal', 'Kategori', 'Unit', 'Status', 'Grading', 'Waktu Selesai', 'Keterangan'] as $h)
                            <th class="text-left py-3.5 px-4 text-sm font-bold text-slate-400 whitespace-nowrap">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    {{-- Layar: 15 baris per halaman. Cetak/PDF: semua aduan ikut tercetak. --}}
                    @php $diLayar = array_flip($tiket->pluck('id')->all()); @endphp
                    @forelse ($semuaAduan as $r)
                        <tr class="border-b border-slate-50 hover:bg-slate-50 transition {{ isset($diLayar[$r->id]) ? '' : 'hanya-cetak' }}">
                            <td class="py-3.5 px-4 font-bold text-sm font-mono whitespace-nowrap">
                                <a href="{{ route('admin.tickets.show', ['aduan' => $r->nomor_tiket]) }}" class="text-navy hover:underline">{{ $r->nomor_tiket }}</a>
                            </td>
                            <td class="py-3 px-4 text-slate-600 text-sm whitespace-nowrap">{{ $r->anonim ? 'Anonim' : $r->nama_pelapor }}</td>
                            <td class="py-3 px-4 text-slate-500 text-sm whitespace-nowrap">{{ $r->dibuat_pada->locale('id')->translatedFormat('d M Y') }}</td>
                            <td class="py-3 px-4 text-slate-500 text-sm whitespace-nowrap">{{ $r->kategori->nama ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-500 text-sm whitespace-nowrap">{{ $r->unit->nama ?? '—' }}</td>
                            <td class="py-3 px-4"><x-admin.status-badge :status="$r->status" /></td>
                            <td class="py-3 px-4"><x-admin.prioritas-badge :prioritas="$r->prioritas" /></td>
                            <td class="py-3 px-4 text-slate-500 text-sm whitespace-nowrap">{{ $r->lamaPenyelesaianHari() !== null ? $r->lamaPenyelesaianHari() . ' hari' : '—' }}</td>
                            <td class="py-3 px-4"><x-admin.waktu-badge :aduan="$r" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-10 text-center text-slate-400 text-base">Tidak ada data yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-admin.pagination :paginator="$tiket" />
    </div>
    @else
    <x-admin.kop-cetak judul="Ketepatan Waktu Penanganan Aduan" :dari="$dari" :sampai="$sampai" :unitId="$unitId" :daftarUnit="$daftarUnit" />
    <div class="no-print bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
        <x-admin.export-bar :q="$q" :count="$semuaAduan->count()" :total="$total"
            placeholder="Cari no. tiket, pelapor, atau judul…" />
    </div>
    @include('admin.rekap._ketepatan')
    @endif

    <div class="no-print text-sm text-slate-400 text-right">Dibuat otomatis oleh SI-ADUAN · {{ now()->locale('id')->translatedFormat('j F Y') }}</div>

    <x-admin.ttd-cetak />

    <x-admin.detail-modal />
</div>
@endsection
