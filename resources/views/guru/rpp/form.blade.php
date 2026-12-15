{{--
    Fitur: PBI-6 Kelola RPP. Formulir Unggah RPP (panel kiri mockup Gambar 17), dipakai ulang untuk Ubah RPP.
    Butuh: $rpp (null saat unggah baru), $daftarKelas.
    Panel kanan "Hasil pembacaan RPP" dan stepper dikesampingkan bersama fitur Excel.
--}}
@php
    $sedangUbah = $rpp !== null;
    $judulHalaman = $sedangUbah ? 'Ubah RPP' : 'Unggah RPP';
    $aksi = $sedangUbah ? route('guru.rpp.update', $rpp) : route('guru.rpp.store');

    $nilaiKelas = old('kelas_id', $rpp?->kelas_id);
    $nilaiJudul = old('judul', $rpp?->judul);
    $nilaiJenis = old('jenis', $rpp?->jenis);
    $nilaiMulai = old('tanggal_mulai', $rpp?->tanggal_mulai?->toDateString());
    $nilaiSelesai = old('tanggal_selesai', $rpp?->tanggal_selesai?->toDateString());

    $kelasLabel = 'mb-2 block text-sm font-semibold text-gray-900';
    $kelasKontrol = 'block w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 focus:border-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-200';
    $kelasKontrolSalah = 'border-red-400 bg-red-50';
    $kelasSalah = 'mt-1.5 text-xs text-red-600';
    $gaya = fn (string $kolom) => $kelasKontrol.($errors->has($kolom) ? ' '.$kelasKontrolSalah : '');
