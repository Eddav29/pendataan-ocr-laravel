@extends('layouts.ketua-rt')

@section('title', $penduduk ? 'Edit Penduduk' : 'Tambah Penduduk')

@section('content')
    @php($edit = $penduduk !== null)
    <section class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Data Penduduk</p>
                <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">{{ $edit ? 'Edit Penduduk' : 'Tambah Penduduk' }}</h1>
                <p class="mt-1 text-sm text-[#64748B]">{{ $edit ? 'NIK, KK, dan peran KK tidak dapat diubah dari halaman ini.' : 'Tambahkan data resmi dengan validasi wilayah dan KK di server.' }}</p>
            </div>
            <a href="{{ route('ketua-rt.dashboard', ['bagian' => 'penduduk']) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#E2E8F0] px-4 text-sm font-semibold text-[#0B4677]">Kembali</a>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ $edit ? route('ketua-rt.penduduk.update', $penduduk) : route('ketua-rt.penduduk.store') }}" class="space-y-5">
            @csrf
            @if ($edit) @method('PUT') @endif
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[#1E293B]">Identitas dasar</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="sm:col-span-2 text-sm font-semibold">NIK {{ $edit ? '(tidak dapat diubah)' : '' }}
                        @if ($edit)<p class="mt-1 rounded-xl bg-slate-50 px-3 py-2 font-mono text-sm font-normal text-[#64748B]">{{ \App\Support\Masker::nik($penduduk->nik) }}</p><input type="hidden" name="nik" value="{{ $penduduk->nik }}">@else<input name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 font-mono text-sm">@endif
                    </label>
                    <label class="text-sm font-semibold">Nama lengkap<input name="nama_lengkap" value="{{ old('nama_lengkap', $penduduk?->nama_lengkap) }}" maxlength="150" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Tempat lahir<input name="tempat_lahir" value="{{ old('tempat_lahir', $penduduk?->tempat_lahir) }}" maxlength="100" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Tanggal lahir<input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $penduduk?->tanggal_lahir?->format('Y-m-d')) }}" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Jenis kelamin<select name="jenis_kelamin" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Pilih</option>@foreach (\App\Enums\JenisKelamin::cases() as $option)<option value="{{ $option->value }}" @selected(old('jenis_kelamin', $penduduk?->jenis_kelamin?->value) === $option->value)>{{ $option->value }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Status perkawinan<select name="status_perkawinan" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Pilih</option>@foreach (\App\Enums\StatusPerkawinan::cases() as $option)<option value="{{ $option->value }}" @selected(old('status_perkawinan', $penduduk?->status_perkawinan?->value) === $option->value)>{{ $option->value }}</option>@endforeach</select></label>
                </div>
            </section>

            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[#1E293B]">Hunian dan wilayah</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Wilayah<select name="id_wilayah" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Pilih wilayah</option>@foreach ($daftarWilayah as $wilayah)<option value="{{ $wilayah->id_wilayah }}" @selected((string) old('id_wilayah', $penduduk?->id_wilayah) === (string) $wilayah->id_wilayah)>{{ $wilayah->nama_jalan }} No. {{ $wilayah->nomor_rumah }} (Blok {{ $wilayah->blok }})</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Status hunian<select name="status_hunian" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm">@foreach (\App\Enums\StatusHunian::cases() as $option)<option value="{{ $option->value }}" @selected(old('status_hunian', $penduduk?->status_hunian?->value) === $option->value)>{{ $option->value }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Kartu Keluarga <span class="font-normal text-[#64748B]">{{ $edit ? '(tidak dapat diubah)' : '' }}</span><select name="id_kk" @disabled($edit) class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">{{ $edit ? 'KK saat ini: '.($penduduk->kartuKeluarga?->nomor_kk ?: 'belum bernomor') : 'Pilih KK' }}</option>@foreach ($daftarKk as $kk)<option value="{{ $kk->id_kk }}" @selected((string) old('id_kk', $penduduk?->id_kk) === (string) $kk->id_kk)>{{ $kk->nomor_kk ?: 'Belum bernomor' }} — {{ $kk->wilayah?->nama_jalan }} No. {{ $kk->wilayah?->nomor_rumah }}</option>@endforeach</select>@if($edit)<input type="hidden" name="id_kk" value="{{ $penduduk->id_kk }}">@endif</label>
                    <label class="text-sm font-semibold">Peran dalam KK <span class="font-normal text-[#64748B]">{{ $edit ? '(tidak dapat diubah)' : '' }}</span><select name="role_kk" @disabled($edit) class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Pilih</option>@foreach (\App\Enums\RoleKk::cases() as $option)<option value="{{ $option->value }}" @selected(old('role_kk', $penduduk?->role_kk?->value) === $option->value)>{{ $option->value === 'KepalaKeluarga' ? 'Kepala Keluarga' : 'Anggota' }}</option>@endforeach</select>@if($edit)<input type="hidden" name="role_kk" value="{{ $penduduk->role_kk?->value }}">@endif</label>
                    <label class="text-sm font-semibold">Kategori penghuni<select name="kategori_penghuni" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Tidak ditentukan</option><option value="Mahasiswa" @selected(old('kategori_penghuni', $penduduk?->kategori_penghuni?->value) === 'Mahasiswa')>Mahasiswa</option><option value="Pekerja" @selected(old('kategori_penghuni', $penduduk?->kategori_penghuni?->value) === 'Pekerja')>Pekerja</option></select></label>
                    <label class="text-sm font-semibold">Keterangan kamar<input name="keterangan_kamar" value="{{ old('keterangan_kamar', $penduduk?->keterangan_kamar) }}" maxlength="100" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                </div>
            </section>

            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-bold text-[#1E293B]">Data dokumen dan alamat</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Golongan darah<select name="golongan_darah" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Tidak diketahui</option>@foreach(['A','B','AB','O','-'] as $option)<option value="{{ $option }}" @selected(old('golongan_darah', $penduduk?->golongan_darah) === $option)>{{ $option }}</option>@endforeach</select></label>
                    <label class="text-sm font-semibold">Kewarganegaraan<select name="kewarganegaraan" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] bg-white px-3 text-sm"><option value="">Pilih</option><option value="WNI" @selected(old('kewarganegaraan', $penduduk?->kewarganegaraan) === 'WNI')>WNI</option><option value="WNA" @selected(old('kewarganegaraan', $penduduk?->kewarganegaraan) === 'WNA')>WNA</option></select></label>
                    <label class="text-sm font-semibold">NIM<input name="nim" value="{{ old('nim', $penduduk?->nim) }}" maxlength="20" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Jurusan<input name="jurusan" value="{{ old('jurusan', $penduduk?->jurusan) }}" maxlength="150" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Nomor SIM<input name="nomor_sim" value="{{ old('nomor_sim', $penduduk?->nomor_sim) }}" maxlength="50" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Golongan SIM<input name="golongan_sim" value="{{ old('golongan_sim', $penduduk?->golongan_sim) }}" maxlength="20" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Pekerjaan<input name="pekerjaan" value="{{ old('pekerjaan', $penduduk?->pekerjaan) }}" maxlength="150" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="text-sm font-semibold">Organisasi/Perusahaan/Universitas<input name="organisasi_perusahaan" value="{{ old('organisasi_perusahaan', $penduduk?->organisasi_perusahaan) }}" maxlength="150" class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm"></label>
                    <label class="sm:col-span-2 text-sm font-semibold">Alamat lengkap<textarea name="alamat_lengkap" rows="3" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">{{ old('alamat_lengkap', $penduduk?->alamat_lengkap) }}</textarea></label>
                    <label class="sm:col-span-2 text-sm font-semibold">Alamat pada kartu identitas<textarea name="alamat_kartu" rows="3" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">{{ old('alamat_kartu', $penduduk?->alamat_kartu) }}</textarea></label>
                </div>
            </section>

            <button type="submit" data-cegah-ganda class="min-h-11 w-full rounded-xl bg-[#0B4677] px-5 py-3 text-sm font-bold text-white hover:bg-[#12385A]">{{ $edit ? 'Simpan perubahan' : 'Tambah penduduk' }}</button>
        </form>
    </section>
@endsection
