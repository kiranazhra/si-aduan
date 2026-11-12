@props(['ikon', 'warna' => 'bg-blue-50 text-blue-600', 'nilai', 'label'])
<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-slate-100 shadow-sm px-4 py-3 flex items-center gap-3']) }}>
    <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $warna }}">
        <span class="material-icons-outlined" style="font-size: 20px;">{{ $ikon }}</span>
    </div>
    <div class="min-w-0">
        <div class="text-2xl font-extrabold text-navy leading-none tabular-nums">{{ $nilai }}</div>
        <div class="text-xs text-slate-500 mt-1 truncate" title="{{ $label }}">{{ $label }}</div>
        {{ $slot }}
    </div>
</div>
