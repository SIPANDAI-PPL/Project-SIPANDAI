{{-- PBI-21 PDF laporan ringkasan per kelas. Butuh: $hasil (LaporanRingkasanService::ringkasanKelas), $laporan. --}}
@php
    $namaKelas = trim(implode(' – ', array_filter([$hasil['kelas']->kelompok, $hasil['kelas']->nama_kelas])));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Ringkasan Observasi - {{ $namaKelas }}</title>
</head>
<body>
    @include('guru.laporan.pdf._kop', ['kesimpulan' => $hasil['kesimpulan']])

    <table class="identitas">
        <tr><td class="label">Kelompok</td><td>{{ $hasil['kelas']->kelompok ?: '-' }}</td></tr>
        <tr><td class="label">Nama kelas</td><td>{{ $hasil['kelas']->nama_kelas ?: '-' }}</td></tr>
        <tr><td class="label">Jumlah anak aktif</td><td>{{ $hasil['jumlahAnak'] }}</td></tr>
        <tr><td class="label">Guru</td><td>{{ $laporan->guru?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Periode</td><td>{{ \App\Services\LaporanRingkasanService::labelPeriode($laporan) }}</td></tr>
    </table>

    <h2>Ringkasan angka</h2>
    <table class="data">
        <thead><tr><th>Jumlah anak aktif</th><th>Anak diobservasi</th><th>Total observasi</th></tr></thead>
        <tbody>
            <tr><td>{{ $hasil['jumlahAnak'] }}</td><td>{{ $hasil['anakDiobservasi'] }} dari {{ $hasil['jumlahAnak'] }}</td><td>{{ $hasil['total'] }}</td></tr>
        </tbody>
    </table>

    <h2>Sebaran respons seluruh kelas</h2>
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

    <h2>Status tindak lanjut di kelas</h2>
    <table class="data">
        <thead><tr><th>Direncanakan</th><th>Berjalan</th><th>Selesai</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $hasil['statusTindakLanjut']['direncanakan'] }}</td>
                <td>{{ $hasil['statusTindakLanjut']['berjalan'] }}</td>
                <td>{{ $hasil['statusTindakLanjut']['selesai'] }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Ringkasan per anak</h2>
    <table class="data">
        <thead><tr><th>Anak</th><th class="angka">Observasi</th><th>Respons terbanyak</th><th>Tindak lanjut</th></tr></thead>
        <tbody>
            @forelse ($hasil['ringkasanPerAnak'] as $baris)
                <tr>
                    <td>{{ $baris['nama'] }}</td>
                    <td class="angka">{{ $baris['total'] }}</td>
                    <td>{{ $baris['belum_diobservasi'] ? 'Belum diobservasi' : ($baris['respons_terbanyak'] ?? '-') }}</td>
                    <td>{{ $baris['status_tindak_lanjut'] ? ucfirst($baris['status_tindak_lanjut']) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="kosong">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Kesimpulan evaluasi</h2>
    <p class="kesimpulan">{{ $hasil['kesimpulan'] }}</p>
</body>
</html>
