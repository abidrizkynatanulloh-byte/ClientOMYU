<?php

use App\Models\Pesanan;
use App\Support\KapasitasMenu;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pesanan:kedaluwarsa', function (KapasitasMenu $kapasitasMenu) {
    $jumlah = Pesanan::kedaluwarsakanYangLewat();

    if ($jumlah > 0) {
        $kapasitasMenu->sinkronkan();
    }

    $this->info("Pesanan kedaluwarsa diproses: {$jumlah}");
})->purpose('Menandai pesanan yang melewati batas pembayaran dan melepas cadangan bahan');

Schedule::command('pesanan:kedaluwarsa')->everyMinute()->withoutOverlapping();

Artisan::command('pesanan:auto-selesai', function (KapasitasMenu $kapasitasMenu) {
    $jumlah = Pesanan::selesaikanYangLewatJadwal();

    if ($jumlah > 0) {
        $kapasitasMenu->sinkronkan();
    }

    $this->info("Pesanan otomatis diselesaikan: {$jumlah}");
})->purpose('Menyelesaikan pesanan siap diambil yang jadwal pengambilannya sudah lewat');

Schedule::command('pesanan:auto-selesai')->everyFiveMinutes()->withoutOverlapping();
