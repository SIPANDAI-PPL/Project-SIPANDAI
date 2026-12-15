{{--
    Fitur: PBI-6 Kelola RPP. Daftar RPP kelas yang diampu guru.
    Butuh: $daftarRpp (paginator, relasi kelas dimuat).
--}}
<x-layouts.app title="RPP">
    <nav aria-label="Breadcrumb" class="text-sm text-gray-500">
        <span aria-current="page">RPP</span>
    </nav>

    <h1 class="mt-2 text-2xl font-semibold">RPP &amp; Capaian Pembelajaran</h1>

    {{-- Tombol di bawah judul agar tidak tertutup notifikasi berhasil di kanan atas. --}}
    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-gray-600">Daftar RPP untuk kelas yang Anda ampu.</p>
        <a href="{{ route('guru.rpp.create') }}" dusk="tombol-unggah"
            class="inline-flex items-center justify-center rounded-lg bg-indigo-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800">Unggah RPP</a>
    </div>

    @if (session('status'))
        <x-notifikasi-toast dusk="pesan-status" judul="Berhasil" :pesan="session('status')" />
    @endif

    <div class="mt-6 overflow-x-auto rounded-2xl border border-gray-200 bg-white">
        <table class="min-w-full text-left text-sm" dusk="tabel-rpp">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Tema</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Jenis</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Kelas</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Periode berlaku</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Nama file</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Waktu unggah</th>
                    <th scope="col" class="px-4 py-3 font-semibold text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarRpp as $rpp)
                    <tr dusk="baris-rpp-{{ $rpp->id }}">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $rpp->judul }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">{{ $rpp->jenis }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $rpp->kelas?->nama_kelas }} · {{ $rpp->kelas?->tahun_ajaran }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $rpp->tanggal_mulai->format('d/m/Y') }} – {{ $rpp->tanggal_selesai->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 break-all">{{ $rpp->nama_file }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $rpp->diunggah_pada?->format('d/m/Y H:i') }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('guru.rpp.berkas', $rpp) }}" target="_blank" rel="noopener" class="font-medium text-indigo-800 hover:underline">Lihat</a>
                            <a href="{{ route('guru.rpp.unduh', $rpp) }}" class="ml-3 font-medium text-indigo-800 hover:underline">Unduh</a>
                            <a href="{{ route('guru.rpp.edit', $rpp) }}" class="ml-3 font-medium text-indigo-800 hover:underline">Ubah</a>
                            <button type="button" data-buka-hapus
                                data-aksi="{{ route('guru.rpp.destroy', $rpp) }}"
                                data-judul="{{ $rpp->judul }}"
                                dusk="hapus-rpp-{{ $rpp->id }}"
                                class="ml-3 font-medium text-red-700 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-gray-500" dusk="rpp-kosong">
                            Belum ada RPP. Tekan "Unggah RPP" untuk menambahkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarRpp->links() }}</div>

    <dialog id="dialog-hapus-rpp" aria-labelledby="judul-hapus-rpp" dusk="dialog-hapus-rpp"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-gray-200 p-0 backdrop:bg-gray-900/50">
        <form method="POST" action="" id="form-hapus-rpp">
            @csrf
            @method('DELETE')
            <div class="space-y-4 p-5 sm:p-6">
                <div>
                    <h2 id="judul-hapus-rpp" class="text-lg font-semibold text-gray-900">Hapus RPP?</h2>
                    <p class="mt-2 text-sm text-gray-600">
                        RPP <span class="font-medium text-gray-900" id="nama-rpp-hapus"></span>
                        beserta file PDF-nya akan dihapus dan tidak dapat dikembalikan.
                    </p>
                </div>
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-tutup-hapus
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                    <button type="submit" dusk="konfirmasi-hapus-rpp"
                        class="rounded-lg bg-red-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-800">Hapus RPP</button>
                </div>
            </div>
        </form>
    </dialog>

    <script>
        (() => {
            const dialog = document.getElementById('dialog-hapus-rpp');
            const form = document.getElementById('form-hapus-rpp');
            const nama = document.getElementById('nama-rpp-hapus');

            document.querySelectorAll('[data-buka-hapus]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    form.action = tombol.dataset.aksi;
                    nama.textContent = '"' + tombol.dataset.judul + '"';
                    dialog.showModal();
                });
            });

            dialog.querySelectorAll('[data-tutup-hapus]').forEach((tombol) => {
                tombol.addEventListener('click', () => dialog.close());
            });
        })();
    </script>
</x-layouts.app>
