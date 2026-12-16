{{-- PBI-21 PDF laporan ringkasan per anak. Butuh: $hasil (LaporanRingkasanService::ringkasanAnak), $laporan. --}}
@php
    $namaKelas = trim(implode(' – ', array_filter([$hasil['kelas']->kelompok, $hasil['kelas']->nama_kelas])));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Ringkasan Observasi - {{ $hasil['anak']->nama }}</title>
</head>
<body>
    @include('guru.laporan.pdf._kop', ['kesimpulan' => $hasil['kesimpulan']])

    <table class="identitas">
        <tr><td class="label">Nama anak</td><td>{{ $hasil['anak']->nama }}</td></tr>
        <tr><td class="label">Nama panggilan</td><td>{{ $hasil['anak']->nama_panggilan ?: '-' }}</td></tr>
        <tr><td class="label">Kelompok dan kelas</td><td>{{ $namaKelas ?: '-' }}</td></tr>
        <tr><td class="label">Guru</td><td>{{ $laporan->guru?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Periode</td><td>{{ \App\Services\LaporanRingkasanService::labelPeriode($laporan) }}</td></tr>
    </table>

    <h2>Pola respons per kategori</h2>
    <table class="data">
        <thead><tr><th>Kategori respons</th><th class="angka">Jumlah</th><th class="angka">Persen</th></tr></thead>
        <tbody>
            @forelse ($hasil['sebaran'] as $item)
                <tr><td>{{ $item['label'] }}</td><td class="angka">{{ $item['jumlah'] }}</td><td class="angka">{{ $item['persen'] }}%</td></tr>
            @empty
                <tr><td colspan="3" class="kosong">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="catatan">Pola ini adalah ringkasan data observasi pada periode terpilih, bukan penilaian tetap terhadap anak.</p>

    <h2>Ringkasan per aspek</h2>
    <table class="data">
        <thead><tr><th>Aspek</th><th class="angka">Observasi</th><th>Respons terbanyak</th></tr></thead>
        <tbody>
            @forelse ($hasil['perAspek'] as $aspek)
                <tr><td>{{ $aspek['nama'] }}</td><td class="angka">{{ $aspek['total'] }}</td><td>{{ $aspek['terbanyak'] ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="3" class="kosong">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Strategi yang diterapkan</h2>
    <table class="data">
        <thead><tr><th>Strategi</th><th class="angka">Dipakai</th><th>Respons terbanyak</th></tr></thead>
        <tbody>
            @forelse ($hasil['strategi'] as $strategi)
                <tr><td>{{ $strategi['nama'] }}</td><td class="angka">{{ $strategi['jumlah'] }}×</td><td>{{ $strategi['respons_terbanyak'] ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="3" class="kosong">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Tindak lanjut dan evaluasi</h2>
    <table class="data">
        <thead><tr><th>Rencana</th><th>Status</th><th>Tanggal mulai</th><th>Kesimpulan evaluasi</th><th>Catatan evaluasi</th></tr></thead>
        <tbody>
            @forelse ($hasil['tindakLanjut'] as $tl)
                <tr>
                    <td>{{ $tl['rencana'] ?: '-' }}</td>
                    <td>{{ $tl['status'] ? ucfirst($tl['status']) : '-' }}</td>
                    <td>{{ $tl['tanggal_mulai'] ?? '-' }}</td>
                    <td>{{ $tl['kesimpulan'] ? ucfirst($tl['kesimpulan']) : '-' }}</td>
                    <td>{{ $tl['catatan_evaluasi'] ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="kosong">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Kesimpulan evaluasi</h2>
    <p class="kesimpulan">{{ $hasil['kesimpulan'] }}</p>
</body>
</html>
