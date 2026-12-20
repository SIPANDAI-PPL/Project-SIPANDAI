{{--
    PBI-18 Daftar Evaluasi Tindak Lanjut.
    Butuh: $daftarKelas, $kelasDipilih, $ringkasan, $filter, $daftarTindakLanjut (paginator dengan
    alternatif.anak.kelas, alternatif.strategi, evaluasi terurut terbaru, observasi_count).
--}}
@php
    extract(require resource_path('views/guru/evaluasi-tindak-lanjut/_gaya.php'));

    $kartuRingkasan = [
        ['label' => 'Tindak lanjut berjalan', 'nilai' => $ringkasan['berjalan'], 'dusk' => 'ringkasan-berjalan'],
        ['label' => 'Belum pernah dievaluasi', 'nilai' => $ringkasan['belum_dievaluasi'], 'dusk' => 'ringkasan-belum-dievaluasi'],
        ['label' => 'Observasi lanjutan pekan ini', 'nilai' => $ringkasan['observasi_pekan_ini'], 'dusk' => 'ringkasan-observasi-pekan-ini'],
        ['label' => 'Selesai dievaluasi', 'nilai' => $ringkasan['selesai'], 'dusk' => 'ringkasan-selesai'],
    ];
    $kelasSel = 'px-4 py-3 align-top';
    $adaFilter = $filter['cari'] !== '' || $filter['status'] !== '' || $filter['status_efektivitas'] !== '' || $filter['periode'] !== '';
    $statusTerkunci = ['selesai', \App\Models\TindakLanjut::STATUS_SUDAH_DIEVALUASI];
