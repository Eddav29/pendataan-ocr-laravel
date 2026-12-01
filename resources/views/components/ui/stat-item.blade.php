@props([
    'label',
    'nilai',
    'keterangan' => null,
    'aksen' => false,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-[#E2E8F0] bg-white p-4 sm:p-5']) }}>
    <p class="text-xs font-medium uppercase tracking-wide text-[#64748B]">{{ $label }}</p>
    <p class="mt-2 text-2xl font-bold tabular-nums {{ $aksen ? 'text-[#0B4677]' : 'text-[#1E293B]' }}">{{ $nilai }}</p>
    @if ($keterangan)
        <p class="mt-1 text-xs text-[#64748B]">{{ $keterangan }}</p>
    @endif
</div>

