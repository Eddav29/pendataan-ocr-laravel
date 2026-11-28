@extends('layouts.publik')

@section('title', __('pendataan.ui.beranda_judul', [], 'id'))

@section('content')
    <section class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-3xl font-bold">{{ __('pendataan.ui.beranda_judul', [], 'id') }}</h1>
        <p class="text-slate-700">{{ __('pendataan.ui.beranda_ringkasan', [], 'id') }}</p>
        <div>
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-lg bg-blue-700 px-5 font-semibold text-white hover:bg-blue-800">
                {{ __('pendataan.ui.masuk', [], 'id') }}
            </a>
        </div>
    </section>
@endsection
