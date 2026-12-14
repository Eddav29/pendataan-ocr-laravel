@extends('layouts.publik')

@section('title', 'Pendataan Otomatis')

@section('content')
    @php
        $tahapAktif = ! $alamatDipilih
            ? 1
            : (! $statusHunian || (($statusHunian === 'Tetap' && ! $pilihan) || (in_array($statusHunian, ['Kos', 'Kontrak'], true) && ! $kategoriPenghuni)) || ($statusHunian === 'Tetap' && ! session('pendataan_otomatis.konfirmasi')) ? 2 : 4);
        $tahapan = [1 => 'Alamat', 2 => 'Hunian & KK', 3 => 'Identitas', 4 => 'Tinjau & kirim'];
    @endphp

    <section class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <a href="{{ route('beranda') }}" class="text-sm font-bold text-[#0B4677] hover:underline">&larr; Kembali ke beranda</a>
                <p class="mt-5 text-xs font-bold uppercase tracking-[0.16em] text-[#0B4677]">Pendataan Otomatis</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">Ajukan pendataan warga</h1>
                <p class="mt-3 max-w-2xl text-base leading-7 text-slate-600">Ikuti langkahnya, verifikasi hasil OCR, lalu kirim pengajuan untuk divalidasi Ketua RT.</p>
            </div>
            <span class="inline-flex min-h-9 items-center rounded-full bg-[#F5EBD8] px-3.5 py-1 text-xs font-bold text-[#0B4677]">Langkah {{ $tahapAktif }} dari 4</span>
        </div>
        @if (session('pengajuan_berhasil'))
            @php($pengajuanBerhasil = session('pengajuan_berhasil'))
            @php($kodePengajuan = (string) data_get($pengajuanBerhasil, 'kode_pengajuan'))
            @php($tokenPelacakan = (string) session('token_pelacakan'))
            <div class="mt-5 mb-8 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900" role="status">
                <p class="font-bold">Pengajuan berhasil dikirim.</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-emerald-200 bg-white/70 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Kode pengajuan</p>
                        <div class="mt-1 flex items-center gap-2">
                            <strong class="min-w-0 break-all text-sm">{{ $kodePengajuan }}</strong>
                            <button type="button" data-salin-nilai="{{ $kodePengajuan }}" class="shrink-0 rounded-lg border border-[#0B4677] px-2.5 py-1.5 text-xs font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Salin</button>
                        </div>
                    </div>
                    <div class="rounded-xl border border-emerald-200 bg-white/70 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Token akses</p>
                        <div class="mt-1 flex items-center gap-2">
                            <strong class="min-w-0 break-all text-sm tracking-widest" aria-label="Token akses disembunyikan">{{ str_repeat('*', 12) }}</strong>
                            <button type="button" data-salin-nilai="{{ $tokenPelacakan }}" class="shrink-0 rounded-lg border border-[#0B4677] px-2.5 py-1.5 text-xs font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Salin</button>
                        </div>
                    </div>
                </div>
                <p class="mt-3 text-xs">Simpan kode dan token ini dengan aman untuk melacak pengajuan.</p>
            </div>
        @endif

        @if ($errors->any())
            <div data-feedback-error class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                <p class="font-bold">Periksa kembali isian berikut:</p>
                <ul class="mt-2 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <ol class="mb-8 flex gap-2 overflow-x-auto pb-1" aria-label="Tahapan pendataan">
            @foreach ($tahapan as $nomor => $label)
                @php($selesai = $nomor < $tahapAktif)
                @php($aktif = $nomor === $tahapAktif)
                <li class="flex min-w-[9rem] flex-1 items-center gap-3 rounded-2xl border px-4 py-3 text-sm font-bold {{ $aktif ? 'border-[#0B4677] bg-[#F5EBD8] text-[#0B4677] shadow-sm' : ($selesai ? 'border-[#C7DBEA] bg-[#EAF2F8] text-[#0B4677]' : 'border-slate-200 bg-white text-slate-500') }}">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full {{ $aktif ? 'bg-[#0B4677] text-white' : ($selesai ? 'bg-white text-[#0B4677]' : 'bg-slate-100 text-slate-500') }}">{{ $selesai ? '✓' : $nomor }}</span>
                    <span class="whitespace-nowrap">{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div>
        @if (! $alamatDipilih)
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">1. Pilih alamat tempat tinggal</h2>
                <form method="POST" action="{{ route('pendataan-otomatis.pilih-alamat') }}" class="mt-5 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end" data-feedback-loading>
                    @csrf
                    <div>
                        <label for="id_wilayah" class="mb-2 block text-sm font-semibold text-slate-700">Alamat</label>
                        <select id="id_wilayah" name="id_wilayah" required class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-slate-950 focus:border-[#0B4677] focus:ring-2 focus:ring-[#0B4677]/20">
                            <option value="">Pilih alamat</option>
                            @foreach ($daftarAlamat as $wilayah)
                                <option value="{{ $wilayah->id_wilayah }}">{{ $wilayah->nama_jalan }} No. {{ $wilayah->nomor_rumah }}, RT {{ $wilayah->rt }}/RW {{ $wilayah->rw }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Lanjut</button>
                </form>
            </section>
        @elseif (! $statusHunian)
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">2. Pilih status hunian</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $alamatDipilih->nama_jalan }} No. {{ $alamatDipilih->nomor_rumah }}, RT {{ $alamatDipilih->rt }}/RW {{ $alamatDipilih->rw }}</p>
                <form method="POST" action="{{ route('pendataan-otomatis.pilih-status-hunian') }}" class="mt-5 grid gap-3 sm:grid-cols-3" data-feedback-loading>
                    @csrf
                    @foreach (['Tetap' => 'Penduduk tetap', 'Kos' => 'Penghuni kos', 'Kontrak' => 'Penghuni kontrakan'] as $nilai => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <input type="radio" name="status_hunian" value="{{ $nilai }}" required class="mt-1 size-4 accent-[#0B4677]">
                            <span><strong>{{ $label }}</strong></span>
                        </label>
                    @endforeach
                    <div class="flex flex-col gap-3 sm:col-span-3 sm:flex-row sm:justify-between">
                        <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-alamat') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Lanjut</button>
                    </div>
                </form>
            </section>
        @elseif (in_array($statusHunian, ['Kos', 'Kontrak'], true) && ! $kategoriPenghuni)
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">3. Pilih kategori penghuni</h2>
                <form method="POST" action="{{ route('pendataan-otomatis.pilih-kategori') }}" class="mt-5 grid gap-3 sm:grid-cols-2" data-feedback-loading>
                    @csrf
                    @foreach (['Mahasiswa' => 'Mahasiswa', 'Pekerja' => 'Pekerja'] as $nilai => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <input type="radio" name="kategori_penghuni" value="{{ $nilai }}" required class="mt-1 size-4 accent-[#0B4677]">
                            <span><strong>{{ $label }}</strong></span>
                        </label>
                    @endforeach
                    <div class="flex flex-col gap-3 sm:col-span-2 sm:flex-row sm:justify-between">
                        <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-status-hunian') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white">Lanjut</button>
                    </div>
                </form>
            </section>
        @elseif ($statusHunian === 'Tetap' && ! $pilihan)
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">2. Pilih keluarga</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $alamatDipilih->nama_jalan }} No. {{ $alamatDipilih->nomor_rumah }}, RT {{ $alamatDipilih->rt }}/RW {{ $alamatDipilih->rw }}</p>
                <form method="POST" action="{{ route('pendataan-otomatis.pilih-kk') }}" class="mt-5 grid gap-4" data-feedback-loading>
                    @csrf
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4">
                        <input type="radio" name="pilihan_kk" value="existing" required class="mt-1 size-4 accent-[#0B4677]">
                        <span class="min-w-0">
                            <strong>Tambah Anggota KK</strong>
                            @if ($daftarKK->isEmpty())
                                <span class="mt-1 block text-sm text-amber-700">Belum ada KK pada alamat ini.</span>
                            @else
                                <span class="mt-3 grid gap-2">
                                    @foreach ($daftarKK as $kk)
                                        <label class="flex cursor-pointer items-start gap-2 rounded-lg bg-slate-50 p-3 text-sm">
                                            <input type="radio" name="id_kk" value="{{ $kk->id_kk }}" class="mt-0.5 size-4 accent-[#0B4677]">
                                            <span>
                                                <strong>KK {{ $kk->nomor_kk ?: 'belum memiliki nomor KK' }}</strong>
                                                @foreach ($kk->anggota->where('role_kk', 'KepalaKeluarga') as $kepala)
                                                    <span class="block text-slate-600">Kepala keluarga: {{ $kepala->nama_lengkap }}</span>
                                                @endforeach
                                            </span>
                                        </label>
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4">
                        <input type="radio" name="pilihan_kk" value="baru" required class="mt-1 size-4 accent-[#0B4677]">
                        <span><strong>Buat KK Baru</strong><span class="mt-1 block text-sm text-slate-600">Mulai pengajuan tanpa memilih KK yang sudah ada.</span></span>
                    </label>
                    <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
                        <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-status-hunian') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="submit" class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Lanjut</button>
                    </div>
                </form>
            </section>
        @elseif ($statusHunian === 'Tetap' && ! session('pendataan_otomatis.konfirmasi'))
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h2 class="text-xl font-bold text-slate-950">Konfirmasi pilihan</h2>
                @if ($pilihan === 'existing')
                    <p class="mt-2 text-sm text-slate-600">KK tujuan: <strong>{{ $kkDipilih?->nomor_kk ?: 'Belum memiliki nomor KK' }}</strong></p>
                    <form method="POST" action="{{ route('pendataan-otomatis.konfirmasi-kk') }}" class="mt-5" data-feedback-loading>
                        @csrf
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <input type="checkbox" name="konfirmasi_keanggotaan" value="on" required class="mt-1 size-4 accent-[#0B4677]">
                            <span>Saya mengonfirmasi bahwa saya adalah anggota keluarga pada KK yang dipilih.</span>
                        </label>
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:justify-between">
                            <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-kk') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                            <button type="submit" class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Konfirmasi & lanjut</button>
                        </div>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-600">Anda akan membuat pengajuan KK baru.</p>
                    <form method="POST" action="{{ route('pendataan-otomatis.konfirmasi-kk') }}" class="mt-5" data-feedback-loading>
                        @csrf
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:justify-between">
                            <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-kk') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                            <button type="submit" class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Lanjut tanpa KK</button>
                        </div>
                    </form>
                @endif
            </section>
        @else
            <form id="form-pendataan-otomatis" method="POST" action="{{ route('pendataan-otomatis.kirim') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                @csrf
                <input type="hidden" name="id_wilayah" value="{{ $alamatDipilih->id_wilayah }}">
                <input type="hidden" name="status_hunian" value="{{ $statusHunian }}">
                @if ($kategoriPenghuni)
                    <input type="hidden" name="kategori_penghuni" value="{{ $kategoriPenghuni }}">
                @endif
                @if ($statusHunian === 'Tetap')
                    <input type="hidden" name="pilihan_kk" value="{{ $pilihan }}">
                @endif
                @if ($pilihan === 'existing')
                    <input type="hidden" name="id_kk" value="{{ $kkDipilih->id_kk }}">
                @endif

                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-xl font-bold text-slate-950">3. Identitas dokumen</h2>
                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="jenis_dokumen" class="mb-2 block text-sm font-semibold">Jenis Dokumen</label>
                            <select id="jenis_dokumen" name="jenis_dokumen" required class="min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                <option value="">Pilih dokumen</option>
                                <option value="KTP">KTP</option>
                                <option value="SIM">SIM</option>
                                <option value="KTM">KTM Polinema</option>
                            </select>
                        </div>
                        <div>
                            <label for="foto" class="mb-2 block text-sm font-semibold">Foto / Gambar Dokumen</label>
                            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button id="tombol-ocr" type="button" class="mt-4 min-h-12 rounded-xl border border-[#0B4677] px-5 font-bold text-[#0B4677] hover:bg-[#EAF2F8]">Ekstrak dengan OCR</button>
                    <p class="mt-3 text-xs text-slate-600">Pastikan foto sesuai dengan jenis OCR yang dipilih. Hasil OCR hanya sebagai saran dan tetap perlu diperiksa.</p>
                    <p id="status-ocr" class="mt-2 text-sm text-slate-600" aria-live="polite"></p>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-xl font-bold text-slate-950">4. Periksa data identitas</h2>
                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        @if ($pilihan === 'baru')
                            <label class="md:col-span-2">Nomor KK baru <span class="font-normal text-slate-600">(opsional, 16 digit)</span>
                                <input type="text" name="nomor_kk" inputmode="numeric" maxlength="16" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                <span class="mt-2 block text-sm text-amber-700">Nomor dapat dilengkapi kemudian. Jika dikosongkan, sampaikan kepada Ketua RT saat pengajuan diproses.</span>
                            </label>
                        @endif
                        <label>NIK <span class="text-xs font-normal text-slate-500">(opsional, wajib untuk KTP)</span>
                            <input type="text" name="nik" inputmode="numeric" maxlength="16" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                        </label>

                        <label>Nama lengkap<input type="text" name="nama_lengkap" maxlength="150" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                        <label>Tempat lahir<input type="text" name="tempat_lahir" maxlength="100" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                        <label>Tanggal lahir<input type="date" name="tanggal_lahir" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                        <label>Jenis kelamin<select name="jenis_kelamin" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"><option value="">Pilih</option><option>Laki-laki</option><option>Perempuan</option></select></label>
                        <label>Status perkawinan<select name="status_perkawinan" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"><option value="">Pilih</option><option>Belum Kawin</option><option>Kawin</option><option>Cerai Hidup</option><option>Cerai Mati</option></select></label>
                        <label>Status hunian
                            <input type="text" value="{{ $statusHunian }}" readonly class="mt-1 min-h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4">
                        </label>
                        @if ($statusHunian === 'Tetap')
                            <label>Peran dalam KK<select name="role_kk" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"><option value="">Pilih</option><option value="KepalaKeluarga">Kepala keluarga</option><option value="Anggota">Anggota</option></select></label>
                        @else
                            <input type="hidden" name="role_kk" value="">
                            @if ($kategoriPenghuni)
                                <label>Kategori penghuni
                                    <input type="text" value="{{ $kategoriPenghuni }}" readonly class="mt-1 min-h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4">
                                </label>
                            @endif
                        @endif
                        <div id="field-kampus">
                            <label>Organisasi/Perusahaan/Universitas
                                <input type="text" name="kampus" maxlength="150" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        @if ($kategoriPenghuni === 'Mahasiswa')
                            <div id="field-program-studi">
                                <label>Program studi
                                    <input type="text" name="program_studi" maxlength="150" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                                </label>
                            </div>
                        @endif
                        <div id="field-pekerjaan">
                            <label>Pekerjaan
                                <input type="text" name="pekerjaan" maxlength="150" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        @if ($kategoriPenghuni === 'Pekerja')
                            <label>Organisasi / perusahaan
                                <input type="text" name="organisasi_perusahaan" maxlength="150" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        @endif
                        @if (in_array($statusHunian, ['Kos', 'Kontrak'], true))
                            <label>Keterangan kamar
                                <input type="text" name="keterangan_kamar" maxlength="100" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        @endif
                        <div id="field-golongan-darah">
                            <label>Golongan darah
                                <select name="golongan_darah" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"><option value="">Tidak diketahui</option><option>A</option><option>B</option><option>AB</option><option>O</option><option>-</option></select>
                            </label>
                        </div>
                        <div id="field-kewarganegaraan">
                            <label>Kewarganegaraan
                                <select name="kewarganegaraan" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"><option value="">Pilih</option><option>WNI</option><option>WNA</option></select>
                            </label>
                        </div>
                        <div id="field-nim">
                            <label>NIM
                                <input type="text" name="nim" maxlength="20" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        <div id="field-nomor-sim">
                            <label>Nomor SIM
                                <input type="text" name="nomor_sim" maxlength="50" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        <div id="field-golongan-sim">
                            <label>Kelas SIM
                                <input type="text" name="golongan_sim" maxlength="10" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        <div id="field-jurusan">
                            <label>Jurusan
                                <input type="text" name="jurusan" maxlength="150" class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4">
                            </label>
                        </div>
                        <label id="field-alamat-domisili" class="md:col-span-2">Alamat domisili
                            <textarea name="alamat_lengkap" maxlength="1000" rows="3" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3"></textarea>
                            <span class="mt-1 block text-xs font-normal text-slate-500">Alamat tempat tinggal saat ini; berbeda dari alamat yang tercantum pada KTP.</span>
                        </label>
                        <label id="field-alamat-ktp" class="md:col-span-2">Alamat pada KTP
                            <textarea id="alamat_ktp" name="alamat_ktp" maxlength="2000" rows="3" class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3" placeholder="Alamat hasil OCR dapat dikoreksi"></textarea>
                        </label>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="text-xl font-bold text-slate-950">5. Akun & tinjau akhir</h2>
                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <label>Email<input type="email" name="email" autocomplete="email" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                        <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                        <label>Konfirmasi Password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required class="mt-1 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                    </div>
                </section>

                <div class="flex flex-col gap-3 sm:flex-row sm:justify-between">
                    <button type="submit" formnovalidate formaction="{{ route('pendataan-otomatis.kembali-konfirmasi') }}" class="min-h-12 rounded-xl border border-slate-300 px-5 font-bold text-slate-700 hover:bg-slate-50">Kembali</button>
                    <button type="submit" data-cegah-ganda class="min-h-12 rounded-xl bg-[#0B4677] px-5 font-bold text-white hover:bg-[#12385A]">Kirim Pengajuan</button>
                </div>
            </form>
        @endif
            </div>

            <aside class="h-fit rounded-3xl border border-[#E8D9BC] bg-[#F5EBD8]/60 p-5 lg:sticky lg:top-24" aria-label="Ringkasan pilihan">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#0B4677]">Ringkasan</p>
                <h2 class="mt-2 text-lg font-bold text-slate-950">Pilihan Anda</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div><dt class="text-slate-600">Alamat</dt><dd class="mt-1 font-semibold text-slate-950">{{ $alamatDipilih ? $alamatDipilih->nama_jalan.' No. '.$alamatDipilih->nomor_rumah : 'Belum dipilih' }}</dd></div>
                    <div><dt class="text-slate-600">Status hunian</dt><dd class="mt-1 font-semibold text-slate-950">{{ $statusHunian ?: 'Belum dipilih' }}</dd></div>
                    @if ($kategoriPenghuni)<div><dt class="text-slate-600">Kategori</dt><dd class="mt-1 font-semibold text-slate-950">{{ $kategoriPenghuni }}</dd></div>@endif
                    @if ($pilihan)<div><dt class="text-slate-600">Tujuan KK</dt><dd class="mt-1 font-semibold text-slate-950">{{ $pilihan === 'existing' ? ($kkDipilih?->nomor_kk ?: 'KK tersedia') : 'KK baru' }}</dd></div>@endif
                </dl>
                <div class="mt-6 border-t border-[#E8D9BC] pt-4 text-sm text-slate-700"><span class="font-bold text-[#0B4677]">Tahap {{ $tahapAktif }}</span> dari 4 sedang dikerjakan.</div>
            </aside>
        </div>
    </section>
@endsection
