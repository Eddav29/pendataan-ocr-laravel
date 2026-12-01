@props([
    'judul',
    'deskripsi',
    'ikon' => 'file-text',
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-[#E2E8F0] bg-white px-5 py-8 text-center']) }}>
    <div class="mx-auto flex size-11 items-center justify-center rounded-full bg-[#EAF2F8] text-[#0B4677]">
        <x-ui.ikon :nama="$ikon" kelas="size-5" />
    </div>
    <h3 class="mt-3 text-base font-semibold text-[#1E293B]">{{ $judul }}</h3>
    <p class="mx-auto mt-1 max-w-md text-sm leading-6 text-[#64748B]">{{ $deskripsi }}</p>
    @if (isset($aksi))
        <div class="mt-4 flex justify-center">
            {{ $aksi }}
        </div>
    @endif
</div>

