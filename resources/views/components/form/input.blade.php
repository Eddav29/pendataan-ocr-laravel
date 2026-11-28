@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'autocomplete' => null,
    'required' => false,
    'bantuan' => null,
])

@php
    $id = 'field-'.str_replace(['.', '[', ']'], '-', $name);
    $memilikiGalat = $errors->has($name);
@endphp

<div class="grid gap-1">
    <label for="{{ $id }}" class="font-medium text-slate-800">
        {{ $label }}
        @if ($required)
            <span aria-hidden="true" class="text-red-700">*</span>
        @endif
    </label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password')
            value="{{ old($name, $value) }}"
        @endif
        @if ($autocomplete)
            autocomplete="{{ $autocomplete }}"
        @endif
        @if ($required)
            required
        @endif
        aria-invalid="{{ $memilikiGalat ? 'true' : 'false' }}"
        @if ($bantuan && $memilikiGalat)
            aria-describedby="{{ $id }}-help {{ $id }}-error"
        @elseif ($bantuan)
            aria-describedby="{{ $id }}-help"
        @elseif ($memilikiGalat)
            aria-describedby="{{ $id }}-error"
        @endif
        {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/30']) }}
    >
    @if ($bantuan)
        <p id="{{ $id }}-help" class="text-sm text-slate-600">{{ $bantuan }}</p>
    @endif
    @if ($memilikiGalat)
        <p id="{{ $id }}-error" class="text-sm text-red-700">{{ $errors->first($name) }}</p>
    @endif
</div>
