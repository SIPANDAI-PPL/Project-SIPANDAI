{{--
    PBI-18 Detail Tindak Lanjut per anak: ringkasan, observasi lanjutan tertaut, riwayat evaluasi,
    dan modal "Tautkan observasi berikutnya".
    Butuh: $tindakLanjut (dengan alternatif.anak.kelas, alternatif.strategi, alternatif.aturan.strategiAsal,
    observasi, evaluasi.guru, riwayatPerubahan.pengguna) dan $kandidatObservasi.
--}}
@php
    extract(require resource_path('views/guru/evaluasi-tindak-lanjut/_gaya.php'));

    $anak = $tindakLanjut->alternatif->anak;
    $usiaBulan = \App\Models\Anak::hitungUsiaBulan($anak->tanggal_lahir);
    $usia = $usiaBulan < 0 ? '-' : intdiv($usiaBulan, 12).' tahun '.($usiaBulan % 12).' bulan';
    $selesai = in_array($tindakLanjut->status, ['selesai', \App\Models\TindakLanjut::STATUS_SUDAH_DIEVALUASI], true);
    $respons = $tindakLanjut->kategori_respons_awal;
    $strategiSebelumnya = $tindakLanjut->alternatif->aturan?->strategiAsal?->nama;
    $dicatat = $tindakLanjut->riwayatPerubahan->firstWhere('aksi', 'tambah');
    $diubah = $tindakLanjut->riwayatPerubahan->where('aksi', 'ubah')->last();
    $mulai = $tindakLanjut->tanggal_mulai?->format('d/m/Y') ?? '-';

    // Modal dibuka otomatis bila datang dari tombol "Tautkan observasi" di daftar atau penautan gagal.
    $bukaModal = ! $selesai && (request()->boolean('tautkan') || $errors->has('observasi_ids') || $errors->has('observasi_ids.*'));
    $pilihanAspek = $kandidatObservasi->pluck('aspek.nama', 'aspek_id')->filter()->sort();
    $pilihanAktivitas = $kandidatObservasi->pluck('aktivitas.nama', 'aktivitas_id')->filter()->sort();
    $dipilihLama = array_map('intval', (array) old('observasi_ids', []));
