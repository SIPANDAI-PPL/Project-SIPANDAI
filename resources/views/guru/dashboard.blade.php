{{-- Fitur: PBI-14 Dashboard Guru --}}
@php
    $namaDepan = explode(' ', trim(auth()->user()->nama))[0];

    $chipRespons = [
        'terlibat_aktif' => 'bg-[#E0F0ED] text-[#0E5E58]',
        'terlibat_dengan_pendampingan' => 'bg-[#E3EEF8] text-[#1F4E7A]',
        'kurang_tertarik' => 'bg-[#FCEBDB] text-[#8A3F0B]',
        'belum_terlibat' => 'bg-[#ECEFF3] text-[#3B4652]',
    ];

    $warnaAvatar = [
        'bg-[#FCEBDB] text-[#8A3F0B]',
        'bg-[#E3EEF8] text-[#1F4E7A]',
        'bg-[#E0F0ED] text-[#0E5E58]',
        'bg-[#EEF0FF] text-[#2E2580]',
    ];

    $kelasPil = 'inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border border-[#CBD5E1] bg-white px-3 text-[13px] font-semibold text-[#17212B] transition-colors hover:border-[#2E2580] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2';
    $kelasPilAktif = 'inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border border-[#2E2580] bg-[#2E2580] px-3 text-[13px] font-semibold text-white transition-colors hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2';

    $filterPilihan = [
        [
            'nama' => 'periode',
            'label' => 'Periode',
            'aktif' => true,
            'opsi' => $opsiFilter['periode'],
        ],
        [
            'nama' => 'aspek',
            'label' => 'Aspek',
            'aktif' => ! empty($filter['aspek']),
            'opsi' => collect($opsiFilter['aspek']->pluck('nama', 'id')->all())->prepend('Semua aspek', '')->all(),
        ],
        [
            'nama' => 'aktivitas',
            'label' => 'Aktivitas',
            'aktif' => ! empty($filter['aktivitas']),
            'opsi' => collect($opsiFilter['aktivitas']->pluck('nama', 'id')->all())->prepend('Semua aktivitas', '')->all(),
        ],
        [
            'nama' => 'strategi',
            'label' => 'Strategi',
            'aktif' => ! empty($filter['strategi']),
            'opsi' => collect($opsiFilter['strategi']->pluck('nama', 'id')->all())->prepend('Semua strategi', '')->all(),
        ],
        [
            'nama' => 'respons',
            'label' => 'Respons',
            'aktif' => ! empty($filter['respons']),
            'opsi' => $opsiFilter['respons']
                ->mapWithKeys(fn ($kategori) => [$kategori->value => $kategori->label()])
                ->prepend('Semua respons', '')
                ->all(),
        ],
    ];
