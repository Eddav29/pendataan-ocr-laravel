@extends('layouts.publik')

@section('title', __('pendataan.ui.atur_ulang_judul', [], 'id'))

@section('content')
    <section class="mx-auto grid w-full max-w-md gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-1">
            <h1 class="text-2xl font-bold">{{ __('pendataan.ui.atur_ulang_judul', [], 'id') }}</h1>
            <p class="text-slate-600">{{ __('pendataan.ui.atur_ulang_ringkasan', [], 'id') }}</p>
        </div>
        <form method="POST" action="{{ route('password.update') }}" class="grid gap-4">
            @csrf
            @if ($errors->any())
                <x-ui.alert tipe="galat">
                    <p class="font-semibold">{{ __('pendataan.ui.ringkasan_galat', [], 'id') }}</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif
            <input type="hidden" name="token" value="{{ $token }}">
            <x-form.input
                name="email"
                :label="__('pendataan.ui.email', [], 'id')"
                type="email"
                autocomplete="email"
                :value="$email"
                :required="true"
            />
            <x-form.input
                name="password"
                :label="__('pendataan.ui.kata_sandi_baru', [], 'id')"
                type="password"
                autocomplete="new-password"
                :required="true"
                :bantuan="__('pendataan.ui.bantuan_kata_sandi', [], 'id')"
            />
            <x-form.input
                name="password_confirmation"
                :label="__('pendataan.ui.konfirmasi_kata_sandi', [], 'id')"
                type="password"
                autocomplete="new-password"
                :required="true"
            />
            <button type="submit" data-cegah-ganda class="min-h-11 rounded-lg bg-blue-700 px-5 font-bold text-white hover:bg-blue-800">
                {{ __('pendataan.ui.simpan_kata_sandi', [], 'id') }}
            </button>
        </form>
    </section>
@endsection
