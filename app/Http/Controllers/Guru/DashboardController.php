<?php

namespace App\Http\Controllers\Guru;

use App\Enums\KategoriRespons;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\DashboardFilterRequest;
use App\Models\Aktivitas;
use App\Models\AlternatifStrategi;
use App\Models\Anak;
use App\Models\AspekPerkembangan;
use App\Models\Observasi;
use App\Models\StrategiPembelajaran;
use App\Models\TindakLanjut;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Fitur: PBI-14 Dashboard Guru

    private const PERIODE_BAWAN = 'pekan-ini';

    private const BATAS_TERBARU = 5;

    public function index(DashboardFilterRequest $request): View|Response
    {
        $guru = $request->user();
        $daftarKelas = $guru->kelasDiampu()->orderBy('id')->get();

        if ($daftarKelas->isEmpty()) {
            return view('guru.dashboard', [
                'tanpaKelas' => true,
                'daftarKelas' => $daftarKelas,
                'kelas' => null,
                'filter' => $this->filterBawaan(),
                'filterAktif' => false,
                'jumlahAnak' => 0,
                'observasiPekanIni' => 0,
                'sudahDiobservasi' => 0,
                'tindakLanjutBerjalan' => 0,
                'observasis' => collect(),
                'totalTersaring' => 0,
                'belumObservasi' => collect(),
                'saranStrategi' => collect(),
                'tindakLanjut' => collect(),
                'kosong' => true,
                'rentangLabel' => $this->labelPekanIni(),
                'opsiFilter' => $this->opsiFilter(),
            ]);
        }

        $kelas = $daftarKelas->firstWhere('id', (int) $request->query('kelas')) ?? $daftarKelas->first();

        if ($request->filled('kelas') && (int) $request->query('kelas') !== (int) $kelas->id) {
            // NFR-04: kelas yang tidak diampu tidak boleh membuka dashboardnya.
            return response()->view('guru.dashboard-akses-ditolak', [], 403);
        }

        $data = $request->validated();
        $filter = array_merge($this->filterBawaan(), [
            'kelas' => (int) $kelas->id,
            'q' => trim((string) ($data['q'] ?? '')),
            'periode' => $data['periode'] ?? self::PERIODE_BAWAN,
            'aspek' => $data['aspek'] ?? null,
            'aktivitas' => $data['aktivitas'] ?? null,
            'strategi' => $data['strategi'] ?? null,
            'respons' => $data['respons'] ?? null,
        ]);

        $filterAktif = $filter['q'] !== ''
            || $filter['periode'] !== self::PERIODE_BAWAN
            || $filter['aspek'] !== null
            || $filter['aktivitas'] !== null
            || $filter['strategi'] !== null
            || $filter['respons'] !== null;

        $dasarObservasi = Observasi::query()
            ->whereHas('anak', fn ($query) => $query->where('kelas_id', $kelas->id));

        $rentangPekan = $this->rentangPekanIni();
        $jumlahAnak = Anak::query()
            ->where('kelas_id', $kelas->id)
            ->where('aktif', true)
            ->count();

        $observasiPekanIni = (clone $dasarObservasi)
            ->whereBetween('tanggal', $rentangPekan)
            ->count();

        $sudahDiobservasi = (clone $dasarObservasi)
            ->whereBetween('tanggal', $rentangPekan)
            ->distinct()
            ->count('anak_id');

        $tindakLanjutBerjalan = TindakLanjut::query()
            ->whereIn('status', ['berjalan'])
            ->whereHas('alternatif.anak', fn ($query) => $query->where('kelas_id', $kelas->id))
            ->count();

        $queryObservasi = (clone $dasarObservasi)
            ->with([
                'anak:id,nama,nama_panggilan',
                'aktivitas:id,nama',
                'strategi:id,nama',
                'aspek:id,nama',
            ]);

        $rentang = $this->rentangPeriode($filter['periode']);
        if ($rentang !== null) {
            $queryObservasi->whereBetween('tanggal', $rentang);
        }

        if ($filter['q'] !== '') {
            $cari = $filter['q'];
            $queryObservasi->whereHas('anak', function ($query) use ($cari) {
                $query->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nama_panggilan', 'like', "%{$cari}%");
            });
        }

        foreach (['aspek' => 'aspek_id', 'aktivitas' => 'aktivitas_id', 'strategi' => 'strategi_id'] as $kunci => $kolom) {
            if ($filter[$kunci] !== null) {
                $queryObservasi->where($kolom, $filter[$kunci]);
            }
        }

        if ($filter['respons'] !== null) {
            $queryObservasi->where('kategori_respons', $filter['respons']);
        }

        $totalTersaring = (clone $queryObservasi)->count();

        $observasis = (clone $queryObservasi)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(self::BATAS_TERBARU)
            ->get()
            ->map(fn (Observasi $observasi) => [
                'id' => $observasi->id,
                'anak' => $observasi->anak->nama_panggilan ?: $observasi->anak->nama,
                'aktivitas' => $observasi->aktivitas->nama,
                'strategi' => $observasi->strategi->nama,
                'aspek' => $observasi->aspek->nama,
                'respons' => $observasi->kategori_respons->value,
                'labelRespons' => $observasi->kategori_respons->label(),
                'tanggal' => Carbon::parse($observasi->tanggal)->locale('id')->translatedFormat('j M Y'),
                'tanggalPendek' => Carbon::parse($observasi->tanggal)->locale('id')->translatedFormat('j M'),
            ]);

        $belumObservasi = Anak::query()
            ->where('kelas_id', $kelas->id)
            ->where('aktif', true)
            ->whereDoesntHave('observasi', fn ($query) => $query->whereBetween('tanggal', $this->rentangTujuhHari()))
            ->withMax('observasi', 'tanggal')
            ->orderBy('nama')
            ->get()
            ->map(fn (Anak $anak) => [
                'id' => $anak->id,
                'nama' => $anak->nama_panggilan ?: $anak->nama,
                'terakhir' => $anak->observasi_max_tanggal === null
                    ? 'Belum pernah diobservasi'
                    : 'Terakhir '.Carbon::parse($anak->observasi_max_tanggal)->diffInDays(now()).' hari lalu',
            ]);

        $saranStrategi = AlternatifStrategi::query()
            ->where('status', 'disarankan')
            ->whereHas('anak', fn ($query) => $query->where('kelas_id', $kelas->id))
            ->with(['anak:id,nama,nama_panggilan', 'strategi:id,nama'])
            ->orderByDesc('dibuat_pada')
            ->limit(3)
            ->get()
            ->map(fn (AlternatifStrategi $alternatif) => [
                'id' => $alternatif->id,
                'anak_id' => $alternatif->anak_id,
                'anak' => $alternatif->anak->nama_panggilan ?: $alternatif->anak->nama,
                'strategi' => $alternatif->strategi->nama,
                'dasar' => $alternatif->dasar_saran,
            ]);

        $tindakLanjut = TindakLanjut::query()
            ->whereIn('status', ['direncanakan', 'berjalan'])
            ->whereHas('alternatif.anak', fn ($query) => $query->where('kelas_id', $kelas->id))
            ->with(['alternatif.anak:id,nama,nama_panggilan', 'alternatif.strategi:id,nama'])
            ->orderBy('tanggal_mulai')
            ->limit(3)
            ->get()
            ->map(fn (TindakLanjut $item) => [
                'id' => $item->id,
                'rencana' => $item->rencana,
                'status' => $item->status,
                'anak' => $item->alternatif->anak->nama_panggilan ?: $item->alternatif->anak->nama,
                'strategi' => $item->alternatif->strategi->nama,
                'tanggalMulai' => $item->tanggal_mulai->locale('id')->translatedFormat('j M Y'),
                'tanggalMulaiPendek' => $item->tanggal_mulai->locale('id')->translatedFormat('j M'),
            ]);

        return view('guru.dashboard', [
            'tanpaKelas' => false,
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas,
            'filter' => $filter,
            'filterAktif' => $filterAktif,
            'jumlahAnak' => $jumlahAnak,
            'observasiPekanIni' => $observasiPekanIni,
            'sudahDiobservasi' => $sudahDiobservasi,
            'tindakLanjutBerjalan' => $tindakLanjutBerjalan,
            'observasis' => $observasis,
            'totalTersaring' => $totalTersaring,
            'belumObservasi' => $belumObservasi,
            'saranStrategi' => $saranStrategi,
            'tindakLanjut' => $tindakLanjut,
            'kosong' => $observasiPekanIni === 0 && $saranStrategi->isEmpty() && $tindakLanjut->isEmpty(),
            'rentangLabel' => $this->labelPekanIni(),
            'opsiFilter' => $this->opsiFilter(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filterBawaan(): array
    {
        return [
            'kelas' => null,
            'q' => '',
            'periode' => self::PERIODE_BAWAN,
            'aspek' => null,
            'aktivitas' => null,
            'strategi' => null,
            'respons' => null,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function rentangPekanIni(): array
    {
        return [
            now()->startOfWeek(Carbon::MONDAY)->toDateString(),
            now()->endOfWeek(Carbon::SUNDAY)->toDateString(),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function rentangTujuhHari(): array
    {
        return [now()->subDays(6)->toDateString(), now()->toDateString()];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function rentangPeriode(string $periode): ?array
    {
        return match ($periode) {
            'pekan-ini' => $this->rentangPekanIni(),
            '7' => $this->rentangTujuhHari(),
            '30' => [now()->subDays(29)->toDateString(), now()->toDateString()],
            default => null,
        };
    }

    private function labelPekanIni(): string
    {
        [$mulai, $selesai] = $this->rentangPekanIni();

        return Carbon::parse($mulai)->locale('id')->translatedFormat('j M')
            .' - '.Carbon::parse($selesai)->locale('id')->translatedFormat('j M Y');
    }

    /**
     * @return array<string, mixed>
     */
    private function opsiFilter(): array
    {
        return [
            'periode' => [
                'pekan-ini' => 'Pekan ini',
                '7' => '7 hari terakhir',
                '30' => '30 hari terakhir',
                'semua' => 'Semua periode',
            ],
            'aspek' => AspekPerkembangan::query()->orderBy('nama')->get(['id', 'nama']),
            'aktivitas' => Aktivitas::query()->orderBy('nama')->get(['id', 'nama']),
            'strategi' => StrategiPembelajaran::query()->orderBy('nama')->get(['id', 'nama']),
            'respons' => collect(KategoriRespons::cases()),
        ];
    }
}
