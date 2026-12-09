<?php

/*
|--------------------------------------------------------------------------
| Pencadangan basis data berkala (PBI-10)
|--------------------------------------------------------------------------
| Dipakai oleh App\Services\PencadanganBasisDataService dan jadwal di routes/console.php.
|
| - koneksi:         nama koneksi basis data yang dicadangkan. Kosong = koneksi default.
| - disk:            disk penyimpanan file cadangan. Disk "local" ada di storage/app/private,
|                    tidak bisa dibuka publik dari browser.
| - folder:          folder di dalam disk tempat file .sql disimpan.
| - jadwal:          jam pencadangan otomatis setiap hari (format HH:MM).
| - simpan_terakhir: jumlah file cadangan terbaru yang disimpan. File lebih lama dihapus.
|                    Isi 0 untuk menyimpan semua file.
*/

return [
    'koneksi' => env('PENCADANGAN_KONEKSI'),
    'disk' => env('PENCADANGAN_DISK', 'local'),
    'folder' => env('PENCADANGAN_FOLDER', 'backup'),
    'jadwal' => env('PENCADANGAN_JADWAL', '01:00'),
    'simpan_terakhir' => (int) env('PENCADANGAN_SIMPAN_TERAKHIR', 7),
];
