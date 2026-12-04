@php
    $bagianAktif = $bagian ?? 'ringkasan';
    $navItems = [
        [
            'label' => __('pendataan.ui.dashboard', [], 'id'),
            'label_singkat' => 'Beranda',
            'ikon' => 'home',
            'href' => route('ketua-rt.dashboard'),
            'aktif' => $bagianAktif === 'ringkasan' && request()->routeIs('ketua-rt.dashboard'),
        ],
        [
            'label' => 'Validasi Pengajuan',
            'label_singkat' => 'Validasi',
            'ikon' => 'clipboard-check',
            'href' => route('ketua-rt.dashboard', ['bagian' => 'validasi']),
            'aktif' => $bagianAktif === 'validasi',
        ],
        [
            'label' => 'Data Penduduk',
            'label_singkat' => 'Penduduk',
            'ikon' => 'user',
            'href' => route('ketua-rt.dashboard', ['bagian' => 'penduduk']),
            'aktif' => $bagianAktif === 'penduduk',
        ],
        [
            'label' => 'Kartu Keluarga',
            'label_singkat' => 'KK',
            'ikon' => 'users',
            'href' => route('ketua-rt.dashboard', ['bagian' => 'kk']),
            'aktif' => $bagianAktif === 'kk',
        ],
        [
            'label' => 'Layanan Administrasi',
            'label_singkat' => 'Layanan',
            'ikon' => 'file-text',
            'href' => route('ketua-rt.dashboard', ['bagian' => 'administrasi']),
            'aktif' => $bagianAktif === 'administrasi',
        ],
        [
            'label' => 'Pelaporan RT',
            'label_singkat' => 'Laporan',
            'ikon' => 'chart',
            'href' => route('ketua-rt.laporan.index'),
            'aktif' => request()->routeIs('ketua-rt.laporan.*'),
        ],
        [
            'label' => 'Manajemen Wilayah',
            'label_singkat' => 'Wilayah',
            'ikon' => 'home',
            'href' => route('ketua-rt.wilayah.index'),
            'aktif' => request()->routeIs('ketua-rt.wilayah.*'),
        ],
        [
            'label' => 'Manajemen Akun',
            'label_singkat' => 'Akun',
            'ikon' => 'user',
            'href' => route('ketua-rt.akun.index'),
            'aktif' => request()->routeIs('ketua-rt.akun.*'),
        ],
        [
            'label' => 'Audit Aktivitas',
            'label_singkat' => 'Audit',
            'ikon' => 'clipboard-check',
            'href' => route('ketua-rt.audit.index'),
            'aktif' => request()->routeIs('ketua-rt.audit.*'),
        ],
    ];
    if (auth()->user()?->role_user === \App\Enums\RoleUser::KetuaRT) {
        $navItems[] = [
            'label' => 'Manajemen Sekretaris',
            'label_singkat' => 'Sekretaris',
            'ikon' => 'user',
            'href' => route('ketua-rt.sekretaris.index'),
            'aktif' => request()->routeIs('ketua-rt.sekretaris.*'),
        ];
    }
@endphp

<x-layouts.dashboard-shell
    :title="trim($__env->yieldContent('title', __('pendataan.ui.dashboard', [], 'id')))"
    :role-label="auth()->user()?->role_user === \App\Enums\RoleUser::Sekretaris ? 'Sekretaris' : __('pendataan.ui.ketua_rt', [], 'id')"
    home-route="ketua-rt.dashboard"
    :user="$user ?? auth()->user()"
    :nav-items="$navItems"
>
    @yield('content')
</x-layouts.dashboard-shell>
