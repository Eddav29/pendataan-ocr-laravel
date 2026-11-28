@extends($layout)

@section('title', __('pendataan.ui.ganti_kata_sandi_judul', [], 'id'))

@section('content')
    <section class="mx-auto grid w-full max-w-xl gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold">{{ __('pendataan.ui.ganti_kata_sandi_judul', [], 'id') }}</h1>
        @if (session('wajib_ganti_kata_sandi') === true)
            <x-ui.alert tipe="info">{{ __('pendataan.ui.wajib_ganti_info', [], 'id') }}</x-ui.alert>
        @endif
        <form method="POST" action="{{ route('akun.kata-sandi.perbarui') }}" class="grid gap-4">
            @csrf
            @method('PUT')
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
            <x-form.input
                name="kata_sandi_saat_ini"
                :label="__('pendataan.ui.kata_sandi_saat_ini', [], 'id')"
                type="password"
                autocomplete="current-password"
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
