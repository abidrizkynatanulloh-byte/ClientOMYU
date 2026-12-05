<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Batas waktu kode input bahan mulai menyimpan stok siap pakai.
     *
     * Data yang dibuat sebelum waktu ini masih menyimpan berat fisik utuh,
     * sehingga stok dan biaya per gramnya perlu dikonversi sekali.
     */
    private const BATAS_STOK_FISIK = '2026-12-05 19:34:50';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->ubahStok(arah: 1);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->ubahStok(arah: -1);
    }

    private function ubahStok(int $arah): void
    {
        DB::table('bahan')
            ->where('created_at', '<', self::BATAS_STOK_FISIK)
            ->where('rendemen_standar', '>', 0)
            ->where('rendemen_standar', '<', 100)
            ->chunkById(100, function ($daftarBahan) use ($arah): void {
                foreach ($daftarBahan as $bahan) {
                    $rasio = (float) $bahan->rendemen_standar / 100;
                    $faktorStok = $arah > 0 ? $rasio : 1 / $rasio;
                    $faktorBiaya = $arah > 0 ? 1 / $rasio : $rasio;

                    DB::table('bahan')->where('id', $bahan->id)->update([
                        'stok' => round((float) $bahan->stok * $faktorStok, 3),
                        'biaya_rata_rata' => round((float) $bahan->biaya_rata_rata * $faktorBiaya, 4),
                        'updated_at' => now(),
                    ]);
                }
            });
    }
};
