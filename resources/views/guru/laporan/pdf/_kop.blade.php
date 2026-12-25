{{--
    PBI-21 Gaya, kop, dan footer bersama untuk PDF laporan (dompdf).
    Tanpa Tailwind, JS, gambar, atau font eksternal. Tata letak memakai tabel, bukan flexbox/grid.
    Butuh: $kesimpulan (teks kesimpulan laporan) untuk memeriksa kalimat NFR-06 di footer.
--}}
@php
    $kalimatNfr06 = 'Ringkasan ini berdasarkan data observasi periode terpilih, bukan penilaian tetap terhadap anak.';
@endphp
<style>
    @page { size: A4 portrait; margin: 18mm 16mm 22mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #17212B; line-height: 1.45; }
    h1 { font-size: 15px; margin: 2px 0 0 0; }
    h2 { font-size: 11.5px; margin: 16px 0 6px 0; }
    p { margin: 0; }
    .sekolah { font-size: 12px; font-weight: bold; color: #2E2580; }
    .garis { border: 0; border-top: 1.5px solid #2E2580; margin: 8px 0 12px 0; }
    table { width: 100%; border-collapse: collapse; }
    table.data th, table.data td { border: 0.5px solid #94A3B8; padding: 4px 6px; text-align: left; vertical-align: top; }
    table.data th { background: #F1F5F9; font-weight: bold; text-align: center; }
    table.identitas td { padding: 2px 0; vertical-align: top; }
    table.identitas td.label { width: 32%; color: #4E5B66; }
    table.data td.angka { text-align: right; }
    td.kosong { color: #64748B; font-style: italic; }
    .kesimpulan { border-left: 3px solid #2E2580; background: #F5F4FC; padding: 8px 10px; }
    .catatan { margin-top: 6px; color: #4E5B66; font-size: 9px; }
    .footer { position: fixed; bottom: -14mm; left: 0; right: 0; font-size: 8.5px; color: #64748B; border-top: 0.5px solid #CBD5E1; padding-top: 4px; }
</style>

<div class="footer">
    Dicetak pada {{ now()->locale('id')->translatedFormat('j F Y') }} · SIPANDAI
    @unless (str_contains($kesimpulan, $kalimatNfr06))
        <br>{{ $kalimatNfr06 }}
    @endunless
</div>

<p class="sekolah">{{ config('sipandai.nama_sekolah') }}</p>
<h1>Laporan Ringkasan Observasi</h1>
<hr class="garis">