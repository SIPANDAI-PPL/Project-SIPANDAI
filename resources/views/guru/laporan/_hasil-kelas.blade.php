@php
    $periode = \App\Services\LaporanRingkasanService::labelPeriode($laporan);
    $namaKelas = trim(implode(' – ', array_filter([$hasil['kelas']->kelompok, $hasil['kelas']->nama_kelas])));

    $warna = [
        'terlibat_aktif' => ['chip' => 'bg-[#E0F0ED] text-[#0E5E58]', 'bar' => '#14917F'],
        'terlibat_dengan_pendampingan' => ['chip' => 'bg-[#E3EEF8] text-[#1F4E7A]', 'bar' => '#4A90C8'],
        'kurang_tertarik' => ['chip' => 'bg-[#FCEBDB] text-[#8A3F0B]', 'bar' => '#E39B4B'],
        'belum_terlibat' => ['chip' => 'bg-[#ECEFF3] text-[#3B4652]', 'bar' => '#8A97A6'],
    ];

    $warnaStatus = [
        'direncanakan' => 'bg-[#ECEFF3] text-[#3B4652]',
        'berjalan' => 'bg-[#E0F0ED] text-[#0E5E58]',
        'selesai' => 'bg-[#EEF0FF] text-[#2E2580]',
    ];
@endphp

