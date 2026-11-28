@extends('layouts.galat')

@section('title', __('pendataan.errors.429_judul', [], 'id'))

@section('content')
    @php
        $retryAfter = $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            ? $exception->getHeaders()['Retry-After'] ?? null
            : null;
    @endphp
    <h1 class="mt-4 text-3xl font-bold">{{ __('pendataan.errors.429_judul', [], 'id') }}</h1>
    <p class="mt-3 text-slate-700">{{ __('pendataan.errors.429_pesan', [], 'id') }}</p>
    @if (is_numeric($retryAfter))
        <p class="mt-2 font-semibold text-slate-900">
            {{ __('pendataan.errors.429_tunggu', ['seconds' => (int) $retryAfter], 'id') }}
        </p>
    @endif
@endsection
