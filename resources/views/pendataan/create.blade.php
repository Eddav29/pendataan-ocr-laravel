<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendataan Warga</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <main class="mx-auto max-w-5xl px-4 py-8">
        <div class="mb-6">
            <a href="{{ route('beranda') }}" class="text-sm font-semibold text-blue-700">&larr; Beranda</a>
            <h1 class="mt-2 text-3xl font-bold">Pendataan Warga</h1>
            <p class="mt-1 text-slate-600">Pilih alamat, pilih atau buat KK, lalu kirim pengajuan untuk divalidasi Ketua RT.</p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-700">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-xl font-semibold">1. Pilih alamat wilayah</h2>
            <form method="GET" action="{{ route('pendataan.create') }}" class="flex flex-col gap-3 sm:flex-row">
                <label class="sr-only" for="alamat">Alamat</label>
                <select id="alamat" name="alamat" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2" required>
                    <option value="">-- Pilih alamat --</option>
                    @foreach ($daftarAlamat as $wilayah)
                        <option value="{{ $wilayah->id_wilayah }}" @selected($alamatDipilih?->id_wilayah === $wilayah->id_wilayah)>
                            {{ $wilayah->nama_jalan }} No. {{ $wilayah->nomor_rumah }},
                            RT {{ $wilayah->rt }}/RW {{ $wilayah->rw }}
                        </option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-slate-900 px-5 py-2 font-semibold text-white" type="submit">Tampilkan KK</button>
            </form>
        </section>

        @if ($alamatDipilih)
            <form method="POST" action="{{ route('pendataan.store') }}" class="space-y-6">
                @csrf
                <input type="hidden" name="id_wilayah" value="{{ $alamatDipilih->id_wilayah }}">

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-xl font-semibold">2. Pilih KK atau buat KK baru</h2>
                    <p class="mb-4 text-sm text-slate-600">
                        Daftar KK hanya berasal dari alamat {{ $alamatDipilih->nama_jalan }} No. {{ $alamatDipilih->nomor_rumah }}.
                    </p>

                    <label class="mb-3 flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <input type="radio" name="pilihan_kk" value="existing" class="mt-1" required>
                        <span>
                            <strong>Bergabung dengan KK yang tersedia</strong>
                            @if ($daftarKK->isEmpty())
                                <span class="block text-sm text-amber-700">Belum ada KK pada alamat ini.</span>
                            @else
                                <span class="mt-2 block space-y-2">
                                    @foreach ($daftarKK as $kk)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="radio" name="id_kk" value="{{ $kk->id_kk }}">
                                            <span>KK {{ $kk->nomor_kk ?? 'belum memiliki nomor KK' }}</span>
                                        </label>
                                    @endforeach
                                </span>
                            @endif
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <input type="radio" name="pilihan_kk" value="baru" class="mt-1" required>
                        <span class="w-full">
                            <strong>Buat KK baru</strong>
                            <input type="text" name="nomor_kk" inputmode="numeric" maxlength="16" placeholder="Nomor KK baru (opsional, 16 digit)"
                                   class="mt-3 block w-full rounded-lg border border-slate-300 px-3 py-2">
                            <span class="mt-2 block text-sm text-amber-700">Nomor dapat dilengkapi kemudian. Jika dikosongkan, ingatkan Ketua RT saat pengajuan diproses.</span>
                        </span>
                    </label>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="mb-4 text-xl font-semibold">3. Isi data identitas</h2>
                    <div class="grid gap-4 md:grid-cols-2">
                        <label class="md:col-span-2">NIK
                            <input type="text" name="nik" maxlength="16" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Nama lengkap
                            <input type="text" name="nama_lengkap" maxlength="150" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Tempat lahir
                            <input type="text" name="tempat_lahir" maxlength="100" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Tanggal lahir
                            <input type="date" name="tanggal_lahir" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Jenis kelamin
                            <select name="jenis_kelamin" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Pilih</option>
                                <option>Laki-laki</option>
                                <option>Perempuan</option>
                            </select>
                        </label>
                        <label>Status perkawinan
                            <select name="status_perkawinan" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Pilih</option>
                                <option>Belum Kawin</option>
                                <option>Kawin</option>
                                <option>Cerai Hidup</option>
                                <option>Cerai Mati</option>
                            </select>
                        </label>
                        <label>Status hunian
                            <select name="status_hunian" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Pilih</option>
                                <option value="Tetap">Penduduk tetap</option>
                                <option value="Kontrak">Kontrak rumah</option>
                                <option value="Kos">Kos/kamar</option>
                            </select>
                        </label>
                        <label>Peran dalam KK
                            <select name="role_kk" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Pilih</option>
                                <option value="KepalaKeluarga">Kepala keluarga</option>
                                <option value="Anggota">Anggota</option>
                            </select>
                        </label>
                        <label>Golongan darah
                            <select name="golongan_darah" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Tidak diketahui</option>
                                <option>A</option><option>B</option><option>AB</option><option>O</option><option>-</option>
                            </select>
                        </label>
                        <label>Kewarganegaraan
                            <select name="kewarganegaraan" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                                <option value="">Pilih</option><option value="WNI">WNI</option><option value="WNA">WNA</option>
                            </select>
                        </label>
                        <label>Berlaku sampai
                            <input type="date" name="berlaku_sampai" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>NIM
                            <input type="text" name="nim" maxlength="20" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Nomor SIM
                            <input type="text" name="nomor_sim" maxlength="50" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Jurusan
                            <input type="text" name="jurusan" maxlength="150" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label>Kampus
                            <input type="text" name="kampus" maxlength="150" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                        <label class="md:col-span-2">Alamat lengkap
                            <textarea name="alamat_lengkap" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"
                                      placeholder="Jalan, nomor, RT/RW, Kelurahan, Kecamatan, Kota, Provinsi"></textarea>
                        </label>
                        <label class="md:col-span-2">Alamat pada kartu identitas
                            <textarea name="alamat_kartu" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </label>
                        <label class="md:col-span-2">Keterangan kamar (Kos)
                            <input type="text" name="keterangan_kamar" maxlength="100" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2">
                        </label>
                    </div>
                </section>

                <button type="submit" class="w-full rounded-xl bg-blue-700 px-5 py-3 font-bold text-white hover:bg-blue-800">
                    Kirim Pengajuan
                </button>
            </form>
        @endif
    </main>
</body>
</html>
