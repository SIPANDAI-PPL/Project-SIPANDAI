{{--
    PBI-19 Satu panel perbandingan (sebelum atau sesudah strategi).
    Butuh: $judul, $kunci ('sebelum'|'sesudah'), $panel, $pesanKosong, $warna (RingkasanPolaResponsService::WARNA), $layanan.
--}}
<section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5" aria-labelledby="judul-{{ $kunci }}" dusk="panel-{{ $kunci }}">
    <div class="flex items-baseline justify-between gap-3">
        <h2 id="judul-{{ $kunci }}" class="text-base font-semibold text-gray-900">{{ $judul }}</h2>
        <span class="text-xs text-gray-500" dusk="total-{{ $kunci }}">{{ $panel['total'] }} observasi</span>
    </div>

    @if ($panel['total'] === 0)
        <p class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status" dusk="kosong-{{ $kunci }}">{{ $pesanKosong }}</p>
    @else
        <p class="mt-3 text-sm text-gray-700">
            @if ($panel['dominan'])
                Paling sering: <span class="font-semibold" dusk="dominan-{{ $kunci }}">{{ $layanan->labelKategori($panel['dominan']) }}</span>
            @else
                <span dusk="dominan-{{ $kunci }}">Bervariasi</span>
            @endif
            · respons antusias {{ $layanan->formatPersen($panel['persenTerlibat']) }}%
        </p>

        <div class="mt-3 flex h-3 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
            @foreach ($panel['persen'] as $kategori => $persen)
                @if ($persen > 0)
                    <span style="width: {{ $persen }}%; background-color: {{ $warna[$kategori] }}"></span>
                @endif
            @endforeach
        </div>

        <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-gray-700">
            @foreach ($panel['frekuensi'] as $kategori => $jumlah)
                <li class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $warna[$kategori] }}" aria-hidden="true"></span>
                    {{ $layanan->labelKategoriKode($kategori) }}:
                    <span class="font-semibold">{{ $jumlah }}</span> ({{ $layanan->formatPersen($panel['persen'][$kategori]) }}%)
                </li>
            @endforeach
        </ul>

        <h3 class="mt-5 text-sm font-semibold text-gray-900">Catatan observasi</h3>
        <ol class="mt-2 divide-y divide-gray-100">
            @foreach ($panel['observasi']->take(8) as $observasi)
                <li class="py-2.5" dusk="observasi-{{ $kunci }}-{{ $observasi->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-gray-900">{{ $observasi->tanggal->format('d/m/Y') }} · {{ $observasi->aktivitas?->nama ?? '-' }} · {{ $observasi->aspek?->nama ?? '-' }}</p>
                        <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium text-white" style="background-color: {{ $warna[$observasi->kategori_respons->value] }}">{{ $layanan->labelKategori($observasi->kategori_respons) }}</span>
                    </div>
                    @if ($observasi->catatan_pendukung)
                        <p class="mt-0.5 text-sm text-gray-600">{{ $observasi->catatan_pendukung }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
        @if ($panel['total'] > 8)
            <p class="mt-1 text-xs text-gray-500">Menampilkan 8 observasi terbaru dari {{ $panel['total'] }}. Persempit rentang tanggal untuk melihat yang lain.</p>
        @endif
    @endif
</section>
