{{--
    PBI-18 Formulir Catat / Ubah Evaluasi Tindak Lanjut.
    Butuh: $tindakLanjut (dengan alternatif.anak.kelas, alternatif.strategi, observasi), $evaluasi (null saat catat),
    $bisaMenyelesaikan, $ringkasanRespons (jumlah, awal, terakhir, sebaran).
--}}
@php
    extract(require resource_path('views/guru/evaluasi-tindak-lanjut/_gaya.php'));

    $anak = $tindakLanjut->alternatif->anak;
    $modeUbah = $evaluasi !== null;
    $judul = $modeUbah ? 'Ubah Evaluasi Tindak Lanjut' : 'Catat Evaluasi Tindak Lanjut';
    $urlKembali = route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut);

    $nilaiTanggal = old('tanggal', $evaluasi?->tanggal?->toDateString() ?? now()->toDateString());
    $nilaiKesimpulan = old('kesimpulan', $evaluasi?->kesimpulan);
    $nilaiCatatan = old('catatan', $evaluasi?->catatan ?? '');
    $nilaiSelesai = (bool) old('tandai_selesai', $modeUbah && $bisaMenyelesaikan && $tindakLanjut->status === 'selesai');

    $pilihanKesimpulan = [
        'dilanjutkan' => ['ikon' => '▷', 'warna' => 'bg-emerald-100 text-emerald-800', 'keterangan' => 'Strategi memberi hasil baik, tetap dipakai di kegiatan berikutnya.'],
        'diubah' => ['ikon' => '↻', 'warna' => 'bg-amber-100 text-amber-800', 'keterangan' => 'Strategi perlu disesuaikan. Anda akan diarahkan memilih alternatif strategi lain.'],
        'dihentikan' => ['ikon' => '■', 'warna' => 'bg-red-100 text-red-700', 'keterangan' => 'Strategi tidak dipakai lagi. Status tindak lanjut otomatis menjadi Selesai.'],
    ];

    $jumlahObservasi = $ringkasanRespons['jumlah'];
    $awal = $ringkasanRespons['awal'];
    $terakhir = $ringkasanRespons['terakhir'];
