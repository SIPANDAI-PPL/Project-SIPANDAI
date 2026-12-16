<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\SimpanRppRequest;
use App\Http\Requests\Guru\UbahRppRequest;
use App\Models\Rpp;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelolaRppController extends Controller
{
    // Fitur: PBI-6 Kelola Rancangan Pelaksanaan Pembelajaran (RPP)

    private const DISK = 'local';

    private const FOLDER = 'rpp';

    private const PER_HALAMAN = 10;

    public function index(Request $request): View
    {
        $guru = $request->user();

        $daftarRpp = Rpp::query()
            ->whereIn('kelas_id', $guru->kelasDiampu()->select('id'))
            ->with('kelas')
            ->orderByDesc('diunggah_pada')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN);

        return view('guru.rpp.index', ['daftarRpp' => $daftarRpp]);
    }

    public function create(Request $request): View
    {
        return view('guru.rpp.form', [
            'rpp' => null,
            'daftarKelas' => $this->kelasGuru($request),
        ]);
    }

    public function store(SimpanRppRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $berkas = $request->file('berkas');

        Rpp::create([
            'guru_id' => $request->user()->id,
            'kelas_id' => $data['kelas_id'],
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
        ] + $this->infoBerkas($berkas));

        return redirect()->route('guru.rpp.index')->with('status', 'RPP berhasil disimpan.');
    }

    public function edit(Request $request, Rpp $rpp): View
    {
        $this->izinkan($rpp);

        return view('guru.rpp.form', [
            'rpp' => $rpp,
            'daftarKelas' => $this->kelasGuru($request),
        ]);
    }

    public function update(UbahRppRequest $request, Rpp $rpp): RedirectResponse
    {
        $this->izinkan($rpp);

        $data = $request->validated();
        $pathLama = $rpp->path_file;

        $rpp->fill([
            'kelas_id' => $data['kelas_id'],
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
        ]);

        $berkas = $request->file('berkas');
        if ($berkas) {
            $rpp->fill($this->infoBerkas($berkas));
        }

        $rpp->save();

        // File lama dihapus setelah data baru tersimpan.
        if ($berkas && $pathLama !== $rpp->path_file) {
            Storage::disk(self::DISK)->delete($pathLama);
        }

        return redirect()->route('guru.rpp.index')->with('status', 'RPP berhasil diubah.');
    }

    public function destroy(Rpp $rpp): RedirectResponse
    {
        $this->izinkan($rpp);

        $path = $rpp->path_file;
        $rpp->delete();
        Storage::disk(self::DISK)->delete($path);

        return redirect()->route('guru.rpp.index')->with('status', 'RPP berhasil dihapus.');
    }

    /** Melihat file langsung di browser. */
    public function berkas(Rpp $rpp): StreamedResponse
    {
        $this->izinkan($rpp);
        $this->pastikanFileAda($rpp);

        return Storage::disk(self::DISK)->response($rpp->path_file, $rpp->nama_file, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function unduh(Rpp $rpp): StreamedResponse
    {
        $this->izinkan($rpp);
        $this->pastikanFileAda($rpp);

        return Storage::disk(self::DISK)->download($rpp->path_file, $rpp->nama_file);
    }

    /** Hak akses lewat RppPolicy (NFR-04): guru lain ditolak 403. */
    private function izinkan(Rpp $rpp): void
    {
        abort_unless(auth()->user()->can('kelola', $rpp), 403, 'Akses ditolak.');
    }

    private function pastikanFileAda(Rpp $rpp): void
    {
        abort_unless(Storage::disk(self::DISK)->exists($rpp->path_file), 404, 'File RPP tidak ditemukan.');
    }

    /** Hanya kelas yang diampu guru yang login. */
    private function kelasGuru(Request $request): Collection
    {
        return $request->user()->kelasDiampu()
            ->orderByDesc('tahun_ajaran')
            ->orderBy('kelompok')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Simpan file ke penyimpanan server; basis data hanya menyimpan informasinya.
     *
     * @return array{nama_file: string, path_file: string, tipe_file: string, ukuran_file: int}
     */
    private function infoBerkas(UploadedFile $berkas): array
    {
        return [
            'nama_file' => $berkas->getClientOriginalName(),
            'path_file' => $berkas->store(self::FOLDER, self::DISK),
            'tipe_file' => 'pdf',
            'ukuran_file' => $berkas->getSize(),
        ];
    }
}
