@extends('layouts.ketua-rt')

@section('title', __('pendataan.ui.dashboard', [], 'id'))

@section('content')
    <section class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold">{{ __('pendataan.ui.sapaan', ['nama' => $user->nama], 'id') }}</h1>
        <p class="text-slate-700">{{ __('pendataan.ui.placeholder_dashboard', [], 'id') }}</p>
    </section>
@endsection