@endphp
<x-layouts.app :title="$judul">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">{{ $judul }}</h1>
            <p class="mt-1 text-sm text-gray-600">
                Tulis kesimpulan berdasarkan observasi lanjutan yang sudah ditautkan.
                <span class="text-gray-400" title="{{ $keteranganBandingkan }}">Lihat perbandingan respons (segera hadir)</span>
            </p>
        </div>
        <div class="flex shrink-0 gap-2">
            <a href="{{ $urlKembali }}" dusk="tombol-batal" class="{{ $tombolGaris }}">Batal</a>
            <button type="submit" form="form-evaluasi" dusk="tombol-simpan" class="{{ $tombolUtama }}">Simpan Evaluasi</button>
        </div>
    </div>

    @if ($errors->any())
        <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Periksa kembali isian yang ditandai.</p>
    @endif

    <form id="form-evaluasi" method="POST"
        action="{{ $modeUbah ? route('guru.evaluasi-tindak-lanjut.update', $evaluasi) : route('guru.evaluasi-tindak-lanjut.store', $tindakLanjut) }}"
        class="mt-6 grid gap-6 lg:grid-cols-2">
        @csrf
        @if ($modeUbah)
            @method('PUT')
        @endif

        <div class="space-y-5 {{ $kelasKartu }} p-5">
            <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 px-4 py-3">
                <p class="{{ $kelasInfoLabel }} text-indigo-900">Tindak lanjut yang dievaluasi</p>
                <p class="mt-1 font-semibold text-gray-900">{{ $anak->nama }} · {{ $anak->kelas->kelompok }} {{ $anak->kelas->nama_kelas }}</p>
                <p class="text-sm text-gray-600">{{ $tindakLanjut->alternatif->strategi->nama }} · mulai {{ $tindakLanjut->tanggal_mulai?->format('d/m/Y') ?? '-' }} · status {{ $tindakLanjut->status }}</p>
            </div>

            <div>
                <label for="tanggal" class="{{ $kelasLabel }}">Tanggal evaluasi</label>
                <input type="date" id="tanggal" name="tanggal" value="{{ $nilaiTanggal }}" required dusk="isi-tanggal"
                    min="{{ $tindakLanjut->tanggal_mulai?->toDateString() }}" max="{{ now()->toDateString() }}"
                    aria-describedby="keterangan-tanggal" @class([$kelasKontrol, 'sm:max-w-xs', $kelasKontrolSalah => $errors->has('tanggal')])>
                <p id="keterangan-tanggal" class="mt-1.5 text-xs text-gray-500">Tidak boleh sebelum tanggal mulai tindak lanjut.</p>
                @error('tanggal')
                    <p class="{{ $kelasSalah }}">{{ $message }}</p>
                @enderror
            </div>

            <div class="rounded-xl border border-gray-200 px-4 py-3" dusk="ringkasan-respons">
                <p class="text-sm font-semibold text-gray-900">Ringkasan observasi lanjutan ({{ $jumlahObservasi }})</p>
                @if ($jumlahObservasi === 0)
                    <p class="mt-1 text-sm text-gray-600">Belum ada observasi lanjutan yang ditautkan. Evaluasi tetap dapat dicatat, tetapi sebaiknya tautkan observasi dulu.</p>
                @else
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if ($awal)
                            <span class="{{ $kelasBadge }} {{ $badgeRespons[$awal->value] }}">{{ $awal->label() }}</span>
                            <span class="text-gray-400" aria-label="menjadi">&rarr;</span>
                        @endif
                        <span class="{{ $kelasBadge }} {{ $badgeRespons[$terakhir->value] }}">{{ $terakhir->label() }}</span>
                    </div>
                    <div class="mt-3 flex h-2 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
                        @foreach ($ringkasanRespons['sebaran'] as $kategori => $jumlah)
                            @if ($jumlah > 0)
                                <span class="{{ $titikRespons[$kategori] }}" style="width: {{ round($jumlah / $jumlahObservasi * 100, 2) }}%"></span>
                            @endif
                        @endforeach
                    </div>
                    <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600">
                        @foreach ($ringkasanRespons['sebaran'] as $kategori => $jumlah)
                            <li class="flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full {{ $titikRespons[$kategori] }}" aria-hidden="true"></span>
                                {{ \App\Enums\KategoriRespons::from($kategori)->label() }} {{ $jumlah }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <label for="catatan" class="{{ $kelasLabel }}">Catatan evaluasi <span class="font-normal text-gray-500">(opsional)</span></label>
                <textarea id="catatan" name="catatan" rows="6" maxlength="1000" dusk="isi-catatan" aria-describedby="keterangan-catatan"
                    placeholder="Tuliskan perkembangan respons anak dan rencana berikutnya."
                    @class([$kelasKontrol, $kelasKontrolSalah => $errors->has('catatan')])>{{ $nilaiCatatan }}</textarea>
                <p id="keterangan-catatan" class="mt-1.5 text-xs text-gray-500"><span data-jumlah-karakter>{{ mb_strlen((string) $nilaiCatatan) }}</span>/1000 karakter.</p>
                @error('catatan')
                    <p class="{{ $kelasSalah }}">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-4 {{ $kelasKartu }} p-5">
            <fieldset aria-describedby="keterangan-kesimpulan">
                <legend class="text-base font-semibold text-gray-900">Kesimpulan evaluasi</legend>
                <p id="keterangan-kesimpulan" class="mt-1 text-sm text-gray-600">Pilih satu. Kesimpulan menentukan langkah strategi berikutnya.</p>

                <div class="mt-4 space-y-3">
                    @foreach (\App\Models\EvaluasiTindakLanjut::KESIMPULAN as $nilai => $label)
                        <label dusk="kesimpulan-{{ $nilai }}"
                            class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50/60">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm {{ $pilihanKesimpulan[$nilai]['warna'] }}" aria-hidden="true">{{ $pilihanKesimpulan[$nilai]['ikon'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-gray-900">{{ $label }}</span>
                                <span class="block text-xs text-gray-600">{{ $pilihanKesimpulan[$nilai]['keterangan'] }}</span>
                            </span>
                            <input type="radio" name="kesimpulan" value="{{ $nilai }}" required @checked($nilaiKesimpulan === $nilai)
                                class="mt-1 h-4 w-4 border-gray-300 text-indigo-900 focus:ring-indigo-200">
                        </label>
                    @endforeach
                </div>
                @error('kesimpulan')
                    <p class="{{ $kelasSalah }}">{{ $message }}</p>
                @enderror
            </fieldset>

            <p data-saran-diubah @class(['rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800', 'hidden' => $nilaiKesimpulan !== 'diubah'])>
                Setelah menyimpan, pilih alternatif strategi lain untuk {{ $anak->nama }} di
                <a href="{{ route('guru.alternatif-strategi.anak', $anak) }}" class="font-semibold underline">Alternatif Strategi</a>.
            </p>

            @if ($bisaMenyelesaikan)
                <label class="flex items-start gap-3 text-sm" dusk="tandai-selesai">
                    <input type="hidden" name="tandai_selesai" value="0">
                    <input type="checkbox" name="tandai_selesai" value="1" @checked($nilaiSelesai) data-tandai-selesai
                        class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-900 focus:ring-indigo-200">
                    <span>
                        <span class="block font-medium text-gray-900">Tandai tindak lanjut sebagai Selesai</span>
                        <span class="block text-xs text-gray-500">Otomatis bila memilih Dihentikan.</span>
                    </span>
                </label>
            @else
                <p class="text-xs text-gray-500">Status tindak lanjut hanya mengikuti evaluasi terbaru, jadi tidak berubah saat evaluasi ini diubah.</p>
            @endif

            <p class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">Evaluasi bisa dicatat lebih dari sekali. Riwayat evaluasi sebelumnya tetap tersimpan.</p>
        </div>
    </form>

    <script>
        (() => {
            const catatan = document.getElementById('catatan');
            const saranDiubah = document.querySelector('[data-saran-diubah]');
            const tandaiSelesai = document.querySelector('[data-tandai-selesai]');

            catatan.addEventListener('input', () => {
                document.querySelector('[data-jumlah-karakter]').textContent = catatan.value.length;
            });

            const perbaruiKesimpulan = () => {
                const nilai = document.querySelector('input[name="kesimpulan"]:checked')?.value;
                saranDiubah.classList.toggle('hidden', nilai !== 'diubah');
                if (tandaiSelesai && nilai === 'dihentikan') {
                    tandaiSelesai.checked = true;
                }
            };
            document.querySelectorAll('input[name="kesimpulan"]').forEach((radio) => radio.addEventListener('change', perbaruiKesimpulan));
        })();
    </script>
</x-layouts.app>
