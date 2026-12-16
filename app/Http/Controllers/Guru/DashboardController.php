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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Fitur: PBI-14 Dashboard Guru

    private const PERIODE_BAWAN = 'pekan-ini';

    private const BATAS_TERBARU = 5;

    private const FORMAT_TANGGAL = 'j M Y';

    private const FORMAT_TANGGAL_PENDEK = 'j M';

    public function index(DashboardFilterRequest $request): View|Response
    {
        $daftarKelas = $request->user()->kelasDiampu()->orderBy('id')->get();

        if ($daftarKelas->isEmpty()) {
            return view('guru.dashboard', $this->dataTanpaKelas($daftarKelas));
        }

        $kelas = $daftarKelas->firstWhere('id', (int) $request->query('kelas')) ?? $daftarKelas->first();

        if ($request->filled('kelas') && (int) $request->query('kelas') !== (int) $kelas->id) {
            // NFR-04: kelas yang tidak diampu tidak boleh membuka dashboardnya.
            return response()->view('guru.dashboard-akses-ditolak', [], 403);
        }

        $filter = $this->susunFilter($request->validated(), (int) $kelas->id);
        $queryObservasi = $this->queryObservasiTersaring($kelas->id, $filter);
        $statistik = $this->hitungStatistik($kelas->id);
        $saranStrategi = $this->ambilSaranStrategi($kelas->id);
        $tindakLanjut = $this->ambilTindakLanjut($kelas->id);

        return view('guru.dashboard', [
            'tanpaKelas' => false,
            'daftarKelas' => $daftarKelas,
            'kelas' => $kelas,
            'filter' => $filter,
            'filterAktif' => $this->filterAktif($filter),
            ...$statistik,
            'observasis' => $this->ambilObservasiTerbaru($queryObservasi),
            'totalTersaring' => (clone $queryObservasi)->count(),
            'belumObservasi' => $this->ambilBelumObservasi($kelas->id),
            'saranStrategi' => $saranStrategi,
            'tindakLanjut' => $tindakLanjut,
            'kosong' => $statistik['observasiPekanIni'] === 0 && $saranStrategi->isEmpty() && $tindakLanjut->isEmpty(),
            'rentangLabel' => $this->labelPekanIni(),
            'opsiFilter' => $this->opsiFilter(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTanpaKelas(Collection $daftarKelas): array
    {
        return [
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
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function susunFilter(array $data, int $kelasId): array
    {
        return array_merge($this->filterBawaan(), [
            'kelas' => $kelasId,
            'q' => trim((string) ($data['q'] ?? '')),
            'periode' => $data['periode'] ?? self::PERIODE_BAWAN,
            'aspek' => $data['aspek'] ?? null,
            'aktivitas' => $data['aktivitas'] ?? null,
            'strategi' => $data['strategi'] ?? null,
            'respons' => $data['respons'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function filterAktif(array $filter): bool
    {
        if ($filter['q'] !== '' || $filter['periode'] !== self::PERIODE_BAWAN) {
            return true;
        }

        foreach (['aspek', 'aktivitas', 'strategi', 'respons'] as $kunci) {
            if ($filter[$kunci] !== null) {
                return true;
            }
        }

        return false;
    }

    private function queryObservasiKelas(int $kelasId): Builder
    {
        return Observasi::query()
            ->whereHas('anak', fn ($query) => $query->where('kelas_id', $kelasId));
    }

    /**
     * @return array{jumlahAnak: int, observasiPekanIni: int, sudahDiobservasi: int, tindakLanjutBerjalan: int}
     */
    private function hitungStatistik(int $kelasId): array
    {
        $observasiPekanIni = $this->queryObservasiKelas($kelasId)
            ->whereBetween('tanggal', $this->rentangPekanIni());

        return [
            'jumlahAnak' => Anak::query()
                ->where('kelas_id', $kelasId)
                ->where('aktif', true)
                ->count(),
            'observasiPekanIni' => (clone $observasiPekanIni)->count(),
            'sudahDiobservasi' => (clone $observasiPekanIni)->distinct()->count('anak_id'),
            'tindakLanjutBerjalan' => TindakLanjut::query()
                ->whereIn('status', ['berjalan'])
                ->whereHas('alternatif.anak', fn ($query) => $query->where('kelas_id', $kelasId))
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function queryObservasiTersaring(int $kelasId, array $filter): Builder
    {
        $query = $this->queryObservasiKelas($kelasId)
            ->with([
                'anak:id,nama,nama_panggilan',
                'aktivitas:id,nama',
                'strategi:id,nama',
                'aspek:id,nama',
            ]);

        $rentang = $this->rentangPeriode($filter['periode']);
        if ($rentang !== null) {
            $query->whereBetween('tanggal', $rentang);
        }

        if ($filter['q'] !== '') {
            $cari = $filter['q'];
            $query->whereHas('anak', function ($query) use ($cari) {
                $query->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nama_panggilan', 'like', "%{$cari}%");
            });
        }

        $kolomFilter = [
            'aspek' => 'aspek_id',
            'aktivitas' => 'aktivitas_id',
            'strategi' => 'strategi_id',
            'respons' => 'kategori_respons',
        ];

        foreach ($kolomFilter as $kunci => $kolom) {
            if ($filter[$kunci] !== null) {
                $query->where($kolom, $filter[$kunci]);
            }
        }

        return $query;
    }

    private function ambilObservasiTerbaru(Builder $queryObservasi): Collection
    {
        return (clone $queryObservasi)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(self::BATAS_TERBARU)
            ->get()
            ->map(fn (Observasi $observasi) => [
                'id' => $observasi->id,
                'anak' => $this->namaAnak($observasi->anak),
                'aktivitas' => $observasi->aktivitas->nama,
                'strategi' => $observasi->strategi->nama,
                'aspek' => $observasi->aspek->nama,
                'respons' => $observasi->kategori_respons->value,
                'labelRespons' => $observasi->kategori_respons->label(),
                'tanggal' => $this->formatTanggal($observasi->tanggal),
                'tanggalPendek' => $this->formatTanggal($observasi->tanggal, self::FORMAT_TANGGAL_PENDEK),
            ]);
    }

    private function ambilBelumObservasi(int $kelasId): Collection
    {
        return Anak::query()
            ->where('kelas_id', $kelasId)
            ->where('aktif', true)
            ->whereDoesntHave('observasi', fn ($query) => $query->whereBetween('tanggal', $this->rentangTujuhHari()))
            ->withMax('observasi', 'tanggal')
            ->orderBy('nama')
            ->get()
            ->map(fn (Anak $anak) => [
                'id' => $anak->id,
                'nama' => $this->namaAnak($anak),
                'terakhir' => $anak->observasi_max_tanggal === null
                    ? 'Belum pernah diobservasi'
                    : 'Terakhir '.Carbon::parse($anak->observasi_max_tanggal)->diffInDays(now()).' hari lalu',
            ]);
    }

    private function ambilSaranStrategi(int $kelasId): Collection
    {
        return AlternatifStrategi::query()
            ->where('status', 'disarankan')
            ->whereHas('anak', fn ($query) => $query->where('kelas_id', $kelasId))
            ->with(['anak:id,nama,nama_panggilan', 'strategi:id,nama'])
            ->orderByDesc('dibuat_pada')
            ->limit(3)
            ->get()
            ->map(fn (AlternatifStrategi $alternatif) => [
                'id' => $alternatif->id,
                'anak_id' => $alternatif->anak_id,
                'anak' => $this->namaAnak($alternatif->anak),
                'strategi' => $alternatif->strategi->nama,
                'dasar' => $alternatif->dasar_saran,
            ]);
    }

    private function ambilTindakLanjut(int $kelasId): Collection
    {
        return TindakLanjut::query()
            ->whereIn('status', ['direncanakan', 'berjalan'])
            ->whereHas('alternatif.anak', fn ($query) => $query->where('kelas_id', $kelasId))
            ->with(['alternatif.anak:id,nama,nama_panggilan', 'alternatif.strategi:id,nama'])
            ->orderBy('tanggal_mulai')
            ->limit(3)
            ->get()
            ->map(fn (TindakLanjut $item) => [
                'id' => $item->id,
                'rencana' => $item->rencana,
                'status' => $item->status,
                'anak' => $this->namaAnak($item->alternatif->anak),
                'strategi' => $item->alternatif->strategi->nama,
                'tanggalMulai' => $this->formatTanggal($item->tanggal_mulai),
                'tanggalMulaiPendek' => $this->formatTanggal($item->tanggal_mulai, self::FORMAT_TANGGAL_PENDEK),
            ]);
    }

    private function namaAnak(Anak $anak): string
    {
        return $anak->nama_panggilan ?: $anak->nama;
    }

    private function formatTanggal(mixed $tanggal, string $format = self::FORMAT_TANGGAL): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat($format);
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

        return $this->formatTanggal($mulai, self::FORMAT_TANGGAL_PENDEK)
            .' - '.$this->formatTanggal($selesai);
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
