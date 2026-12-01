@php
    $bagianAktif = $bagian ?? 'ringkasan';
    $navItems = [
        [
            'label' => __('pendataan.ui.dashboard', [], 'id'),
            'label_singkat' => 'Beranda',
            'ikon' => 'home',
            'href' => route('warga.dashboard'),
            'aktif' => $bagianAktif === 'ringkasan' && request()->routeIs('warga.dashboard'),
        ],
        [
            'label' => 'Profil Saya',
            'label_singkat' => 'Profil',
            'ikon' => 'user',
            'href' => route('warga.dashboard', ['bagian' => 'profil']),
            'aktif' => $bagianAktif === 'profil',
        ],
        [
            'label' => 'Kartu Keluarga',
            'label_singkat' => 'KK',
            'ikon' => 'users',
            'href' => route('warga.dashboard', ['bagian' => 'kk']),
            'aktif' => $bagianAktif === 'kk',
        ],
        [
            'label' => 'Riwayat Pengajuan',
            'label_singkat' => 'Riwayat',
            'ikon' => 'clock',
            'href' => route('warga.dashboard', ['bagian' => 'riwayat']),
            'aktif' => $bagianAktif === 'riwayat',
        ],
        [
            'label' => 'Layanan Administrasi',
            'label_singkat' => 'Layanan',
            'ikon' => 'file-text',
            'href' => route('warga.dashboard', ['bagian' => 'administrasi']),
            'aktif' => $bagianAktif === 'administrasi',
        ],
    ];
@endphp

<x-layouts.dashboard-shell
    :title="trim($__env->yieldContent('title', __('pendataan.ui.dashboard', [], 'id')))"
    :role-label="__('pendataan.ui.warga', [], 'id')"
    home-route="warga.dashboard"
    :user="$user ?? auth()->user()"
    :nav-items="$navItems"
>
    @yield('content')
</x-layouts.dashboard-shell>