@endphp
<x-layouts.app title="Dashboard Guru">
    <div class="mx-auto w-full max-w-[1500px] font-jakarta text-[#17212B]">
        <div class="mb-[22px] flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="m-0 text-[30px] font-extrabold leading-tight">Halo, Bu {{ $namaDepan }}</h1>
                <p class="m-0 mt-1 text-sm text-[#4E5B66]">Selamat datang, {{ auth()->user()->nama }}.</p>
                @if ($tanpaKelas)
                    <p class="m-0 mt-0.5 text-sm text-[#4E5B66]">Selamat datang di SIPAND.AI.</p>
                @else
                    <p class="m-0 mt-0.5 text-sm text-[#4E5B66]">Ringkasan kelas pekan ini, {{ $rentangLabel }}.</p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @unless ($tanpaKelas)
                    <form method="GET" action="{{ route('guru.dashboard') }}" class="relative inline-flex h-11 items-center gap-2 rounded-[10px] border border-[#CBD5E1] bg-white px-3.5">
                        <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="#2E2580" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5c3-1 6-1 9 1 3-2 6-2 9-1v14c-3-1-6-1-9 1-3-2-6-2-9-1z" /><path d="M12 6v14" /></svg>
                        <label for="pilih-kelas" class="sr-only">Pilih kelas</label>
                        <select id="pilih-kelas" name="kelas" onchange="this.form.submit()"
                            class="min-w-0 cursor-pointer appearance-none bg-transparent pr-6 text-sm font-bold text-[#17212B] outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0]">
                            @foreach ($daftarKelas as $opsiKelas)
                                <option value="{{ $opsiKelas->id }}" @selected($opsiKelas->id === $kelas->id)>{{ $opsiKelas->kelompok }} - {{ $opsiKelas->nama_kelas }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute right-3 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                    </form>
                @endunless
                <a href="{{ route('guru.observasi.create') }}"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-[10px] bg-[#2E2580] px-5 text-sm font-bold text-white transition-colors hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                    Catat observasi
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-[#BFE3D1] bg-[#E0F0ED] px-4 py-3 text-sm font-semibold text-[#0E5E58]">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-[#F1CDAE] bg-[#FCEBDB] px-4 py-3 text-sm text-[#8A3F0B]" role="alert">
                <p class="font-bold">Periksa kembali pilihan Anda.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($tanpaKelas)
            <section class="rounded-[14px] border border-[#E2E8F0] bg-white px-6 py-14 text-center shadow-sm sm:py-16">
                <span class="inline-flex rounded-full bg-[#EEF0FF] px-3 py-1 text-xs font-bold text-[#2E2580]">Belum ada kelas</span>
                <h2 class="mt-4 text-xl font-extrabold text-[#17212B]">Belum ada kelas Anda</h2>
                <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-[#4E5B66]">
                    Anda belum memiliki kelas. Admin perlu menugaskan Anda sebagai guru pengampu sebuah kelas terlebih dahulu. Hubungi admin sekolah, lalu muat ulang halaman ini.
                </p>
                <a href="{{ route('guru.dashboard') }}"
                    class="mt-6 inline-flex h-11 items-center gap-2 rounded-[10px] border border-[#CBD5E1] bg-white px-5 text-sm font-bold text-[#17212B] transition-colors hover:bg-[#F8FAFC] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4v6h6M20 20v-6h-6M5.6 15a8 8 0 0 0 12.5 2.1L20 15M4 9l1.9-3.1A8 8 0 0 1 18.4 8" /></svg>
                    Muat ulang
                </a>
            </section>
        @else
            @if ($kosong)
                <p class="mb-4 text-xs font-medium text-[#64748B]">Belum ada data di kelas ini. Angka di bawah bernilai 0 sampai ada observasi, saran strategi, atau tindak lanjut.</p>
            @endif

            <section aria-label="Ringkasan kelas" class="mb-5 flex flex-wrap gap-4">
                <article class="flex flex-1 basis-[200px] items-center gap-3.5 rounded-[14px] border border-[#E2E8F0] bg-white p-4">
                    <span class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-full bg-[#E0F0ED]">
                        <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="#0E5E58" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20c0-3.3 2.9-6 6.5-6s6.5 2.7 6.5 6" /><path d="M16 4.5a3.5 3.5 0 0 1 0 7" /><path d="M18.5 14.5c1.9.7 3 2.5 3 5.5" /></svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-[#64748B]">Jumlah anak di kelas</p>
                        <p class="mt-1 text-[28px] font-extrabold leading-[1.15]" dusk="jumlah-anak">{{ $jumlahAnak }}</p>
                    </div>
                </article>

                <article class="flex flex-1 basis-[200px] items-center gap-3.5 rounded-[14px] border border-[#E2E8F0] bg-white p-4">
                    <span class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-full bg-[#EEF0FF]">
                        <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="#2E2580" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2" /><path d="M9 4V3h6v1M9 12h6M9 16h6" /></svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-[#64748B]">Observasi pekan ini</p>
                        <p class="mt-1 text-[28px] font-extrabold leading-[1.15]" dusk="observasi-pekan-ini">{{ $observasiPekanIni }}</p>
                    </div>
                </article>

                <article class="flex flex-1 basis-[200px] items-center gap-3.5 rounded-[14px] border border-[#E2E8F0] bg-white p-4">
                    <span class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-full bg-[#E3EEF8]">
                        <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="#1F4E7A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="m8 12 3 3 5-6" /></svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-[#64748B]">Sudah diobservasi</p>
                        <p class="mt-1 text-[28px] font-extrabold leading-[1.15]">
                            <span dusk="sudah-diobservasi">{{ $sudahDiobservasi }}</span>
                            <span class="text-sm font-semibold text-[#64748B]">dari {{ $jumlahAnak }}</span>
                        </p>
                    </div>
                </article>

                <article class="flex flex-1 basis-[200px] items-center gap-3.5 rounded-[14px] border border-[#E2E8F0] bg-white p-4">
                    <span class="flex h-[46px] w-[46px] shrink-0 items-center justify-center rounded-full bg-[#FCEBDB]">
                        <svg class="h-[22px] w-[22px]" viewBox="0 0 24 24" fill="none" stroke="#8A3F0B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4M5 4h12l-2 4 2 4H5" /></svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-[#64748B]">Tindak lanjut berjalan</p>
                        <p class="mt-1 text-[28px] font-extrabold leading-[1.15]" dusk="tindak-lanjut-berjalan">{{ $tindakLanjutBerjalan }}</p>
                    </div>
                </article>
            </section>

            <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
                <section aria-labelledby="judul-terbaru" class="min-w-0 rounded-[14px] border border-[#E2E8F0] bg-white p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2.5">
                        <h2 id="judul-terbaru" class="m-0 text-[15px] font-extrabold">Observasi terbaru</h2>
                        <a href="{{ route('guru.observasi.index') }}"
                            class="inline-flex items-center gap-1.5 text-[13px] font-bold text-[#2E2580] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Lihat riwayat observasi<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg></a>
                    </div>

                    <form method="GET" action="{{ route('guru.dashboard') }}" class="mb-3.5 flex flex-wrap gap-2">
                        <input type="hidden" name="kelas" value="{{ $kelas->id }}">
                        <div class="relative flex h-9 min-w-[190px] flex-1 items-center gap-2 rounded-[10px] border border-[#CBD5E1] bg-white px-3 focus-within:border-[#2E2580]">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m21 21-4.3-4.3" /></svg>
                            <label for="cari-anak" class="sr-only">Cari nama anak</label>
                            <input id="cari-anak" type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari nama anak"
                                class="w-full min-w-0 bg-transparent text-[13px] text-[#17212B] outline-none placeholder:text-[#64748B]">
                            <button type="submit" aria-label="Cari observasi"
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#2E2580] text-white transition-colors hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m5 12 4 4L19 6" /></svg>
                            </button>
                        </div>

                        @foreach ($filterPilihan as $pilihan)
                            <label class="relative inline-flex min-w-[92px]">
                                <span class="sr-only">{{ $pilihan['label'] }}</span>
                                <select name="{{ $pilihan['nama'] }}" onchange="this.form.submit()"
                                    class="{{ $pilihan['aktif'] ? $kelasPilAktif : $kelasPil }} w-full appearance-none pr-6">
                                    @foreach ($pilihan['opsi'] as $nilai => $labelOpsi)
                                        <option value="{{ $nilai }}" @selected((string) $nilai === (string) $filter[$pilihan['nama']])>{{ $labelOpsi }}</option>
                                    @endforeach
                                </select>
                                <svg class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="{{ $pilihan['aktif'] ? '#fff' : '#17212B' }}" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                            </label>
                        @endforeach

                        @if ($filterAktif)
                            <a href="{{ route('guru.dashboard', ['kelas' => $kelas->id]) }}"
                                class="inline-flex h-9 items-center rounded-full px-3 text-[13px] font-bold text-[#2E2580] hover:bg-[#EEF0FF] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Hapus filter</a>
                        @endif
                    </form>

                    <div class="overflow-hidden rounded-xl border border-[#E2E8F0]">
                        @if ($observasis->isEmpty())
                            <div class="px-5 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#EEF0FF] text-[#2E2580]">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2" /></svg>
                                </div>
                                @if ($filterAktif)
                                    <h3 class="mt-3 text-sm font-extrabold text-[#17212B]">Tidak ada observasi yang cocok</h3>
                                    <p class="mx-auto mt-1 max-w-sm text-sm text-[#64748B]">Ubah periode atau hapus filter untuk melihat observasi lain di kelas ini.</p>
                                    <a href="{{ route('guru.dashboard', ['kelas' => $kelas->id]) }}"
                                        class="mt-4 inline-flex h-10 items-center rounded-[10px] bg-[#2E2580] px-4 text-sm font-bold text-white hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Hapus filter</a>
                                @else
                                    <h3 class="mt-3 text-sm font-extrabold text-[#17212B]">Belum ada observasi di kelas ini</h3>
                                    <p class="mx-auto mt-1 max-w-sm text-sm text-[#64748B]">Catat observasi pertama agar ringkasan, saran strategi, dan tindak lanjut mulai muncul di dashboard.</p>
                                    <a href="{{ route('guru.observasi.create') }}"
                                        class="mt-4 inline-flex h-10 items-center rounded-[10px] bg-[#2E2580] px-4 text-sm font-bold text-white hover:bg-[#241C68] focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Catat observasi</a>
                                @endif
                            </div>
                        @else
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[40rem] table-fixed border-collapse text-left">
                                    <thead>
                                        <tr>
                                            <th scope="col" class="w-[130px] bg-[#F8FAFC] p-2.5 text-xs font-semibold text-[#64748B]">Anak</th>
                                            <th scope="col" class="w-[70px] bg-[#F8FAFC] p-2.5 text-xs font-semibold text-[#64748B]">Tanggal</th>
                                            <th scope="col" class="bg-[#F8FAFC] p-2.5 text-xs font-semibold text-[#64748B]">Aktivitas · strategi</th>
                                            <th scope="col" class="w-[160px] bg-[#F8FAFC] p-2.5 text-xs font-semibold text-[#64748B]">Respons</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($observasis as $observasi)
                                            <tr data-anak="{{ $observasi['anak'] }}" data-respons="{{ $observasi['respons'] }}" class="transition-colors hover:bg-[#F8FAFC]">
                                                <td class="border-t border-[#E2E8F0] p-3 text-[13px] font-bold text-[#17212B]">{{ $observasi['anak'] }}</td>
                                                <td class="border-t border-[#E2E8F0] p-3 text-[13px] text-[#17212B]">
                                                    <time datetime="{{ $observasi['tanggal'] }}" title="{{ $observasi['tanggal'] }}">{{ $observasi['tanggalPendek'] }}</time>
                                                </td>
                                                <td class="border-t border-[#E2E8F0] p-3 text-[13px] text-[#17212B]">
                                                    <div class="font-bold">{{ $observasi['aktivitas'] }}</div>
                                                    <div class="mt-0.5 text-xs leading-relaxed text-[#64748B]">{{ $observasi['strategi'] }} · {{ $observasi['aspek'] }}</div>
                                                </td>
                                                <td class="border-t border-[#E2E8F0] p-3">
                                                    <span class="inline-flex items-center gap-[7px] rounded-full px-3 py-1 text-xs font-bold leading-normal {{ $chipRespons[$observasi['respons']] ?? 'bg-[#ECEFF3] text-[#3B4652]' }}">
                                                        <span class="h-2 w-2 shrink-0 rounded-full bg-current" aria-hidden="true"></span>{{ $observasi['labelRespons'] }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <p class="border-t border-[#E2E8F0] bg-[#F8FAFC] px-3.5 py-2.5 text-xs text-[#64748B]">
                            Menampilkan {{ min($observasis->count(), $totalTersaring) }} dari {{ $totalTersaring }} observasi{{ $filter['periode'] === 'pekan-ini' ? ' pekan ini' : '' }}
                        </p>
                    </div>
                </section>

                <aside class="flex min-w-0 flex-col gap-4" aria-label="Perlu perhatian">
                    <section class="rounded-[14px] border border-[#E2E8F0] bg-white px-5 py-[18px]" aria-label="Anak yang belum diobservasi">
                        <div class="mb-3 flex items-center justify-between gap-2.5">
                            <h2 class="m-0 text-[15px] font-extrabold">Belum diobservasi</h2>
                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-[#FCEBDB] px-2 text-xs font-extrabold text-[#8A3F0B]">{{ $belumObservasi->count() }}</span>
                        </div>
                        @if ($belumObservasi->isEmpty())
                            <p class="m-0 text-sm leading-relaxed text-[#64748B]">Semua anak aktif sudah memiliki observasi dalam 7 hari terakhir.</p>
                        @else
                            <ul class="m-0 list-none p-0">
                                @foreach ($belumObservasi->take(4) as $anak)
                                    <li class="flex items-center gap-3 border-t border-[#E8ECF0] py-2.5 first:border-t-0">
                                        <span class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full text-[13px] font-extrabold {{ $warnaAvatar[$loop->index % 4] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($anak['nama'], 0, 1)) }}</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[13px] font-bold text-[#17212B]">{{ $anak['nama'] }}</div>
                                            <div class="text-xs leading-normal text-[#64748B]">{{ $anak['terakhir'] }}</div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($belumObservasi->count() > 4)
                                <p class="mt-2 text-xs text-[#64748B]">dan {{ $belumObservasi->count() - 4 }} anak lainnya</p>
                            @endif
                        @endif
                        <a href="{{ route('guru.anak.index') }}" class="mt-2 inline-flex text-[13px] font-bold text-[#2E2580] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Lihat data anak</a>
                    </section>

                    <section class="rounded-[14px] border border-[#E2E8F0] bg-white px-5 py-[18px]" aria-label="Saran strategi baru">
                        <div class="mb-3 flex items-center justify-between gap-2.5">
                            <h2 class="m-0 text-[15px] font-extrabold">Saran strategi baru</h2>
                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-[#EEF0FF] px-2 text-xs font-extrabold text-[#2E2580]">{{ $saranStrategi->count() }}</span>
                        </div>
                        @if ($saranStrategi->isEmpty())
                            <p class="m-0 text-sm leading-relaxed text-[#64748B]">Belum ada saran strategi. Saran muncul setelah ada observasi yang tercatat.</p>
                        @else
                            <ul class="m-0 list-none p-0">
                                @foreach ($saranStrategi as $saran)
                                    <li data-saran="disarankan" class="flex items-center gap-3 border-t border-[#E8ECF0] py-2.5 first:border-t-0">
                                        <span class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full text-[13px] font-extrabold {{ $warnaAvatar[$loop->index % 4] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($saran['anak'], 0, 1)) }}</span>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('guru.alternatif-strategi.anak', $saran['anak_id']) }}" class="text-[13px] font-bold text-[#17212B] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">{{ $saran['anak'] }}</a>
                                            <div class="text-xs leading-normal text-[#64748B]">{{ $saran['strategi'] }}@if ($saran['dasar']) · {{ $saran['dasar'] }}@endif</div>
                                        </div>
                                        <span class="inline-flex shrink-0 items-center gap-[7px] rounded-full bg-[#EEF0FF] px-3 py-1 text-xs font-bold text-[#2E2580]"><span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>Disarankan</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('guru.alternatif-strategi.index') }}" class="mt-2 inline-flex text-[13px] font-bold text-[#2E2580] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Lihat alternatif strategi</a>
                    </section>

                    <section class="rounded-[14px] border border-[#E2E8F0] bg-white px-5 py-[18px]" aria-label="Tindak lanjut berjalan">
                        <div class="mb-3 flex items-center justify-between gap-2.5">
                            <h2 class="m-0 text-[15px] font-extrabold">Tindak lanjut berjalan</h2>
                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-[#E0F0ED] px-2 text-xs font-extrabold text-[#0E5E58]">{{ $tindakLanjutBerjalan }}</span>
                        </div>
                        @if ($tindakLanjut->isEmpty())
                            <p class="m-0 text-sm leading-relaxed text-[#64748B]">Belum ada tindak lanjut yang berjalan di kelas ini.</p>
                        @else
                            <ul class="m-0 list-none p-0">
                                @foreach ($tindakLanjut as $item)
                                    <li data-tindak-lanjut="belum-selesai" class="flex items-center gap-3 border-t border-[#E8ECF0] py-2.5 first:border-t-0">
                                        <span class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full text-[13px] font-extrabold {{ $warnaAvatar[$loop->index % 4] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($item['anak'], 0, 1)) }}</span>
                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('guru.tindak-lanjut.edit', $item['id']) }}" class="text-[13px] font-bold text-[#17212B] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">{{ $item['anak'] }}</a>
                                            <div class="text-xs leading-normal text-[#64748B]">{{ $item['rencana'] }} · mulai {{ $item['tanggalMulaiPendek'] }}</div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('guru.tindak-lanjut.riwayat') }}" class="mt-2 inline-flex items-center gap-1.5 text-[13px] font-bold text-[#2E2580] no-underline hover:underline focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-[#7B6BE0] focus-visible:ring-offset-2">Lihat semua tindak lanjut<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg></a>
                    </section>
                </aside>
            </div>
        @endunless
    </div>
</x-layouts.app>