@endphp
<x-layouts.app title="Evaluasi Tindak Lanjut">
    @if (session('status'))
        <x-notifikasi-toast dusk="pesan-status" :judul="session('status')" />
    @endif

    <a href="{{ route('guru.tindak-lanjut.riwayat') }}" dusk="tombol-kembali"
        class="inline-flex items-center gap-1 text-sm text-indigo-800 hover:underline">&larr; Kembali ke riwayat tindak lanjut</a>

    <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Evaluasi Tindak Lanjut</h1>
            <p class="mt-1 max-w-xl text-sm text-gray-600">Tautkan observasi berikutnya ke tindak lanjut, lalu catat status efektivitas strategi yang diterapkan.</p>
        </div>

        {{-- Filter kelas memengaruhi kartu ringkasan dan tabel. --}}
        <form method="GET" action="{{ route('guru.evaluasi-tindak-lanjut.index') }}" class="sm:w-56">
            <label for="kelas" class="sr-only">Kelas</label>
            <select id="kelas" name="kelas" dusk="filter-kelas" class="{{ $kelasKontrol }}" onchange="this.form.submit()">
                <option value="">Semua kelas</option>
                @foreach ($daftarKelas as $kelas)
                    <option value="{{ $kelas->id }}" @selected($kelasDipilih?->is($kelas))>{{ $kelas->kelompok }} {{ $kelas->nama_kelas }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="mt-2 {{ $tombolKecilGaris }}">Terapkan</button></noscript>
        </form>
    </div>

    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($kartuRingkasan as $kartu)
            <div class="{{ $kelasKartu }} px-4 py-4" dusk="{{ $kartu['dusk'] }}">
                <p class="text-xs text-gray-600">{{ $kartu['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $kartu['nilai'] }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('guru.evaluasi-tindak-lanjut.index') }}" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" dusk="form-filter">
        @if ($kelasDipilih)
            <input type="hidden" name="kelas" value="{{ $kelasDipilih->id }}">
        @endif
        <div class="relative">
            <label for="cari" class="sr-only">Cari nama anak</label>
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="cari" name="cari" value="{{ $filter['cari'] }}" placeholder="Cari nama anak..." dusk="filter-cari"
                class="{{ $kelasKontrol }} pl-9">
        </div>
        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" dusk="filter-status" class="{{ $kelasKontrol }}" onchange="this.form.submit()">
                <option value="">Status: Semua</option>
                @foreach (\App\Http\Controllers\Guru\EvaluasiTindakLanjutController::STATUS as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>Status: {{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status_efektivitas" class="sr-only">Status efektivitas terakhir</label>
            <select id="status_efektivitas" name="status_efektivitas" dusk="filter-status-efektivitas" class="{{ $kelasKontrol }}" onchange="this.form.submit()">
                <option value="">Status efektivitas: Semua</option>
                <option value="belum" @selected($filter['status_efektivitas'] === 'belum')>Belum dievaluasi</option>
                @foreach (\App\Models\EvaluasiTindakLanjut::STATUS_EFEKTIVITAS as $nilai => $label)
                    <option value="{{ $nilai }}" @selected($filter['status_efektivitas'] === $nilai)>Status efektivitas: {{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="periode" class="sr-only">Periode (bulan tanggal mulai)</label>
            <input type="month" id="periode" name="periode" value="{{ $filter['periode'] }}" dusk="filter-periode" title="Periode: bulan tanggal mulai"
                class="{{ $kelasKontrol }}" onchange="this.form.submit()">
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-4">
            <button type="submit" class="{{ $tombolKecilUtama }}">Terapkan filter</button>
            @if ($adaFilter)
                <a href="{{ route('guru.evaluasi-tindak-lanjut.index', array_filter(['kelas' => $kelasDipilih?->id])) }}" dusk="hapus-filter" class="{{ $tombolKecilGaris }}">Hapus filter</a>
            @endif
        </div>
    </form>

    <div class="mt-4 overflow-hidden {{ $kelasKartu }}">
        @if ($daftarTindakLanjut->isEmpty())
            <div class="px-5 py-10 text-center" dusk="daftar-kosong">
                @if ($adaFilter)
                    <p class="font-semibold">Tidak ada tindak lanjut yang cocok dengan filter.</p>
                    <p class="mt-1 text-sm text-gray-600">Ubah atau hapus filter untuk melihat tindak lanjut lain.</p>
                @else
                    <p class="font-semibold">Belum ada tindak lanjut untuk dievaluasi.</p>
                    <p class="mt-1 text-sm text-gray-600">Catat tindak lanjut lebih dulu di menu Tindak Lanjut.</p>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Anak</th>
                            <th scope="col" class="px-4 py-3">Strategi</th>
                            <th scope="col" class="px-4 py-3">Respons awal</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Tanggal mulai</th>
                            <th scope="col" class="px-4 py-3">Observasi lanjutan</th>
                            <th scope="col" class="px-4 py-3">Evaluasi terakhir</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($daftarTindakLanjut as $tindakLanjut)
                            @php
                                $anak = $tindakLanjut->alternatif->anak;
                                $terakhir = $tindakLanjut->evaluasi->first();
                                $respons = $tindakLanjut->kategori_respons_awal;
                                $urlDetail = route('guru.evaluasi-tindak-lanjut.show', $tindakLanjut);
                            @endphp
                            <tr dusk="baris-evaluasi-{{ $tindakLanjut->id }}">
                                <td class="{{ $kelasSel }}">
                                    <a href="{{ $urlDetail }}" class="font-medium text-gray-900 hover:text-indigo-800 hover:underline">{{ $anak->nama }}</a>
                                    <p class="text-xs text-gray-500">{{ $anak->kelas->kelompok }} {{ $anak->kelas->nama_kelas }}</p>
                                </td>
                                <td class="{{ $kelasSel }}">{{ $tindakLanjut->alternatif->strategi->nama }}</td>
                                <td class="{{ $kelasSel }}">
                                    @if ($respons)
                                        <span class="{{ $kelasBadge }} {{ $badgeRespons[$respons->value] }}">{{ $respons->label() }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="{{ $kelasSel }}">
                                    <span class="{{ $kelasBadge }} {{ $badgeStatus[$tindakLanjut->status] ?? $badgeStatus['selesai'] }}">{{ $tindakLanjut->status }}</span>
                                </td>
                                <td class="{{ $kelasSel }} whitespace-nowrap">{{ $tindakLanjut->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="{{ $kelasSel }} whitespace-nowrap">{{ $tindakLanjut->observasi_count }} observasi</td>
                                <td class="{{ $kelasSel }} whitespace-nowrap">
                                    @if ($terakhir)
                                        <span class="{{ $kelasBadge }} {{ $badgeStatusEfektivitas[$terakhir->status_efektivitas] ?? $badgeStatus['selesai'] }}">{{ $terakhir->labelStatusEfektivitas() }}</span>
                                        <p class="mt-1 text-xs text-gray-500">{{ $terakhir->tanggal_evaluasi?->format('d/m/Y') ?? '-' }}</p>
                                    @else
                                        <span class="text-gray-500">Belum dievaluasi</span>
                                    @endif
                                </td>
                                <td class="{{ $kelasSel }}">
                                    <div class="flex justify-end gap-2">
                                        @if (in_array($tindakLanjut->status, $statusTerkunci, true))
                                            <a href="{{ $urlDetail }}" dusk="lihat-detail-{{ $tindakLanjut->id }}" class="{{ $tombolKecilGaris }}">Lihat detail</a>
                                        @elseif ($tindakLanjut->observasi_count === 0)
                                            <a href="{{ route('guru.evaluasi-tindak-lanjut.create', $tindakLanjut) }}" dusk="evaluasi-{{ $tindakLanjut->id }}"
                                                title="Belum ada observasi lanjutan yang tertaut." class="{{ $tombolKecilRedup }}">Evaluasi</a>
                                            <a href="{{ $urlDetail }}?tautkan=1" dusk="tautkan-{{ $tindakLanjut->id }}" class="{{ $tombolKecilGaris }}">Tautkan observasi</a>
                                        @else
                                            <a href="{{ route('guru.evaluasi-tindak-lanjut.create', $tindakLanjut) }}" dusk="evaluasi-{{ $tindakLanjut->id }}"
                                                aria-label="Evaluasi tindak lanjut {{ $anak->nama }}" class="{{ $tombolKecilUtama }}">Evaluasi</a>
                                        @endif
                                        @if (in_array($tindakLanjut->status, $statusTerkunci, true) || $tindakLanjut->observasi_count > 0)
                                            <a href="{{ $urlBandingkan($tindakLanjut) }}" dusk="bandingkan-{{ $tindakLanjut->id }}"
                                                aria-label="Bandingkan respons {{ $anak->nama }}" class="{{ $tombolKecilGaris }}">Bandingkan</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <p class="mt-3 text-xs text-gray-500">Evaluasi adalah bahan refleksi guru, bukan penilaian tetap terhadap anak.</p>

    @if ($daftarTindakLanjut->hasPages())
        <nav class="mt-4 flex flex-wrap items-center gap-1.5 text-sm" aria-label="Halaman">
            @if ($daftarTindakLanjut->onFirstPage())
                <span class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-gray-300">Sebelumnya</span>
            @else
                <a href="{{ $daftarTindakLanjut->previousPageUrl() }}" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 hover:bg-gray-50">Sebelumnya</a>
            @endif
            <span class="px-2 text-gray-600">Halaman {{ $daftarTindakLanjut->currentPage() }} dari {{ $daftarTindakLanjut->lastPage() }}</span>
            @if ($daftarTindakLanjut->hasMorePages())
                <a href="{{ $daftarTindakLanjut->nextPageUrl() }}" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 hover:bg-gray-50">Selanjutnya</a>
            @else
                <span class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-gray-300">Selanjutnya</span>
            @endif
        </nav>
    @endif
</x-layouts.app>
