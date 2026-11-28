@props(['tipe' => 'info'])

@php
    $kelas = match ($tipe) {
        'sukses' => 'border-green-300 bg-green-50 text-green-900',
        'galat' => 'border-red-300 bg-red-50 text-red-900',
        default => 'border-blue-300 bg-blue-50 text-blue-900',
    };
@endphp

<div
    {{ $attributes->merge(['class' => "rounded-lg border p-4 $kelas"]) }}
    role="{{ $tipe === 'galat' ? 'alert' : 'status' }}"
    aria-live="{{ $tipe === 'galat' ? 'assertive' : 'polite' }}"
>
    {{ $slot }}
</div>