<section class="flex-1 rounded-[14px] border border-[#E2E8F0] bg-white {{ $lega ? 'p-6' : 'p-5' }}" aria-label="Hasil laporan">
  <div class="flex flex-wrap items-start justify-between gap-3">
    <div>
      <div class="text-xs font-bold uppercase tracking-[0.06em] text-[#2E2580]">Laporan Per Kelas</div>
      <h2 class="m-0 font-extrabold text-[#17212B] {{ $lega ? 'mb-[2px] mt-1 text-[22px]' : 'mb-[2px] mt-[2px] text-[21px]' }}">Ringkasan Observasi — {{ $namaKelas }}</h2>
      <div class="text-[13px] text-[#4E5B66]">Guru pengampu: {{ $laporan->guru->nama }} · {{ $periode }}</div>
    </div>

    {{-- PBI-21: unduh PDF/Excel. Nonaktif jika periode tidak memuat observasi. --}}
    <div class="flex gap-2">
      @foreach (['pdf' => 'Unduh PDF', 'xlsx' => 'Unduh Excel'] as $format => $teks)
        @if ($hasil['kosong'])
          <span aria-disabled="true" title="Tidak ada data pada periode ini" dusk="{{ $format === 'pdf' ? 'unduh-pdf' : 'unduh-excel' }}" class="inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-[10px] border border-[#2E2580] bg-white px-4 text-[13px] font-bold text-[#2E2580] opacity-50">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"></path></svg>
            {{ $teks }}
          </span>
        @else
          <a href="{{ route('guru.laporan.unduh', [$laporan, $format]) }}" dusk="{{ $format === 'pdf' ? 'unduh-pdf' : 'unduh-excel' }}" class="inline-flex h-10 items-center gap-2 rounded-[10px] border border-[#2E2580] bg-white px-4 text-[13px] font-bold text-[#2E2580] no-underline hover:bg-[#EEF0FF]">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"></path></svg>
            {{ $teks }}
          </a>
        @endif
      @endforeach
    </div>
  </div>

  @unless ($hasil['kosong'])
    <div class="mb-4 mt-[14px] flex flex-wrap gap-[10px] border-t border-[#E2E8F0] pt-[14px]">
      <div class="min-w-[150px] flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[14px] py-2">
        <div class="text-[11.5px] font-semibold text-[#64748B]">Anak diobservasi</div>
        <div class="text-[22px] font-extrabold leading-[1.25] text-[#17212B]">{{ $hasil['anakDiobservasi'] }} <span class="text-[13px] font-semibold text-[#64748B]">dari {{ $hasil['jumlahAnak'] }}</span></div>
      </div>
      <div class="min-w-[150px] flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[14px] py-2">
        <div class="text-[11.5px] font-semibold text-[#64748B]">Observasi</div>
        <div class="text-[22px] font-extrabold leading-[1.25] text-[#17212B]">{{ $hasil['total'] }}</div>
      </div>
      <div class="min-w-[150px] flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[14px] py-2">
        <div class="text-[11.5px] font-semibold text-[#64748B]">Tindak lanjut</div>
        <div class="text-[22px] font-extrabold leading-[1.25] text-[#17212B]">{{ array_sum($hasil['statusTindakLanjut']) }}</div>
      </div>
    </div>
  @endunless

  @if ($hasil['kosong'])
    <div role="status" class="flex flex-col items-center gap-3 border-t border-[#E2E8F0] px-6 pb-12 pt-16 text-center">
      <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#2E2580" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h8l4 4v14H6z"></path><path d="M14 3v4h4"></path><circle cx="12" cy="14" r="2.5"></circle><path d="m14 16 2 2"></path></svg>
      <h3 class="m-0 text-xl font-extrabold text-[#17212B]">Tidak ada observasi pada periode ini</h3>
      <p class="m-0 max-w-[440px] text-sm leading-[1.6] text-[#4E5B66]">Belum ada catatan observasi untuk {{ $namaKelas }} pada {{ $periode }}, sehingga laporan tidak dapat disusun. Pilih periode lain yang memuat observasi.</p>
      <a href="{{ route('guru.laporan.index', ['jenis' => 'kelas', 'kelas_id' => $hasil['kelas']->id]) }}" class="mt-1.5 inline-flex h-[42px] items-center justify-center rounded-[10px] bg-[#2E2580] px-5 text-sm font-bold text-white no-underline">Ubah periode</a>
    </div>
  @else
    <div class="flex flex-wrap items-start gap-5">
      <div class="min-w-0 flex-1 basis-[290px]">
        <h3 class="m-0 mb-[10px] text-sm font-extrabold text-[#17212B]">Sebaran respons seluruh kelas</h3>
        <div role="img" aria-label="Sebaran respons kelas" class="mb-[10px] flex h-3 overflow-hidden rounded-full">
          @foreach ($hasil['sebaran'] as $kode => $item)
            <div style="width: {{ $item['persen'] }}%; background: {{ $warna[$kode]['bar'] }}"></div>
          @endforeach
        </div>
        <div class="flex flex-col gap-[6px]">
          @foreach ($hasil['sebaran'] as $kode => $item)
            <div class="flex items-center justify-between gap-2">
              <span class="inline-flex items-center gap-[7px] rounded-full px-[10px] py-[3px] text-[12.5px] font-bold {{ $warna[$kode]['chip'] }}"><i class="h-2 w-2 rounded-full bg-current"></i>{{ $item['label'] }}</span>
              <span class="text-[13px] font-bold text-[#17212B]">{{ $item['jumlah'] }} ({{ $item['persen'] }}%)</span>
            </div>
          @endforeach
        </div>
        <p class="mb-0 mt-[10px] rounded-[10px] border border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs leading-[1.5] text-[#5B6776]">Pola ini adalah ringkasan data observasi pada periode terpilih, bukan penilaian tetap terhadap anak.</p>
      </div>

      <div class="min-w-0 flex-1 basis-[290px]">
        <h3 class="m-0 mb-[10px] text-sm font-extrabold text-[#17212B]">Status tindak lanjut di kelas</h3>
        <div class="mb-4 flex gap-2">
          <div class="flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[10px] py-2">
            <span class="inline-flex rounded-full px-[10px] py-[2px] text-xs font-bold {{ $warnaStatus['direncanakan'] }}">Direncanakan</span>
            <div class="mt-1 text-[22px] font-extrabold text-[#17212B]">{{ $hasil['statusTindakLanjut']['direncanakan'] }}</div>
          </div>
          <div class="flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[10px] py-2">
            <span class="inline-flex rounded-full px-[10px] py-[2px] text-xs font-bold {{ $warnaStatus['berjalan'] }}">Berjalan</span>
            <div class="mt-1 text-[22px] font-extrabold text-[#17212B]">{{ $hasil['statusTindakLanjut']['berjalan'] }}</div>
          </div>
          <div class="flex-1 rounded-xl border border-[#E2E8F0] bg-white px-[10px] py-2">
            <span class="inline-flex rounded-full px-[10px] py-[2px] text-xs font-bold {{ $warnaStatus['selesai'] }}">Selesai</span>
            <div class="mt-1 text-[22px] font-extrabold text-[#17212B]">{{ $hasil['statusTindakLanjut']['selesai'] }}</div>
          </div>
        </div>
        <h3 class="m-0 mb-[10px] text-sm font-extrabold text-[#17212B]">Kesimpulan evaluasi</h3>
        <div class="rounded-r-[10px] border-l-4 border-[#2E2580] bg-[#F5F4FC] px-[14px] py-3 text-[12.5px] leading-[1.6] text-[#17212B]">{{ $hasil['kesimpulan'] }}</div>
      </div>
    </div>

    <h3 class="mb-[10px] mt-5 text-sm font-extrabold text-[#17212B]">Ringkasan per anak</h3>
    <div class="overflow-hidden rounded-xl border border-[#E2E8F0]">
      <table class="w-full border-collapse">
        <thead>
          <tr>
            <th class="bg-[#F8FAFC] px-3 py-2 text-left text-xs font-semibold text-[#64748B]">Anak</th>
            <th class="bg-[#F8FAFC] px-3 py-2 text-left text-xs font-semibold text-[#64748B]">Observasi</th>
            <th class="bg-[#F8FAFC] px-3 py-2 text-left text-xs font-semibold text-[#64748B]">Respons terbanyak</th>
            <th class="bg-[#F8FAFC] px-3 py-2 text-left text-xs font-semibold text-[#64748B]">Tindak lanjut</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($hasil['ringkasanPerAnak'] as $baris)
            <tr>
              <td class="border-t border-[#E2E8F0] px-3 py-2 text-[13px] font-bold text-[#17212B]">{{ $baris['nama'] }}</td>
              <td class="border-t border-[#E2E8F0] px-3 py-2 text-[13px] text-[#17212B]">{{ $baris['total'] }}</td>
              <td class="border-t border-[#E2E8F0] px-3 py-2 text-[13px] text-[#17212B]">
                @if ($baris['belum_diobservasi'])
                  <span class="text-[#64748B]">Belum diobservasi</span>
                @else
                  <span class="inline-flex items-center gap-[7px] rounded-full px-[10px] py-[2px] text-xs font-bold {{ $warna[$baris['respons_terbanyak_kode']]['chip'] ?? 'bg-[#ECEFF3] text-[#3B4652]' }}"><i class="h-2 w-2 rounded-full bg-current"></i>{{ $baris['respons_terbanyak'] }}</span>
                @endif
              </td>
              <td class="border-t border-[#E2E8F0] px-3 py-2 text-[13px] text-[#17212B]">
                @if ($baris['status_tindak_lanjut'])
                  <span class="inline-flex rounded-full px-[10px] py-[2px] text-xs font-bold {{ $warnaStatus[$baris['status_tindak_lanjut']] ?? 'bg-[#ECEFF3] text-[#3B4652]' }}">{{ ucfirst($baris['status_tindak_lanjut']) }}</span>
                @else
                  <span class="text-[#64748B]">–</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
      <div class="border-t border-[#E2E8F0] bg-[#F8FAFC] px-3 py-2 text-xs text-[#64748B]">Menampilkan {{ count($hasil['ringkasanPerAnak']) }} dari {{ $hasil['jumlahAnak'] }} anak</div>
    </div>
  @endif

  @unless ($hasil['kosong'])
    <p class="mb-0 mt-3 text-xs text-[#64748B]">Disusun oleh {{ $laporan->guru->nama }} · {{ $laporan->dibuat_pada?->copy()->locale('id')->translatedFormat('j M Y, H.i') }} · tersimpan di riwayat laporan</p>
  @endunless
</section>
