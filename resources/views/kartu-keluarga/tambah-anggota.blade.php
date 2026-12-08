@extends(auth()->user()?->role_user->value === 'KetuaRT' ? 'layouts.ketua-rt' : 'layouts.warga')

@section('title', 'Tambah Anggota KK')

@section('content')
    @php($isKetua = auth()->user()?->role_user->value === 'KetuaRT')
    <section class="mx-auto max-w-4xl space-y-5">
        <div class="border-b border-[#E2E8F0] pb-5">
            <p class="text-xs font-bold uppercase tracking-wider text-[#0B4677]">Pengajuan Penambahan Anggota</p>
            <h1 class="mt-1 text-2xl font-bold text-[#1E293B]">Tambah Anggota ke {{ $kartuKeluarga->nomor_kk ?: 'KK '.$kartuKeluarga->id_kk }}</h1>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
            <h2 class="font-bold text-[#1E293B]">Baca Dokumen Identitas</h2>
            <p class="mt-1 text-sm text-[#64748B]">OCR berfungsi sebagai pengisi awal. Semua hasil dapat diperiksa dan dikoreksi.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_220px_auto] sm:items-end">
                <div>
                    <label for="foto-anggota" class="mb-1 block text-sm font-semibold">Foto dokumen</label>
                    <input id="foto-anggota" type="file" accept="image/jpeg,image/png,image/webp" class="block min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis-dokumen-anggota" class="mb-1 block text-sm font-semibold">Jenis dokumen</label>
                    <select id="jenis-dokumen-anggota" class="min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3 text-sm">
                        <option value="">Pilih dokumen</option>
                        <option value="KTP">KTP</option>
                        <option value="SIM">SIM</option>
                        <option value="KTM">KTM</option>
                    </select>
                </div>
                <button id="tombol-ocr-anggota" type="button" class="min-h-11 rounded-xl bg-[#0B4677] px-4 text-sm font-bold text-white hover:bg-[#12385A]">
                    Proses OCR
                </button>
            </div>
            <p class="mt-3 text-xs text-[#64748B]">Pastikan foto sesuai dengan jenis OCR yang dipilih. Hasil OCR hanya sebagai saran dan tetap perlu diperiksa.</p>
            <p id="status-ocr-anggota" class="mt-2 text-sm text-[#64748B]" aria-live="polite"></p>
        </section>

        <form id="form-tambah-anggota" method="POST"
              action="{{ $isKetua ? route('ketua-rt.kk.anggota.store', $kartuKeluarga) : route('warga.kk.anggota.store', $kartuKeluarga) }}"
              class="space-y-5">
            @csrf
            <section class="rounded-2xl border border-[#E2E8F0] bg-white p-5">
                <h2 class="font-bold text-[#1E293B]">Data Anggota</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="sm:col-span-2 text-sm font-semibold">NIK
                        <input name="nik" value="{{ old('nik') }}" maxlength="16" inputmode="numeric" autocomplete="off" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold">Nama lengkap
                        <input name="nama_lengkap" value="{{ old('nama_lengkap') }}" maxlength="150" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold">Tempat lahir
                        <input name="tempat_lahir" value="{{ old('tempat_lahir') }}" maxlength="100" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold">Tanggal lahir
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                    </label>
                    <label class="text-sm font-semibold">Jenis kelamin
                        <select name="jenis_kelamin" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                            <option value="">Pilih</option>
                            <option value="Laki-laki" @selected(old('jenis_kelamin') === 'Laki-laki')>Laki-laki</option>
                            <option value="Perempuan" @selected(old('jenis_kelamin') === 'Perempuan')>Perempuan</option>
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Status perkawinan
                        <select name="status_perkawinan" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                            @foreach (['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'] as $status)
                                <option @selected(old('status_perkawinan') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold">Status hunian
                        <select name="status_hunian" required class="mt-1 min-h-11 w-full rounded-xl border border-[#E2E8F0] px-3">
                            @foreach (['Tetap' => 'Penduduk tetap', 'Kontrak' => 'Kontrak', 'Kos' => 'Kos'] as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('status_hunian') === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <input type="hidden" name="role_kk" value="Anggota">
                    <label class="sm:col-span-2 text-sm font-semibold">Alamat lengkap
                        <textarea name="alamat_lengkap" maxlength="1000" rows="3" class="mt-1 w-full rounded-xl border border-[#E2E8F0] px-3 py-2">{{ old('alamat_lengkap') }}</textarea>
                    </label>
                </div>
            </section>
            <button type="submit" data-cegah-ganda class="min-h-12 w-full rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">
                Kirim Pengajuan Anggota
            </button>
        </form>
    </section>
@endsection
