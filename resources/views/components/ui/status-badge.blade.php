@props([
    'status',
])

@php
    $nilai = is_object($status) && property_exists($status, 'value') ? $status->value : (string) $status;
    $gaya = match ($nilai) {
        'Pending' => 'bg-[#F5EBD8] text-[#0B4677] border-[#E8D7B8]',
        'Diproses' => 'bg-[#EAF2F8] text-[#12385A] border-[#C9DDF0]',
        'Disetujui', 'Selesai', 'Aktif' => 'bg-green-50 text-green-800 border-green-200',
        'Revisi' => 'bg-amber-50 text-amber-900 border-amber-200',
        'Ditolak', 'Nonaktif' => 'bg-red-50 text-red-800 border-red-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {$gaya}"]) }}>
    {{ $nilai }}
</span>

