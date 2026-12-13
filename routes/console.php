<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-10 Pencadangan basis data berkala. Jam diatur di config/pencadangan.php (PENCADANGAN_JADWAL).
// Jadwal hanya berjalan jika scheduler Laravel aktif:
// - development: `sail php artisan schedule:work`
// - server: cron setiap menit menjalankan `php artisan schedule:run`
Schedule::command('sipandai:cadangkan-basis-data')
    ->dailyAt(config('pencadangan.jadwal'))
    ->withoutOverlapping();