@endphp
<x-layouts.app :title="$judulHalaman">
    <nav aria-label="Breadcrumb" class="text-sm text-gray-500">
        <a href="{{ route('guru.rpp.index') }}" class="hover:text-indigo-800 hover:underline">RPP</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page">{{ $judulHalaman }}</span>
    </nav>

    <h1 class="mt-2 text-2xl font-semibold">RPP &amp; Capaian Pembelajaran</h1>

    @if ($daftarKelas->isEmpty())
        <p class="mt-6 max-w-xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" dusk="tanpa-kelas">
            Anda belum mengampu kelas. Hubungi Admin untuk penugasan kelas sebelum mengunggah RPP.
        </p>
    @endif

    <form method="POST" action="{{ $aksi }}" enctype="multipart/form-data" novalidate dusk="form-rpp"
        class="mt-6 max-w-xl rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
        @csrf
        @if ($sedangUbah)
            @method('PUT')
        @endif

        <h2 class="text-lg font-semibold">{{ $judulHalaman }}</h2>

        {{-- Area unggah --}}
        <div class="mt-4">
            <div id="area-unggah" dusk="area-unggah"
                class="flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-indigo-300 bg-indigo-50/40 px-4 py-8 text-center transition-colors data-[seret]:border-indigo-600 data-[seret]:bg-indigo-50 @error('berkas') border-red-400 @enderror">
                <svg class="h-8 w-8 text-indigo-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V5m0 0-4 4m4-4 4 4M5 16v2.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V16" />
                </svg>
                <p class="text-sm font-semibold text-gray-900">
                    Seret file ke sini atau
                    <label for="berkas" class="cursor-pointer text-indigo-800 underline focus-within:outline">pilih file</label>
                </p>
                <p class="text-xs text-gray-500">Khusus file PDF, maksimal 10 MB</p>
                <input id="berkas" name="berkas" type="file" accept="application/pdf,.pdf" class="sr-only" dusk="input-berkas"
                    @error('berkas') aria-invalid="true" aria-describedby="galat-berkas" @enderror>
            </div>

            <p id="nama-berkas" dusk="nama-berkas" class="mt-2 flex items-center gap-2 text-sm text-gray-700" aria-live="polite">
                @if ($sedangUbah)
                    <span class="text-gray-500">File saat ini:</span>
                    <span class="font-medium">{{ $rpp->nama_file }}</span>
                    <span class="text-xs text-gray-500">(kosongkan jika tidak diganti)</span>
                @endif
            </p>
            @error('berkas')
                <p id="galat-berkas" class="{{ $kelasSalah }}" dusk="galat-berkas">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5">
            <label for="kelas_id" class="{{ $kelasLabel }}">Kelas</label>
            <select id="kelas_id" name="kelas_id" required class="{{ $gaya('kelas_id') }}" dusk="kelas_id">
                <option value="">Pilih kelas</option>
                @foreach ($daftarKelas as $kelas)
                    <option value="{{ $kelas->id }}" @selected((string) $nilaiKelas === (string) $kelas->id)>
                        {{ $kelas->kelompok }} {{ $kelas->nama_kelas }} · {{ $kelas->tahun_ajaran }}
                    </option>
                @endforeach
            </select>
            @error('kelas_id')
                <p class="{{ $kelasSalah }}" dusk="galat-kelas_id">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-5">
            <label for="jenis" class="{{ $kelasLabel }}">Jenis</label>
            <select id="jenis" name="jenis" required class="{{ $gaya('jenis') }}" dusk="jenis">
                <option value="">Pilih jenis</option>
                <option value="RPPH" @selected($nilaiJenis === 'RPPH')>RPPH (harian)</option>
                <option value="RPPM" @selected($nilaiJenis === 'RPPM')>RPPM (mingguan)</option>
            </select>
            @error('jenis')
                <p class="{{ $kelasSalah }}" dusk="galat-jenis">{{ $message }}</p>
            @enderror
        </div>

        <fieldset class="mt-5">
            <legend class="{{ $kelasLabel }}">Periode berlaku</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-xs text-gray-600">Tanggal mulai (hari/bulan/tahun)</label>
                    <input id="tanggal_mulai" name="tanggal_mulai" type="date" lang="id" required value="{{ $nilaiMulai }}"
                        class="{{ $gaya('tanggal_mulai') }}" dusk="tanggal_mulai">
                    @error('tanggal_mulai')
                        <p class="{{ $kelasSalah }}" dusk="galat-tanggal_mulai">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-xs text-gray-600">Tanggal selesai (hari/bulan/tahun)</label>
                    <input id="tanggal_selesai" name="tanggal_selesai" type="date" lang="id" required value="{{ $nilaiSelesai }}"
                        class="{{ $gaya('tanggal_selesai') }}" dusk="tanggal_selesai">
                    @error('tanggal_selesai')
                        <p class="{{ $kelasSalah }}" dusk="galat-tanggal_selesai">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </fieldset>

        <div class="mt-5">
            <label for="judul" class="{{ $kelasLabel }}">Tema</label>
            <input id="judul" name="judul" type="text" maxlength="150" required autocomplete="off" value="{{ $nilaiJudul }}"
                placeholder="Contoh: Tanaman di Sekitarku" class="{{ $gaya('judul') }}" dusk="judul">
            @error('judul')
                <p class="{{ $kelasSalah }}" dusk="galat-judul">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('guru.rpp.index') }}" dusk="tombol-batal"
                class="rounded-lg border border-indigo-900 px-5 py-2.5 text-center text-sm font-semibold text-indigo-900 hover:bg-indigo-50">Batal</a>
            <button type="submit" dusk="tombol-simpan" @disabled($daftarKelas->isEmpty())
                class="rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50">Simpan RPP</button>
        </div>
    </form>

    <script>
        (() => {
            const area = document.getElementById('area-unggah');
            const input = document.getElementById('berkas');
            const nama = document.getElementById('nama-berkas');
            const awal = nama.innerHTML;

            const tampilkan = () => {
                const berkas = input.files[0];
                if (!berkas) {
                    nama.innerHTML = awal;
                    return;
                }
                nama.textContent = '';
                const teks = document.createElement('span');
                teks.className = 'font-medium';
                teks.textContent = berkas.name;
                nama.append(teks);
                if (!/\.pdf$/i.test(berkas.name)) {
                    const galat = document.createElement('span');
                    galat.className = 'text-xs text-red-600';
                    galat.textContent = 'File harus berformat PDF.';
                    nama.append(galat);
                }
            };

            input.addEventListener('change', tampilkan);

            ['dragenter', 'dragover'].forEach((nm) => area.addEventListener(nm, (e) => {
                e.preventDefault();
                area.toggleAttribute('data-seret', true);
            }));
            ['dragleave', 'drop'].forEach((nm) => area.addEventListener(nm, (e) => {
                e.preventDefault();
                area.removeAttribute('data-seret');
            }));
            area.addEventListener('drop', (e) => {
                if (e.dataTransfer.files.length) {
                    // Satu RPP satu file: hanya file pertama yang dipakai.
                    const daftar = new DataTransfer();
                    daftar.items.add(e.dataTransfer.files[0]);
                    input.files = daftar.files;
                    tampilkan();
                }
            });
        })();
    </script>
</x-layouts.app>
