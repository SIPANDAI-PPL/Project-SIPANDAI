<?php

use App\Models\TindakLanjut;

/*
| PBI-18 Kelas Tailwind bersama untuk halaman evaluasi tindak lanjut (daftar, detail, formulir).
| Warna badge disamakan dengan riwayat tindak lanjut (PBI-17) dan alternatif strategi (PBI-15).
| Pakai di view: @php extract(require resource_path('views/guru/evaluasi-tindak-lanjut/_gaya.php')); @endphp
*/

// Warna badge dipakai bersama oleh status, respons, dan kesimpulan.
$badgeHijau = 'border-emerald-200 bg-emerald-50 text-emerald-800';
$badgeKuning = 'border-amber-200 bg-amber-50 text-amber-800';
$badgeMerah = 'border-red-200 bg-red-50 text-red-700';

return [
    'kelasBadge' => 'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
    'badgeStatus' => [
        'direncanakan' => 'border-sky-200 bg-sky-50 text-sky-800',
        'berjalan' => $badgeHijau,
        'selesai' => 'border-gray-300 bg-gray-50 text-gray-700',
        TindakLanjut::STATUS_SUDAH_DIEVALUASI => 'border-indigo-200 bg-indigo-50 text-indigo-800',
    ],
    'badgeRespons' => [
        'terlibat_aktif' => $badgeHijau,
        'terlibat_dengan_pendampingan' => 'border-blue-200 bg-blue-50 text-blue-800',
        'kurang_tertarik' => $badgeKuning,
        'belum_terlibat' => $badgeMerah,
    ],
    'titikRespons' => [
        'terlibat_aktif' => 'bg-emerald-500',
        'terlibat_dengan_pendampingan' => 'bg-blue-500',
        'kurang_tertarik' => 'bg-amber-500',
        'belum_terlibat' => 'bg-red-500',
    ],
    'badgeKesimpulan' => [
        'dilanjutkan' => $badgeHijau,
        'diubah' => $badgeKuning,
        'dihentikan' => $badgeMerah,
    ],
    'badgeStatusEfektivitas' => [
        'berhasil' => $badgeHijau,
        'perlu_penyesuaian' => $badgeKuning,
        'tidak_efektif' => $badgeMerah,
    ],

    'kelasKartu' => 'rounded-2xl border border-gray-200 bg-white',
    'kelasLabel' => 'mb-2 block text-sm font-semibold text-gray-900',
    'kelasKontrol' => 'block w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 focus:border-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-200',
    'kelasKontrolSalah' => 'border-red-400 bg-red-50',
    'kelasSalah' => 'mt-1.5 text-xs text-red-600',
    'kelasInfoLabel' => 'text-xs font-semibold uppercase tracking-wide text-gray-500',

    'tombolUtama' => 'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-indigo-900 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-800',
    'tombolGaris' => 'inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg border border-indigo-900 bg-white px-4 py-2 text-sm font-medium text-indigo-900 hover:bg-indigo-50',
    'tombolKecilUtama' => 'inline-flex items-center whitespace-nowrap rounded-lg bg-indigo-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-800',
    'tombolKecilGaris' => 'inline-flex items-center whitespace-nowrap rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-800 hover:bg-gray-50',
    'tombolKecilRedup' => 'inline-flex items-center whitespace-nowrap rounded-lg border border-transparent bg-[#F3F4F6] px-3 py-1.5 text-xs font-semibold text-[#4B5563] hover:border-gray-300',

    // Tombol Bandingkan membuka perbandingan respons (PBI-19) untuk tindak lanjut tersebut.
    'urlBandingkan' => fn (TindakLanjut $tindakLanjut): string => route('guru.perbandingan-respons.anak', [
        $tindakLanjut->alternatif->anak_id,
        'tindak_lanjut' => $tindakLanjut->id,
    ]),
];
