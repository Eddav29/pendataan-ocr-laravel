@extends('layouts.galat')

@section('title', __('pendataan.errors.503_judul', [], 'id'))

@section('content')
    <h1 class="mt-4 text-3xl font-bold">{{ __('pendataan.errors.503_judul', [], 'id') }}</h1>
    <p class="mt-3 text-slate-700">{{ __('pendataan.errors.503_pesan', [], 'id') }}</p>
@endsection
