{{-- Fitur: PBI-13 Profil Perkembangan Anak (FR-10, NFR-04) --}}
@php
    $warnaKategori = \App\Services\RingkasanPolaResponsService::WARNA;
    $formatTanggal = fn ($tanggal) => $tanggal ? \Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('j M Y') : '-';
    $usia = ($anak->usia ?? \App\Models\Anak::hitungUsiaTahun($anak->tanggal_lahir)).' tahun';
    $warnaStatus = [
        'direncanakan' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'berjalan' => 'bg-sky-50 text-sky-800 ring-sky-200',
    ];
@endphp
<x-layouts.app :title="'Profil Perkembangan '.($anak->nama_panggilan ?: $anak->nama)">
    <div class="mx-auto w-full max-w-6xl">
        <nav class="flex items-center gap-1.5 text-xs text-gray-500" aria-label="Breadcrumb">
            <a href="{{ route('guru.anak.index', ['kelas' => $anak->kelas_id]) }}" class="hover:text-[#221177] hover:underline">Data Anak</a>
            <span aria-hidden="true">/</span>
            <span class="text-gray-700">Profil Perkembangan</span>
        </nav>

        <h1 class="mt-3 text-2xl font-semibold text-gray-900">Profil Perkembangan Anak</h1>

        {{-- Data dasar seminimal mungkin (NFR-04). --}}
        <section id="data-dasar" dusk="data-dasar" aria-labelledby="judul-data-dasar" class="mt-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <h2 id="judul-data-dasar" class="sr-only">Data dasar anak</h2>
            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-gray-500">Nama lengkap</dt>
                    <dd class="font-semibold text-gray-900" data-kolom="nama">{{ $anak->nama }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Nama panggilan</dt>
                    <dd class="font-semibold text-gray-900" data-kolom="nama-panggilan">{{ $anak->nama_panggilan ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Tanggal lahir / usia</dt>
                    <dd class="font-semibold text-gray-900" data-kolom="usia">{{ $formatTanggal($anak->tanggal_lahir) }} &middot; {{ $usia }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Kelas</dt>
                    <dd class="font-semibold text-gray-900" data-kolom="kelas">{{ $kelas->nama_kelas }} ({{ $kelas->kelompok }}) &middot; {{ $kelas->tahun_ajaran }}</dd>
                </div>
            </dl>
        </section>

        {{-- Statistik observasi. --}}
        <section id="statistik-observasi" aria-labelledby="judul-statistik" class="mt-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="judul-statistik" class="text-base font-semibold text-gray-900">Statistik observasi</h2>
                <span class="text-xs text-gray-500">Observasi terakhir: <span id="observasi-terakhir">{{ $formatTanggal($statistik['terakhir']) }}</span></span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                <div class="rounded-xl bg-[#EDE9FE] p-3">
                    <p class="text-xs text-[#221177]">Total</p>
                    <p id="jumlah-observasi" class="text-lg font-semibold text-[#221177]">{{ $statistik['total'] }} observasi</p>
                </div>
                @foreach (\App\Enums\KategoriRespons::cases() as $kategori)
                    <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-200" data-kategori="{{ $kategori->value }}">
                        <p class="flex items-center gap-1.5 text-xs text-gray-600">
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $warnaKategori[$kategori->value] }}" aria-hidden="true"></span>
                            {{ $kategori->label() }}
                        </p>
                        <p class="text-lg font-semibold text-gray-900">{{ $statistik['frekuensi'][$kategori->value] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
            {{-- Catatan observasi terbaru. --}}
            <section id="catatan-terbaru" aria-labelledby="judul-catatan-terbaru" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 id="judul-catatan-terbaru" class="text-base font-semibold text-gray-900">Catatan observasi terbaru</h2>
                    @if ($statistik['total'] > 0)
                        <a href="{{ route('guru.riwayat-observasi', $anak) }}" class="text-xs font-semibold text-[#221177] hover:underline">Lihat semua</a>
                    @endif
                </div>

                @if ($catatanTerbaru->isEmpty())
                    <div id="observasi-kosong" class="mt-4 rounded-xl border border-dashed border-gray-300 px-4 py-8 text-center">
                        <p class="text-sm font-medium text-gray-700">Belum ada catatan observasi</p>
                        <p class="mt-1 text-xs text-gray-500">Ringkasan perkembangan akan muncul setelah observasi pertama dicatat.</p>
                        @if ($anak->aktif)
                            <a href="{{ route('guru.observasi.create') }}" class="mt-4 inline-flex rounded-lg bg-[#221177] px-4 py-2 text-sm font-semibold text-white hover:bg-[#2E1F7E]">Catat observasi pertama</a>
                        @endif
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($catatanTerbaru as $item)
                            <li class="py-3 text-sm">
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="font-medium text-gray-800">{{ $item->aspek->nama }} &middot; {{ $item->aktivitas->nama }}</span>
                                    <span class="shrink-0 text-xs text-gray-500">{{ $formatTanggal($item->tanggal) }}</span>
                                </div>
                                <p class="mt-1 flex items-center gap-1.5 text-xs text-gray-600">
                                    <span class="h-2 w-2 rounded-full" style="background-color: {{ $warnaKategori[$item->kategori_respons->value] }}" aria-hidden="true"></span>
                                    {{ $item->kategori_respons->label() }} &middot; Strategi: {{ $item->strategi->nama }}
                                </p>
                                @if ($item->catatan_pendukung)
                                    <p class="mt-1 text-xs text-gray-500">{{ $item->catatan_pendukung }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Tren respons per aspek (dipakai ulang dari PBI-12). --}}
            @include('guru.pola-respons._tren-aspek', [
                'tren' => $tren,
                'keteranganPeriode' => 'Semua periode',
                'tautanLengkap' => $statistik['total'] > 0 ? route('guru.pola-respons.anak', $anak) : null,
            ])

            {{-- Strategi pembelajaran yang pernah diterapkan. --}}
            <section id="strategi-diterapkan" aria-labelledby="judul-strategi" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
                <h2 id="judul-strategi" class="text-base font-semibold text-gray-900">Strategi pembelajaran yang pernah diterapkan</h2>
                @if ($strategiDiterapkan->isEmpty())
                    <p class="mt-3 text-sm text-gray-500">Belum ada strategi yang tercatat.</p>
                @else
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($strategiDiterapkan as $strategi)
                            <li class="flex items-baseline justify-between gap-3 py-2 text-sm">
                                <span class="font-medium text-gray-800">{{ $strategi['nama'] }}</span>
                                <span class="text-xs text-gray-500">{{ $strategi['jumlah'] }} observasi &middot; terakhir {{ $formatTanggal($strategi['terakhir']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Tindak lanjut yang sedang berjalan. --}}
            <section id="tindak-lanjut-berjalan" aria-labelledby="judul-tindak-lanjut" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5">
                <h2 id="judul-tindak-lanjut" class="text-base font-semibold text-gray-900">Tindak lanjut berjalan</h2>
                @if ($tindakLanjut->isEmpty())
                    <p class="mt-3 text-sm text-gray-500">Tidak ada tindak lanjut yang sedang berjalan.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($tindakLanjut as $item)
                            <li class="rounded-xl bg-gray-50 p-3 text-sm ring-1 ring-gray-200" data-tindak-lanjut="{{ $item->id }}">
                                <div class="flex items-start justify-between gap-3">
                                    <span class="font-medium text-gray-800">{{ $item->alternatif->strategi->nama }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $warnaStatus[$item->status] ?? 'bg-gray-100 text-gray-700 ring-gray-200' }}" data-status="{{ $item->status }}">
                                        {{ $labelStatus[$item->status] ?? $item->status }}
                                    </span>
                                </div>
                                @if ($item->rencana)
                                    <p class="mt-1 text-xs text-gray-600">{{ $item->rencana }}</p>
                                @endif
                                <p class="mt-1 text-xs text-gray-500">Mulai: {{ $formatTanggal($item->tanggal_mulai) }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
