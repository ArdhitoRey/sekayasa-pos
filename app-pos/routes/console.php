<?php

use App\Models\SupportChat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cs:prune-expired {--hours=24 : Batas umur chat CS dalam jam}', function () {
    $hours = max(1, (int) $this->option('hours'));
    $released = SupportChat::releaseDueQueuedChats();
    $deleted = SupportChat::pruneExpired($hours);
    $this->info("Diteruskan {$released} chat terjadwal; dihapus {$deleted} sesi chat CS yang berusia >= {$hours} jam.");
})->purpose('Rilis chat CS terjadwal yang sudah masuk jam buka & hapus chat CS setelah 1 hari (24 jam)');

Schedule::command('cs:prune-expired')->everyFiveMinutes();
