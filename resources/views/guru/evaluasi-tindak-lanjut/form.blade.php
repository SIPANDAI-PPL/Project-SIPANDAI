{{--
    PBI-18 Formulir Catat / Ubah Evaluasi Tindak Lanjut.
    Butuh: $tindakLanjut (dengan alternatif.anak.kelas, alternatif.strategi, observasi), $evaluasi (null saat catat),
    $ringkasanRespons (jumlah, awal, terakhir, sebaran).
--}}
@php
    extract(require resource_path('views/guru/evaluasi-tindak-lanjut/_gaya.php'));

    $anak = $tindakLanjut->alternatif->anak;
    $modeUbah = $evaluasi !== null;
    $judul = $modeUbah ? 'Ubah Evaluasi Tindak Lanjut' : 'Catat Evaluasi Tindak Lanjut';
    $urlKembali = route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut);

    $nilaiTanggal = old('tanggal_evaluasi', $evaluasi?->tanggal_evaluasi?->toDateString() ?? now()->toDateString());
    $nilaiStatus = old('status_efektivitas', $evaluasi?->status_efektivitas);
    $nilaiCatatan = old('catatan_evaluasi', $evaluasi?->catatan_evaluasi ?? '');
    $nilaiRekomendasi = old('rekomendasi_lanjutan', $evaluasi?->rekomendasi_lanjutan ?? '');

    $pilihanStatus = [
        'berhasil' => ['ikon' => '✓', 'warna' => 'bg-emerald-100 text-emerald-800', 'keterangan' => 'Strategi memberi hasil baik dan dapat dilanjutkan.'],
        'perlu_penyesuaian' => ['ikon' => '!', 'warna' => 'bg-amber-100 text-amber-800', 'keterangan' => 'Strategi perlu disesuaikan dengan kebutuhan anak.'],
        'tidak_efektif' => ['ikon' => '×', 'warna' => 'bg-red-100 text-red-700', 'keterangan' => 'Strategi tidak memberi perubahan yang diharapkan.'],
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
                Tulis hasil evaluasi berdasarkan observasi lanjutan yang sudah ditautkan.
                <a href="{{ $urlBandingkan($tindakLanjut) }}" dusk="tautan-bandingkan" class="font-medium text-indigo-800 hover:underline">Lihat perbandingan respons</a>
            </p>
        </div>
        <div class="flex shrink-0 gap-2">
            <a href="{{ $urlKembali }}" dusk="tombol-batal" class="{{ $tombolGaris }}">Batal</a>
            <button type="submit" form="form-evaluasi" dusk="tombol-simpan" class="{{ $tombolUtama }}">Simpan Evaluasi</button>
        </div>
    </div>

    @if ($errors->any())
        <p class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" dusk="ringkasan-galat">Periksa kembali isian yang ditandai.</p>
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
                <p class="mt-1 font-semibold text-gray-900">{{ $anak->nama }} — {{ $anak->kelas->kelompok }} {{ $anak->kelas->nama_kelas }}</p>
                <p class="text-sm text-gray-600">{{ $tindakLanjut->alternatif->strategi->nama }} — mulai {{ $tindakLanjut->tanggal_mulai?->format('d/m/Y') ?? '-' }} — status {{ $tindakLanjut->status }}</p>
            </div>

            <div>
                <label for="tanggal_evaluasi" class="{{ $kelasLabel }}">Tanggal evaluasi</label>
                <input type="date" id="tanggal_evaluasi" name="tanggal_evaluasi" value="{{ $nilaiTanggal }}" required dusk="isi-tanggal"
                    min="{{ $tindakLanjut->tanggal_mulai?->toDateString() }}" max="{{ now()->toDateString() }}"
                    aria-describedby="keterangan-tanggal" @class([$kelasKontrol, 'sm:max-w-xs', $kelasKontrolSalah => $errors->has('tanggal_evaluasi')])>
                <p id="keterangan-tanggal" class="mt-1.5 text-xs text-gray-500">Tidak boleh sebelum tanggal mulai tindak lanjut.</p>
                @error('tanggal_evaluasi')
                    <p class="{{ $kelasSalah }}" dusk="galat-tanggal">{{ $message }}</p>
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
                <label for="catatan_evaluasi" class="{{ $kelasLabel }}">Catatan evaluasi</label>
                <textarea id="catatan_evaluasi" name="catatan_evaluasi" rows="6" maxlength="1000" dusk="isi-catatan" aria-describedby="keterangan-catatan"
                    placeholder="Tuliskan perkembangan respons anak dan rencana berikutnya."
                    @class([$kelasKontrol, $kelasKontrolSalah => $errors->has('catatan_evaluasi')])>{{ $nilaiCatatan }}</textarea>
                <p id="keterangan-catatan" class="mt-1.5 text-xs text-gray-500"><span data-jumlah-karakter>{{ mb_strlen((string) $nilaiCatatan) }}</span>/1000 karakter.</p>
                @error('catatan_evaluasi')
                    <p class="{{ $kelasSalah }}" dusk="galat-catatan">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="rekomendasi_lanjutan" class="{{ $kelasLabel }}">Rekomendasi lanjutan <span class="font-normal text-gray-500">(opsional)</span></label>
                <textarea id="rekomendasi_lanjutan" name="rekomendasi_lanjutan" rows="3" maxlength="1000" dusk="isi-rekomendasi"
                    placeholder="Tuliskan saran tindak lanjut berikutnya."
                    @class([$kelasKontrol, $kelasKontrolSalah => $errors->has('rekomendasi_lanjutan')])>{{ $nilaiRekomendasi }}</textarea>
                @error('rekomendasi_lanjutan')
                    <p class="{{ $kelasSalah }}">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="space-y-4 {{ $kelasKartu }} p-5">
            <fieldset aria-describedby="keterangan-status">
                <legend class="text-base font-semibold text-gray-900">Status efektivitas</legend>
                <p id="keterangan-status" class="mt-1 text-sm text-gray-600">Pilih satu. Status efektivitas menentukan langkah strategi berikutnya.</p>

                <div class="mt-4 space-y-3">
                    @foreach (\App\Models\EvaluasiTindakLanjut::STATUS_EFEKTIVITAS as $nilai => $label)
                        <label dusk="status-{{ str_replace('_', '-', $nilai) }}"
                            class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50/60">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm {{ $pilihanStatus[$nilai]['warna'] }}" aria-hidden="true">{{ $pilihanStatus[$nilai]['ikon'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-gray-900">{{ $label }}</span>
                                <span class="block text-xs text-gray-600">{{ $pilihanStatus[$nilai]['keterangan'] }}</span>
                            </span>
                            <input type="radio" name="status_efektivitas" value="{{ $nilai }}" @checked($nilaiStatus === $nilai)
                                class="mt-1 h-4 w-4 border-gray-300 text-indigo-900 focus:ring-indigo-200">
                        </label>
                    @endforeach
                </div>
                @error('status_efektivitas')
                    <p class="{{ $kelasSalah }}" dusk="galat-status">{{ $message }}</p>
                @enderror
            </fieldset>

            <p class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">Setelah disimpan, status tindak lanjut menjadi <span class="font-semibold">Sudah Dievaluasi</span>.</p>
        </div>
    </form>

    <script>
        (() => {
            const catatan = document.getElementById('catatan_evaluasi');
            catatan?.addEventListener('input', () => {
                document.querySelector('[data-jumlah-karakter]').textContent = catatan.value.length;
            });
        })();
    </script>
</x-layouts.app>
