{{--
    PBI-19 Perbandingan Respons Sebelum dan Sesudah Strategi Diterapkan.
    Butuh: $anak, $kelas, $daftarTindakLanjut, $tindakLanjut (bisa null), $perbandingan (bisa null), $filter, $layanan.
--}}
@php
    $warna = \App\Services\RingkasanPolaResponsService::WARNA;
    $labelStatusEfektivitas = \App\Services\PerbandinganResponsService::LABEL_STATUS_EFEKTIVITAS;
    $badgeStatusEfektivitas = [
        'berhasil' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'dilanjutkan' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'perlu_penyesuaian' => 'border-amber-200 bg-amber-50 text-amber-800',
        'diubah' => 'border-amber-200 bg-amber-50 text-amber-800',
        'tidak_efektif' => 'border-red-200 bg-red-50 text-red-700',
        'dihentikan' => 'border-red-200 bg-red-50 text-red-700',
    ];
    $gayaPerubahan = [
        'naik' => ['kelas' => 'border-emerald-200 bg-emerald-50 text-emerald-900', 'ikon' => '↑'],
        'turun' => ['kelas' => 'border-red-200 bg-red-50 text-red-800', 'ikon' => '↓'],
        'tetap' => ['kelas' => 'border-gray-200 bg-gray-50 text-gray-800', 'ikon' => '='],
    ];
    $kelasKontrol = 'block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-200';
    $kelasLabel = 'mb-1 block text-xs font-medium text-gray-600';
    $mulai = $tindakLanjut?->tanggal_mulai;
    $adaFilter = collect($filter)->filter()->isNotEmpty();
