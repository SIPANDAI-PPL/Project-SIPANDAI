<x-layouts.app title="Laporan Ringkasan">
  @php
      $adaLaporan = isset($laporan) && $laporan && isset($hasil);
      $kosong = $adaLaporan && ! empty($hasil['kosong']);
      $adaError = $errors->any();

      // Mockup 1-2 (laporan tampil) memakai panel kiri ringkas; mockup 3-4
      // (awal, validasi, periode kosong) memakai panel kiri lega.
      $lega = ! $adaLaporan || $kosong;

      // Riwayat ikut tampil di panel ringkas dan keadaan awal, disembunyikan
      // pada keadaan validasi dan periode kosong sesuai mockup.
      $tampilkanRiwayat = ! $adaError && ! $kosong;

      $cetakKelas = fn ($kelas) => trim(implode(' – ', array_filter([$kelas?->kelompok, $kelas?->nama_kelas])));

      $padKartu = $lega ? 'p-5' : 'p-4';
      $lebarKiri = $lega ? 'lg:w-[360px]' : 'lg:w-[280px]';
      $jarakUtama = $lega ? 'gap-5' : 'gap-4';
      $tinggiField = $lega ? 'h-11' : 'h-10';
      $padField = $lega ? 'px-3.5' : 'px-3';
      $padTanggal = $lega ? 'px-3.5' : 'px-[10px]';
      $mbLabel = $lega ? 'mb-1.5' : 'mb-1';
      $mbField = $lega ? 'mb-3.5' : 'mb-2.5';
      $gapTanggal = $lega ? 'gap-3' : 'gap-2';
      $polaJenis = $lega ? 'flex flex-col gap-2' : 'flex gap-2';
      $tinggiTombol = $lega ? 'h-11' : 'h-[42px]';
      $gayaSec = 'm-0 font-extrabold text-[#17212B] '.($lega ? 'mb-3 text-[15px]' : 'mb-[10px] text-[14px]');
      $gayaLabel = "block text-xs font-semibold text-[#64748B] {$mbLabel}";
      $gayaField = "w-full rounded-[10px] {$padField} text-sm text-[#17212B] {$tinggiField}";
      $gayaTanggal = "w-full rounded-[10px] {$padTanggal} text-[#17212B] {$tinggiField} ".($lega ? 'text-sm' : 'text-[13px]');
  @endphp

  <div class="w-full">
    <div class="flex items-center gap-2 text-[13px] text-slate-500">
      <a href="{{ route('guru.laporan.index') }}" class="font-semibold text-[#2E2580] no-underline">Laporan</a>
      <span aria-hidden="true">›</span>
      <span class="font-bold text-[#17212B]">Susun laporan</span>
    </div>

    @if ($lega)
      <h1 class="mb-1 mt-3 text-[30px] font-extrabold text-[#17212B]">Laporan Ringkasan</h1>
      <p class="mb-[22px] text-sm text-[#4E5B66]">Susun ringkasan observasi dan evaluasi per anak atau per kelas untuk periode tertentu.</p>
    @else
      <div class="mb-4 mt-1.5 flex flex-wrap items-baseline gap-x-4 gap-y-1">
        <h1 class="m-0 text-[26px] font-extrabold text-[#17212B]">Laporan Ringkasan</h1>
        <p class="m-0 text-sm text-[#4E5B66]">Susun ringkasan observasi dan evaluasi per anak atau per kelas untuk periode tertentu.</p>
      </div>
    @endif

    <div class="flex flex-wrap items-start {{ $jarakUtama }}">
      <div class="flex w-full flex-col gap-4 lg:flex-none {{ $lebarKiri }}">
        <section class="rounded-[14px] border border-[#E2E8F0] bg-white {{ $padKartu }}" aria-label="Susun laporan">
          @if ($adaError)
            <div role="alert" class="mb-4 flex items-start gap-2.5 rounded-[10px] border border-[#F5B5B0] bg-[#FDECEC] px-3.5 py-3">
              <svg class="mt-px h-[18px] w-[18px] flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 8v5M12 16.5h.01"></path>
              </svg>
              <div>
                <div class="text-[13px] font-extrabold text-[#8A1C12]">Laporan belum dapat disusun</div>
                <div class="mt-0.5 text-xs text-[#8A1C12]">Periksa {{ $errors->count() }} isian yang ditandai di bawah ini.</div>
              </div>
            </div>
          @endif

          <h2 class="{{ $gayaSec }}">Susun laporan</h2>

          <form method="POST" action="{{ route('guru.laporan.store') }}">
            @csrf

            <span class="{{ $gayaLabel }}">Jenis laporan</span>
            <div class="{{ $polaJenis }} {{ $lega ? 'mb-4' : 'mb-3' }}">
              <label @class([
                  'flex cursor-pointer items-start rounded-xl border border-[#CBD5E1] bg-white transition-colors',
                  'flex-1 gap-2 px-3 py-[10px]' => ! $lega,
                  'gap-3 px-3.5 py-3' => $lega,
                  'has-[:checked]:border-[1.5px] has-[:checked]:border-[#2E2580] has-[:checked]:bg-[#EEF0FF]',
              ])>
                <input type="radio" name="jenis" value="anak" class="peer sr-only" @checked($jenis === 'anak') onchange="toggleJenisLaporan(this.value)">
                <span @class([
                    'flex-none rounded-full border-2 border-[#94A3B8] peer-checked:border-[#2E2580] peer-checked:bg-[radial-gradient(circle,#2E2580_0_45%,#fff_50%)]',
                    'mt-0.5 h-4 w-4' => ! $lega,
                    'mt-0.5 h-[18px] w-[18px]' => $lega,
                ])></span>
                <span>
                  <span class="block text-sm font-bold text-[#17212B]">Per anak</span>
                  <span class="block text-[#64748B] {{ $lega ? 'text-xs' : 'text-[11.5px]' }}">{{ $lega ? 'Ringkasan satu anak dalam periode' : 'Satu anak' }}</span>
                </span>
              </label>

              <label @class([
                  'flex cursor-pointer items-start rounded-xl border border-[#CBD5E1] bg-white transition-colors',
                  'flex-1 gap-2 px-3 py-[10px]' => ! $lega,
                  'gap-3 px-3.5 py-3' => $lega,
                  'has-[:checked]:border-[1.5px] has-[:checked]:border-[#2E2580] has-[:checked]:bg-[#EEF0FF]',
              ])>
                <input type="radio" name="jenis" value="kelas" class="peer sr-only" @checked($jenis === 'kelas') onchange="toggleJenisLaporan(this.value)">
                <span @class([
                    'flex-none rounded-full border-2 border-[#94A3B8] peer-checked:border-[#2E2580] peer-checked:bg-[radial-gradient(circle,#2E2580_0_45%,#fff_50%)]',
                    'mt-0.5 h-4 w-4' => ! $lega,
                    'mt-0.5 h-[18px] w-[18px]' => $lega,
                ])></span>
                <span>
                  <span class="block text-sm font-bold text-[#17212B]">Per kelas</span>
                  <span class="block text-[#64748B] {{ $lega ? 'text-xs' : 'text-[11.5px]' }}">{{ $lega ? 'Ringkasan seluruh anak di satu kelas' : 'Satu kelas' }}</span>
                </span>
              </label>
            </div>
            @error('jenis')
              <p class="-mt-2 mb-3 flex items-center gap-1.5 text-xs font-semibold text-[#B42318]">
                <svg class="h-3.5 w-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16.5h.01"></path></svg>{{ $message }}
              </p>
            @enderror

            <div class="{{ $mbField }}">
              <label for="kelas_id" class="{{ $gayaLabel }}">Kelas</label>
              <div class="relative">
                <select id="kelas_id" name="kelas_id" onchange="gantiKelasLaporan(this.value)" style="background-image: none;" @class([
                    $gayaField,
                    'appearance-none pr-9',
                    'border-[1.5px] border-[#B42318] bg-[#FFF8F7]' => $errors->has('kelas_id'),
                    'border border-[#CBD5E1] bg-white' => ! $errors->has('kelas_id'),
                ])>
                  @foreach ($daftarKelas as $kelas)
                    <option value="{{ $kelas->id }}" @selected((int) ($kelasAktif?->id) === $kelas->id)>
                      {{ $cetakKelas($kelas) }}
                    </option>
                  @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="{{ $errors->has('kelas_id') ? '#B42318' : '#64748B' }}" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
              </div>
              @error('kelas_id')
                <p class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-[#B42318]">
                  <svg class="h-3.5 w-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16.5h.01"></path></svg>{{ $message }}
                </p>
              @enderror
            </div>

            <div id="field-anak" class="{{ $jenis === 'kelas' ? 'hidden' : '' }} {{ $mbField }}">
              <label for="anak_id" class="{{ $gayaLabel }}">Anak</label>
              <div class="relative">
                <select id="anak_id" name="anak_id" style="background-image: none;" @class([
                    $gayaField,
                    'appearance-none pr-9',
                    'border-[1.5px] border-[#B42318] bg-[#FFF8F7]' => $errors->has('anak_id'),
                    'border border-[#CBD5E1] bg-white' => ! $errors->has('anak_id'),
                ])>
                  <option value="">Pilih anak</option>
                  @foreach ($daftarAnak as $anak)
                    <option value="{{ $anak->id }}" @selected((int) $anakDipilih === $anak->id)>
                      {{ $anak->nama_panggilan ?: $anak->nama }}
                    </option>
                  @endforeach
                </select>
                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="{{ $errors->has('anak_id') ? '#B42318' : '#64748B' }}" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
              </div>
              @error('anak_id')
                <p class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-[#B42318]">
                  <svg class="h-3.5 w-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16.5h.01"></path></svg>{{ $message }}
                </p>
              @enderror
            </div>

            <div class="flex {{ $gapTanggal }} {{ $lega ? ($errors->has('periode_selesai') ? 'mb-1.5' : 'mb-[18px]') : 'mb-3.5' }}">
              <div class="min-w-0 flex-1">
                <label for="periode_mulai" class="{{ $gayaLabel }}">Tanggal mulai</label>
                <input id="periode_mulai" name="periode_mulai" type="date" value="{{ $periodeMulai }}" @class([
                    $gayaTanggal,
                    'border-[1.5px] border-[#B42318] bg-[#FFF8F7]' => $errors->has('periode_mulai'),
                    'border border-[#CBD5E1] bg-white' => ! $errors->has('periode_mulai'),
                ])>
                @error('periode_mulai')
                  <p class="mt-1.5 flex items-center gap-1.5 text-xs font-semibold text-[#B42318]">
                    <svg class="h-3.5 w-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16.5h.01"></path></svg>{{ $message }}
                  </p>
                @enderror
              </div>
              <div class="min-w-0 flex-1">
                <label for="periode_selesai" class="{{ $gayaLabel }}">Tanggal selesai</label>
                <input id="periode_selesai" name="periode_selesai" type="date" value="{{ $periodeSelesai }}" @class([
                    $gayaTanggal,
                    'border-[1.5px] border-[#B42318] bg-[#FFF8F7]' => $errors->has('periode_selesai'),
                    'border border-[#CBD5E1] bg-white' => ! $errors->has('periode_selesai'),
                ])>
              </div>
            </div>
            @error('periode_selesai')
              <p class="{{ $lega ? 'mb-[18px]' : 'mb-3.5' }} flex items-center gap-1.5 text-xs font-semibold text-[#B42318]">
                <svg class="h-3.5 w-3.5 flex-none" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v5M12 16.5h.01"></path></svg>{{ $message }}
              </p>
            @enderror

            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-[10px] bg-[#2E2580] px-5 text-sm font-bold text-white {{ $tinggiTombol }}">Tampilkan laporan</button>
          </form>
        </section>

        @if ($tampilkanRiwayat)
          <section class="rounded-[14px] border border-[#E2E8F0] bg-white {{ $padKartu }}" aria-label="Riwayat laporan">
            <h2 class="{{ $gayaSec }}">Riwayat laporan</h2>
            <div class="flex flex-col">
              @forelse ($riwayat as $item)
                @php
                    $aktif = $adaLaporan && $laporan->id === $item->id;
                    $judul = $item->jenis === 'anak'
                        ? 'Per anak · '.($item->anak?->nama_panggilan ?: $item->anak?->nama ?? 'Anak')
                        : 'Per kelas · '.$cetakKelas($item->kelas);
                    $periode = \App\Services\LaporanRingkasanService::labelPeriode($item);
                    $dibuat = $item->dibuat_pada ? $item->dibuat_pada->copy()->locale('id')->translatedFormat('j M, H.i') : '-';
                @endphp
                <a href="{{ route('guru.laporan.show', $item) }}" class="block rounded-[10px] px-[10px] py-2 no-underline {{ $aktif ? 'bg-[#EEF0FF]' : 'hover:bg-slate-50' }}">
                  <div class="text-[13px] font-bold {{ $aktif ? 'text-[#2E2580]' : 'text-[#17212B]' }}">{{ $judul }}</div>
                  <div class="text-xs {{ $aktif ? 'text-[#4E5B66]' : 'text-[#64748B]' }}">{{ $periode }} · dibuat {{ $dibuat }}</div>
                </a>
              @empty
                <p class="px-[10px] py-2 text-xs text-[#64748B]">Belum ada riwayat laporan.</p>
              @endforelse
            </div>
          </section>
        @endif
      </div>

      <div class="min-w-0 flex-1">
        {{-- PBI-21: pesan jika ekspor laporan tidak membuat berkas. --}}
        @if (session('error'))
          <div role="alert" dusk="pesan-gagal-ekspor" class="mb-4 rounded-[10px] border border-[#F5B5B0] bg-[#FDECEC] px-3.5 py-3 text-[13px] font-bold text-[#8A1C12]">{{ session('error') }}</div>
        @endif
        @if ($adaLaporan)
          @if ($hasil['jenis'] === 'anak')
            @include('guru.laporan._hasil-anak', ['hasil' => $hasil, 'laporan' => $laporan, 'lega' => $lega])
          @else
            @include('guru.laporan._hasil-kelas', ['hasil' => $hasil, 'laporan' => $laporan, 'lega' => $lega])
          @endif
        @else
          <section class="flex flex-1 flex-col items-center justify-center gap-3 rounded-[14px] border border-dashed border-[#BAC3CF] bg-white px-6 py-16 text-center" aria-label="Hasil laporan">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#2E2580" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8l4 4v14H6z"></path><path d="M14 3v4h4"></path><path d="M9 13h6M9 17h6"></path></svg>
            <h2 class="m-0 text-xl font-extrabold text-[#17212B]">Laporan belum ditampilkan</h2>
            <p class="m-0 max-w-[420px] text-sm leading-6 text-[#4E5B66]">Lengkapi jenis laporan, anak atau kelas, dan periode yang valid, lalu tekan Tampilkan laporan.</p>
          </section>
        @endif
      </div>
    </div>
  </div>

  <script>
    function toggleJenisLaporan(jenis) {
      const fieldAnak = document.getElementById('field-anak');
      const inputAnak = document.getElementById('anak_id');
      const isAnak = jenis === 'anak';

      fieldAnak.classList.toggle('hidden', !isAnak);
      inputAnak.disabled = !isAnak;
      if (!isAnak) inputAnak.value = '';
    }

    function gantiKelasLaporan(kelasId) {
      const params = new URLSearchParams(window.location.search);
      params.set('kelas_id', kelasId);
      const jenis = document.querySelector('input[name="jenis"]:checked')?.value || 'anak';
      params.set('jenis', jenis);
      params.delete('anak_id');
      window.location = '{{ route('guru.laporan.index') }}?' + params.toString();
    }

    toggleJenisLaporan(document.querySelector('input[name="jenis"]:checked')?.value || 'anak');
  </script>
</x-layouts.app>
