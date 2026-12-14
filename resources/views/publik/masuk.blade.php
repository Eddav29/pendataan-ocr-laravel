@extends('layouts.publik')

@section('title', __('pendataan.ui.masuk_judul', [], 'id'))

@section('content')
    <section class="mx-auto grid w-full max-w-md gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="grid gap-1">
            <h1 class="text-2xl font-bold">{{ __('pendataan.ui.masuk_judul', [], 'id') }}</h1>
            <p class="text-slate-600">{{ __('pendataan.ui.masuk_ringkasan', [], 'id') }}</p>
        </div>
        <form method="POST" action="{{ route('login.proses') }}" class="grid gap-4" data-feedback-loading>
            @csrf
            @if ($errors->any())
                <div data-feedback-error>
                    <x-ui.alert tipe="galat">
                    <p class="font-semibold">{{ __('pendataan.ui.ringkasan_galat', [], 'id') }}</p>
                    <ul class="mt-2 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    </x-ui.alert>
                </div>
            @endif
            <x-form.input
                name="email"
                :label="__('pendataan.ui.email', [], 'id')"
                type="email"
                autocomplete="username"
                :required="true"
                :bantuan="__('pendataan.ui.bantuan_email', [], 'id')"
            />
            <x-form.input
                name="password"
                :label="__('pendataan.ui.kata_sandi', [], 'id')"
                type="password"
                autocomplete="current-password"
                :required="true"
            />
            <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white transition-colors hover:bg-[#12385A] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4677] focus-visible:ring-offset-2">
                {{ __('pendataan.ui.masuk_tombol', [], 'id') }}
            </button>
        </form>
        <a href="{{ route('password.request') }}" class="min-h-11 text-center font-semibold text-blue-800 underline underline-offset-4">
            {{ __('pendataan.ui.lupa_kata_sandi', [], 'id') }}
        </a>
    </section>
@endsection