@endphp
<x-layouts.app :title="'Perbandingan Respons '.$anak->nama">
    <div class="mx-auto w-full max-w-6xl space-y-5">
        <a href="{{ route('guru.perbandingan-respons.index') }}" dusk="tombol-kembali" class="inline-flex items-center gap-1 text-sm text-indigo-800 hover:underline">&larr; Kembali ke daftar anak</a>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">Perbandingan Respons · {{ $anak->nama }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ trim(implode(' ', array_filter([$kelas->kelompok, $kelas->nama_kelas]))) }} · catatan sebelum dan sesudah strategi diterapkan</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('guru.pola-respons.anak', $anak) }}" class="inline-flex items-center justify-center rounded-lg border border-[#2E2580] px-4 py-2 text-sm font-semibold text-[#2E2580] hover:bg-[#2E2580]/5">Pola Respons</a>
                @if (Route::has('guru.laporan.index'))
                    <a href="{{ route('guru.laporan.index', ['jenis' => 'anak', 'kelas_id' => $kelas->id]) }}" dusk="tombol-laporan"
                        class="inline-flex items-center justify-center rounded-lg bg-indigo-900 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800">Susun laporan perkembangan</a>
                @endif
            </div>
        </div>

        @if ($daftarTindakLanjut->isEmpty())
            <section class="rounded-2xl bg-white px-6 py-12 text-center shadow-sm ring-1 ring-black/5" dusk="tanpa-tindak-lanjut">
                <h2 class="text-base font-semibold text-gray-900">{{ $anak->nama }} belum memiliki tindak lanjut</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">Perbandingan memakai tanggal mulai tindak lanjut sebagai pemisah. Catat tindak lanjut lebih dulu di menu Tindak Lanjut.</p>
            </section>
        @else
            {{-- Pilihan tindak lanjut dan filter rentang tanggal --}}
            <form method="GET" action="{{ route('guru.perbandingan-respons.anak', $anak) }}" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5" dusk="form-perbandingan">
                <div class="grid gap-4 lg:grid-cols-3">
                    <div>
                        <label for="tindak_lanjut" class="{{ $kelasLabel }}">Strategi / tindak lanjut</label>
                        <select id="tindak_lanjut" name="tindak_lanjut" dusk="pilih-tindak-lanjut" class="{{ $kelasKontrol }}" onchange="this.form.submit()">
                            @foreach ($daftarTindakLanjut as $pilihan)
                                <option value="{{ $pilihan->id }}" @selected($pilihan->is($tindakLanjut))>
                                    {{ $pilihan->alternatif->strategi->nama }} · mulai {{ $pilihan->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @foreach (['sebelum' => 'Rentang sebelum strategi', 'sesudah' => 'Rentang sesudah strategi'] as $kunci => $judulRentang)
                        <fieldset>
                            <legend class="{{ $kelasLabel }}">{{ $judulRentang }}</legend>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="{{ $kunci }}_dari" class="sr-only">Dari</label>
                                    <input type="date" id="{{ $kunci }}_dari" name="{{ $kunci }}_dari" value="{{ $filter[$kunci.'_dari'] }}" dusk="{{ $kunci }}-dari"
                                        @class([$kelasKontrol, 'border-red-400 bg-red-50' => $errors->has($kunci.'_dari') || $errors->has($kunci.'_sampai')])>
                                </div>
                                <div>
                                    <label for="{{ $kunci }}_sampai" class="sr-only">Sampai</label>
                                    <input type="date" id="{{ $kunci }}_sampai" name="{{ $kunci }}_sampai" value="{{ $filter[$kunci.'_sampai'] }}" dusk="{{ $kunci }}-sampai"
                                        @class([$kelasKontrol, 'border-red-400 bg-red-50' => $errors->has($kunci.'_dari') || $errors->has($kunci.'_sampai')])>
                                </div>
                            </div>
                        </fieldset>
                    @endforeach
                </div>

                @if ($errors->any())
                    <ul class="mt-3 space-y-1 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" dusk="galat-filter">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="submit" dusk="tombol-terapkan" class="inline-flex items-center rounded-lg bg-indigo-900 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800">Terapkan</button>
                    @if ($adaFilter)
                        <a href="{{ route('guru.perbandingan-respons.anak', [$anak, 'tindak_lanjut' => $tindakLanjut?->id]) }}" dusk="tombol-reset"
                            class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50">Hapus rentang</a>
                    @endif
                    <p class="text-xs text-gray-500">Kosongkan rentang untuk memakai seluruh observasi pada periode tersebut.</p>
                </div>
            </form>

            @if ($perbandingan === null)
                <p class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">Tindak lanjut ini belum memiliki tanggal mulai, jadi perbandingan belum dapat ditampilkan.</p>
            @else
                {{-- Ringkasan strategi dan indikator perubahan --}}
                <section class="grid gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan strategi">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Strategi diterapkan</p>
                        <p class="mt-1 font-semibold text-gray-900" dusk="strategi-diterapkan">{{ $tindakLanjut->alternatif->strategi->nama }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Strategi sebelumnya</p>
                        <p class="mt-1 text-gray-900">{{ $tindakLanjut->alternatif->aturan?->strategiAsal?->nama ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal mulai (pemisah)</p>
                        <p class="mt-1 text-gray-900">{{ $mulai->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Status tindak lanjut</p>
                        <p class="mt-1 text-gray-900">{{ ucfirst($tindakLanjut->status) }}</p>
                    </div>
                </section>

                @php $perubahan = $perbandingan['perubahan']; @endphp
                <p @class([
                    'flex items-start gap-3 rounded-2xl border px-5 py-4 text-sm',
                    $gayaPerubahan[$perubahan['arah']]['kelas'] ?? 'border-blue-200 bg-blue-50 text-blue-800',
                ]) role="status" dusk="indikator-perubahan" data-arah="{{ $perubahan['arah'] ?? 'kosong' }}">
                    <span class="text-lg font-bold leading-none" aria-hidden="true">{{ $gayaPerubahan[$perubahan['arah']]['ikon'] ?? 'i' }}</span>
                    <span>
                        <span class="block font-semibold">Indikator perubahan</span>
                        {{ $perubahan['kalimat'] }}
                        <span class="block text-xs opacity-80">Respons antusias = Antusias + Antusias dengan pendampingan. Ini bahan refleksi guru, bukan penilaian tetap terhadap anak.</span>
                    </span>
                </p>

                <div class="grid gap-5 lg:grid-cols-2">
                    @include('guru.perbandingan-respons._panel', [
                        'judul' => 'Sebelum strategi (sebelum '.$mulai->format('d/m/Y').')',
                        'kunci' => 'sebelum',
                        'panel' => $perbandingan['sebelum'],
                        'pesanKosong' => 'Belum ada data observasi sebelum strategi diterapkan.',
                    ])

                    <div class="space-y-5">
                        @include('guru.perbandingan-respons._panel', [
                            'judul' => 'Sesudah strategi (sejak '.$mulai->format('d/m/Y').')',
                            'kunci' => 'sesudah',
                            'panel' => $perbandingan['sesudah'],
                            'pesanKosong' => 'Belum ada data observasi setelah strategi diterapkan.',
                        ])

                        {{-- Hasil evaluasi tindak lanjut (PBI-18) --}}
                        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5" aria-labelledby="judul-evaluasi" dusk="panel-evaluasi">
                            <h2 id="judul-evaluasi" class="text-base font-semibold text-gray-900">Hasil evaluasi tindak lanjut</h2>
                            @if ($perbandingan['evaluasi']->isEmpty())
                                <p class="mt-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">Tindak lanjut ini belum dievaluasi.</p>
                            @else
                                <ol class="mt-2 divide-y divide-gray-100">
                                    @foreach ($perbandingan['evaluasi'] as $evaluasi)
                                        @php
                                            // Kompatibel dengan kolom evaluasi lama (tanggal/kesimpulan/catatan)
                                            // maupun kolom spesifikasi baru (tanggal_evaluasi/status_efektivitas/catatan_evaluasi).
                                            $kodeStatus = $evaluasi->status_efektivitas ?: $evaluasi->kesimpulan;
                                            $tanggalEvaluasi = $evaluasi->tanggal_evaluasi ?? $evaluasi->tanggal;
                                            $catatanEvaluasi = $evaluasi->catatan_evaluasi ?? $evaluasi->catatan;
                                        @endphp
                                        <li class="py-2.5">
                                            <div class="flex items-center justify-between gap-3">
                                                <p class="text-sm font-medium text-gray-900">{{ $tanggalEvaluasi?->format('d/m/Y') ?? '-' }}</p>
                                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badgeStatusEfektivitas[$kodeStatus] ?? 'border-gray-300 bg-gray-50 text-gray-700' }}">
                                                    {{ $labelStatusEfektivitas[$kodeStatus] ?? ucfirst((string) $kodeStatus) }}
                                                </span>
                                            </div>
                                            @if ($catatanEvaluasi)
                                                <p class="mt-0.5 text-sm text-gray-600">{{ $catatanEvaluasi }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </section>
                    </div>
                </div>

                {{-- Perbandingan per aspek perkembangan --}}
                <section class="rounded-2xl bg-white shadow-sm ring-1 ring-black/5" aria-labelledby="judul-aspek" dusk="tabel-aspek">
                    <h2 id="judul-aspek" class="px-5 pt-5 text-base font-semibold text-gray-900">Per aspek perkembangan</h2>
                    @if ($perbandingan['perAspek'] === [])
                        <p class="px-5 py-6 text-sm text-gray-500">Belum ada observasi pada rentang yang dipilih.</p>
                    @else
                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100 text-left text-sm">
                                <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    <tr>
                                        <th scope="col" class="px-5 py-3">Aspek</th>
                                        <th scope="col" class="px-5 py-3">Sebelum</th>
                                        <th scope="col" class="px-5 py-3">Sesudah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($perbandingan['perAspek'] as $baris)
                                        <tr>
                                            <th scope="row" class="px-5 py-3 align-top font-medium text-gray-900">{{ $baris['nama'] }}</th>
                                            @foreach (['sebelum', 'sesudah'] as $kunci)
                                                @php $ringkas = $baris[$kunci]; @endphp
                                                <td class="px-5 py-3 align-top">
                                                    @if ($ringkas['total'] === 0)
                                                        <span class="text-gray-400">Belum ada catatan</span>
                                                    @else
                                                        <p class="text-gray-900">{{ $ringkas['dominan'] ? 'Paling sering: '.$layanan->labelKategori($ringkas['dominan']) : 'Bervariasi' }}</p>
                                                        <p class="mt-0.5 text-xs text-gray-500">
                                                            {{ $ringkas['total'] }} observasi · antusias {{ $layanan->formatPersen($ringkas['persenTerlibat']) }}%
                                                        </p>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        @endif
    </div>
</x-layouts.app>
