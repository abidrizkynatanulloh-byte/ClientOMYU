<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sebagian pergerakan stok lama (pemakaian resep & pembatalan) dicatat tanpa
     * created_at sehingga tampil mengikuti jam saat halaman dibuka. Backfill ini
     * memakai waktu log aktivitas terkait agar riwayat stok kembali akurat.
     */
    public function up(): void
    {
        DB::table('pergerakan_stok')
            ->whereNull('created_at')
            ->select('rujukan_tipe', 'rujukan_id')
            ->distinct()
            ->get()
            ->each(function ($baris) {
                $waktu = $this->waktuDariRujukan($baris->rujukan_tipe, $baris->rujukan_id);

                if (! $waktu) {
                    return;
                }

                DB::table('pergerakan_stok')
                    ->whereNull('created_at')
                    ->where('rujukan_tipe', $baris->rujukan_tipe)
                    ->where('rujukan_id', $baris->rujukan_id)
                    ->update(['created_at' => $waktu]);
            });
    }

    public function down(): void
    {
        // Waktu historis yang sudah diperbaiki tidak dikosongkan lagi.
    }

    private function waktuDariRujukan(?string $tipe, ?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        $aksi = match ($tipe) {
            'pesanan' => ['selesai_racik_produksi', 'penyelesaian_pesanan'],
            'pembatalan_pesanan' => ['batalkan_pesanan'],
            default => null,
        };

        if ($aksi) {
            $waktu = DB::table('log_aktivitas')
                ->where('tipe_objek', 'pesanan')
                ->where('id_objek', $id)
                ->whereIn('aksi', $aksi)
                ->orderBy('created_at')
                ->value('created_at');

            if ($waktu) {
                return $waktu;
            }
        }

        return DB::table('pesanan')
            ->where('id', $id)
            ->select(DB::raw('COALESCE(diselesaikan_pada, updated_at) as waktu'))
            ->value('waktu');
    }
};