@endphp
<x-layouts.app :title="'Tindak Lanjut '.$anak->nama">
    @if (session('status'))
        <x-notifikasi-toast dusk="pesan-status" :judul="session('status')" />
    @endif

    @if (session('gagal'))
        <p class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" dusk="pesan-gagal">{{ session('gagal') }}</p>
    @endif

    <a href="{{ route('guru.evaluasi-tindak-lanjut.index') }}" dusk="tombol-kembali"
        class="inline-flex items-center gap-1 text-sm text-indigo-800 hover:underline">&larr; Kembali ke evaluasi tindak lanjut</a>

    <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold">Tindak Lanjut · {{ $anak->nama }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $anak->kelas->kelompok }} {{ $anak->kelas->nama_kelas }} · {{ $usia }}</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <a href="{{ $urlBandingkan($tindakLanjut) }}" dusk="tombol-bandingkan" class="{{ $tombolGaris }}">Bandingkan respons</a>
            @unless ($selesai)
                <a href="{{ route('guru.evaluasi-tindak-lanjut.create', $tindakLanjut) }}" dusk="tombol-catat-evaluasi" class="{{ $tombolUtama }}">
                    <span aria-hidden="true">+</span> Catat Evaluasi
                </a>
            @endunless
        </div>
    </div>

    {{-- Ringkasan tindak lanjut --}}
    <section class="mt-6 {{ $kelasKartu }} p-5" aria-labelledby="judul-ringkasan">
        <h2 id="judul-ringkasan" class="text-base font-semibold">Ringkasan tindak lanjut</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <dt class="{{ $kelasInfoLabel }}">Strategi diterapkan</dt>
                <dd class="mt-1 font-semibold text-gray-900">{{ $tindakLanjut->alternatif->strategi->nama }}</dd>
            </div>
            <div>
                <dt class="{{ $kelasInfoLabel }}">Strategi sebelumnya</dt>
                <dd class="mt-1 text-gray-900">{{ $strategiSebelumnya ?? '-' }}</dd>
            </div>
            <div>
                <dt class="{{ $kelasInfoLabel }}">Tanggal mulai</dt>
                <dd class="mt-1 text-gray-900">{{ $mulai }}</dd>
            </div>
            <div>
                <dt class="{{ $kelasInfoLabel }}">Status</dt>
                <dd class="mt-1">
                    <span class="{{ $kelasBadge }} {{ $badgeStatus[$tindakLanjut->status] ?? $badgeStatus['selesai'] }}" dusk="status-tindak-lanjut">{{ $tindakLanjut->status }}</span>
                </dd>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <dt class="{{ $kelasInfoLabel }}">Alasan / dugaan penyebab</dt>
                <dd class="mt-1 text-sm leading-relaxed text-gray-700">{{ $tindakLanjut->alasan_dugaan_penyebab ?: '-' }}</dd>
            </div>
            <div>
                <dt class="{{ $kelasInfoLabel }}">Respons awal</dt>
                <dd class="mt-1">
                    @if ($respons)
                        <span class="{{ $kelasBadge }} {{ $badgeRespons[$respons->value] }}">{{ $respons->label() }}</span>
                    @else
                        -
                    @endif
                </dd>
            </div>
        </dl>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        {{-- Observasi lanjutan tertaut --}}
        <section class="{{ $kelasKartu }} p-5 lg:col-span-3" aria-labelledby="judul-observasi" dusk="daftar-observasi-lanjutan">
            <div class="flex items-center justify-between gap-3">
                <h2 id="judul-observasi" class="text-base font-semibold">Observasi lanjutan ({{ $tindakLanjut->observasi->count() }})</h2>
                @unless ($selesai)
                    <button type="button" data-buka-modal="modal-tautkan" dusk="tombol-tautkan" class="{{ $tombolKecilGaris }}">+ Tautkan observasi</button>
                @endunless
            </div>

            @if ($tindakLanjut->observasi->isEmpty())
                <p class="mt-4 rounded-lg bg-gray-50 px-4 py-6 text-center text-sm text-gray-600">Belum ada observasi lanjutan yang ditautkan.</p>
            @else
                <ul class="mt-3 divide-y divide-gray-100">
                    @foreach ($tindakLanjut->observasi as $observasi)
                        <li class="py-3" dusk="observasi-tertaut-{{ $observasi->id }}">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <p class="text-sm font-semibold text-gray-900">
                                    {{ $observasi->tanggal->format('d/m/Y') }} · {{ $observasi->aktivitas?->nama ?? '-' }} · {{ $observasi->aspek?->nama ?? '-' }}
                                </p>
                                <span class="{{ $kelasBadge }} {{ $badgeRespons[$observasi->kategori_respons->value] }} self-start">{{ $observasi->kategori_respons->label() }}</span>
                            </div>
                            <div class="mt-1 flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                <p class="text-sm text-gray-600">{{ $observasi->catatan_pendukung ?: 'Tanpa catatan pendukung.' }}</p>
                                @unless ($selesai)
                                    <form method="POST" action="{{ route('guru.evaluasi-tindak-lanjut.lepas-tautan', [$tindakLanjut, $observasi]) }}"
                                        data-konfirmasi="Lepas tautan observasi {{ $observasi->tanggal->format('d/m/Y') }} dari tindak lanjut ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" dusk="lepas-tautan-{{ $observasi->id }}" class="whitespace-nowrap text-xs font-medium text-indigo-800 hover:underline">Lepas tautan</button>
                                    </form>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Riwayat evaluasi --}}
        <section class="{{ $kelasKartu }} p-5 lg:col-span-2" aria-labelledby="judul-riwayat" dusk="riwayat-evaluasi">
            <h2 id="judul-riwayat" class="text-base font-semibold">Riwayat evaluasi ({{ $tindakLanjut->evaluasi->count() }})</h2>

            @if ($tindakLanjut->evaluasi->isEmpty())
                <p class="mt-4 rounded-lg bg-gray-50 px-4 py-6 text-center text-sm text-gray-600">Belum ada evaluasi.</p>
            @else
                <ol class="mt-3 divide-y divide-gray-100">
                    @foreach ($tindakLanjut->evaluasi as $evaluasi)
                        <li class="py-3" dusk="evaluasi-{{ $evaluasi->id }}">
                            <div class="flex items-start justify-between gap-3">
                                <p class="flex items-center gap-2 text-sm font-semibold text-gray-900">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-indigo-900" aria-hidden="true"></span>
                                    {{ $evaluasi->tanggal_evaluasi?->format('d/m/Y') ?? '-' }}@if ($evaluasi->guru) · {{ $evaluasi->guru->nama }}@endif
                                </p>
                                <span class="{{ $kelasBadge }} {{ $badgeStatusEfektivitas[$evaluasi->status_efektivitas] ?? $badgeStatus['selesai'] }}">{{ $evaluasi->labelStatusEfektivitas() }}</span>
                            </div>
                            @if ($evaluasi->catatan_evaluasi)
                                <p class="mt-1 pl-4 text-sm leading-relaxed text-gray-600">{{ $evaluasi->catatan_evaluasi }}</p>
                            @endif
                            @if ($evaluasi->rekomendasi_lanjutan)
                                <p class="mt-1 pl-4 text-xs leading-relaxed text-gray-500">Rekomendasi lanjutan: {{ $evaluasi->rekomendasi_lanjutan }}</p>
                            @endif
                            <div class="mt-2 flex items-center gap-3 pl-4">
                                <a href="{{ route('guru.evaluasi-tindak-lanjut.edit', $evaluasi) }}" dusk="ubah-evaluasi-{{ $evaluasi->id }}"
                                    aria-label="Ubah evaluasi {{ $evaluasi->tanggal_evaluasi?->format('d/m/Y') }}"
                                    class="inline-flex items-center gap-[5px] whitespace-nowrap rounded-lg border border-transparent bg-[#FFF7E6] px-2.5 py-1 text-xs font-semibold text-[#D97706] transition-colors hover:border-[#D97706] motion-reduce:transition-none">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.5 5.5l4 4M4 20l1-4.5L15.8 4.7a1.8 1.8 0 012.5 0l1 1a1.8 1.8 0 010 2.5L8.5 19 4 20z" />
                                    </svg>
                                    Ubah
                                </a>
                                @if ($evaluasi->diubah_pada && $evaluasi->dibuat_pada && $evaluasi->diubah_pada->gt($evaluasi->dibuat_pada))
                                    <span class="text-xs text-gray-400">Diubah {{ $evaluasi->diubah_pada->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            @unless ($selesai)
                <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500">Evaluasi berikutnya disarankan setelah ada observasi baru.</p>
            @endunless
        </section>
    </div>

    <p class="mt-4 text-xs text-gray-500">
        @if ($dicatat)
            Dicatat {{ $dicatat->waktu?->format('d/m/Y H:i') }} oleh {{ $dicatat->pengguna?->nama ?? '-' }}
        @endif
        @if ($diubah)
            · Diubah {{ $diubah->waktu?->format('d/m/Y H:i') }}
        @endif
    </p>

    {{-- Modal tautkan observasi berikutnya --}}
    @unless ($selesai)
        <dialog id="modal-tautkan" dusk="modal-tautkan" aria-labelledby="judul-modal-tautkan"
            class="m-auto w-full max-w-xl rounded-2xl p-0 shadow-xl backdrop:bg-gray-900/50" @if ($bukaModal) data-buka-otomatis @endif>
            <form method="POST" action="{{ route('guru.evaluasi-tindak-lanjut.tautkan', $tindakLanjut) }}" data-form-tautkan>
                @csrf
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-5">
                    <div>
                        <h2 id="judul-modal-tautkan" class="text-lg font-semibold">Tautkan observasi berikutnya</h2>
                        <p class="mt-1 text-sm text-gray-600">Pilih observasi {{ $anak->nama }} yang dicatat setelah tanggal mulai tindak lanjut ({{ $mulai }}). Observasi yang sudah ditautkan ke tindak lanjut lain tidak ditampilkan.</p>
                    </div>
                    <button type="button" data-tutup-modal aria-label="Tutup" class="rounded-lg p-1 text-gray-500 hover:bg-gray-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <div class="max-h-[60vh] overflow-y-auto px-6 py-4">
                    @if ($errors->has('observasi_ids') || $errors->has('observasi_ids.*'))
                        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" dusk="galat-tautkan">
                            {{ $errors->first('observasi_ids') ?: $errors->first('observasi_ids.*') }}
                        </p>
                    @endif

                    @if ($kandidatObservasi->isNotEmpty())
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="filter-aspek" class="sr-only">Aspek</label>
                                <select id="filter-aspek" data-filter-modal="aspek" dusk="filter-aspek" class="{{ $kelasKontrol }}">
                                    <option value="">Aspek: Semua</option>
                                    @foreach ($pilihanAspek as $id => $nama)
                                        <option value="{{ $id }}">Aspek: {{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="filter-aktivitas" class="sr-only">Aktivitas</label>
                                <select id="filter-aktivitas" data-filter-modal="aktivitas" dusk="filter-aktivitas" class="{{ $kelasKontrol }}">
                                    <option value="">Aktivitas: Semua</option>
                                    @foreach ($pilihanAktivitas as $id => $nama)
                                        <option value="{{ $id }}">Aktivitas: {{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <fieldset class="mt-4">
                            <legend class="sr-only">Observasi yang dapat ditautkan</legend>
                            <div class="space-y-2">
                                @foreach ($kandidatObservasi as $observasi)
                                    <label dusk="kandidat-{{ $observasi->id }}" data-kandidat data-aspek="{{ $observasi->aspek_id }}" data-aktivitas="{{ $observasi->aktivitas_id }}"
                                        class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 px-4 py-3 hover:bg-gray-50 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50/60">
                                        <input type="checkbox" name="observasi_ids[]" value="{{ $observasi->id }}" @checked(in_array($observasi->id, $dipilihLama, true))
                                            class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-900 focus:ring-indigo-200">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-semibold text-gray-900">{{ $observasi->tanggal->format('d/m/Y') }}</span>
                                            <span class="block text-xs text-gray-600">{{ $observasi->aktivitas?->nama ?? '-' }} · {{ $observasi->strategi?->nama ?? '-' }} · {{ $observasi->aspek?->nama ?? '-' }}</span>
                                        </span>
                                        <span class="{{ $kelasBadge }} {{ $badgeRespons[$observasi->kategori_respons->value] }}">{{ $observasi->kategori_respons->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p data-filter-kosong hidden class="mt-3 text-center text-sm text-gray-600">Tidak ada observasi yang cocok dengan filter.</p>
                        </fieldset>
                    @endif

                    <p class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" dusk="info-catat-observasi">
                        <span>{{ $kandidatObservasi->isEmpty() ? 'Belum ada observasi yang cocok.' : 'Belum ada observasi yang cocok?' }} Catat observasi baru dulu di menu Observasi.</span>
                        <a href="{{ route('guru.observasi.create') }}" class="font-semibold text-indigo-900 hover:underline">Catat observasi</a>
                    </p>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-6 py-4">
                    <p class="text-sm text-gray-600"><span data-jumlah-dipilih>0</span> observasi dipilih</p>
                    <div class="flex gap-2">
                        <button type="button" data-tutup-modal class="{{ $tombolGaris }}">Batal</button>
                        <button type="submit" dusk="tombol-simpan-tautan" data-tombol-tautkan disabled class="{{ $tombolUtama }} disabled:cursor-not-allowed disabled:opacity-50">Tautkan Observasi</button>
                    </div>
                </div>
            </form>
        </dialog>
    @endunless

    <script>
        (() => {
            const modal = document.getElementById('modal-tautkan');

            document.querySelectorAll('[data-konfirmasi]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (! window.confirm(form.dataset.konfirmasi)) {
                        event.preventDefault();
                    }
                });
            });

            if (! modal) {
                return;
            }

            const kandidat = [...modal.querySelectorAll('[data-kandidat]')];
            const tombolTautkan = modal.querySelector('[data-tombol-tautkan]');
            const jumlahDipilih = modal.querySelector('[data-jumlah-dipilih]');
            const filterKosong = modal.querySelector('[data-filter-kosong]');
            const filter = {
                aspek: modal.querySelector('[data-filter-modal="aspek"]'),
                aktivitas: modal.querySelector('[data-filter-modal="aktivitas"]'),
            };

            const perbaruiJumlah = () => {
                const jumlah = kandidat.filter((label) => label.querySelector('input').checked).length;
                jumlahDipilih.textContent = jumlah;
                tombolTautkan.disabled = jumlah === 0;
                tombolTautkan.textContent = jumlah > 0 ? `Tautkan ${jumlah} Observasi` : 'Tautkan Observasi';
            };

            // Filter hanya menyembunyikan baris; pilihan yang tersembunyi tetap ikut dikirim.
            const terapkanFilter = () => {
                let tampil = 0;
                kandidat.forEach((label) => {
                    const cocok = (! filter.aspek.value || label.dataset.aspek === filter.aspek.value)
                        && (! filter.aktivitas.value || label.dataset.aktivitas === filter.aktivitas.value);
                    label.hidden = ! cocok;
                    tampil += cocok ? 1 : 0;
                });
                filterKosong.hidden = tampil > 0;
            };

            kandidat.forEach((label) => label.querySelector('input').addEventListener('change', perbaruiJumlah));
            Object.values(filter).forEach((select) => select?.addEventListener('change', terapkanFilter));

            document.querySelectorAll('[data-buka-modal="modal-tautkan"]').forEach((tombol) => {
                tombol.addEventListener('click', () => modal.showModal());
            });
            modal.querySelectorAll('[data-tutup-modal]').forEach((tombol) => {
                tombol.addEventListener('click', () => modal.close());
            });

            perbaruiJumlah();
            if (modal.hasAttribute('data-buka-otomatis')) {
                modal.showModal();
            }
        })();
    </script>
</x-layouts.app>
