@extends('layouts.galat')

@section('code', '429')
@section('title', __('pendataan.errors.429_judul', [], 'id'))
@section('message', __('pendataan.errors.429_pesan', [], 'id'))

@section('details')
    @php
        $retryAfter = $exception instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            ? $exception->getHeaders()['Retry-After'] ?? null
            : null;
    @endphp
    @if (is_numeric($retryAfter))
        <p class="mt-2 font-semibold text-slate-900">
            {{ __('pendataan.errors.429_tunggu', ['seconds' => (int) $retryAfter], 'id') }}
        </p>
    @endif
@endsection
