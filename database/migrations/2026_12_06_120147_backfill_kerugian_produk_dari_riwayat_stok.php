<?php

use App\Models\Produk;
use App\Models\VarianProduk;
use App\Support\ResepItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Catatan waste produk lama hanya tersimpan di riwayat_stok tanpa nilai.
     * Backfill ini memindahkannya ke kerugian_produk agar langsung muncul di
     * Buku Mutasi Kas dan laporan laba rugi.
     */
    public function up(): void
    {
        $resepItem = new ResepItem;

        DB::table('riwayat_stok')
            ->where('catatan', 'like', '[Gagal Racik/Waste]%')
            ->orderBy('id')
            ->get()
            ->each(function ($riwayat) use ($resepItem) {
                $produk = Produk::withTrashed()->find($riwayat->produk_id);

                if (! $produk) {
                    return;
                }

                $varian = VarianProduk::withTrashed()
                    ->where('produk_id', $produk->id)
                    ->whereHas('resepAktif')
                    ->orderByDesc('aktif')
                    ->orderBy('id')
                    ->first();

                $hppPerUnit = 0.0;

                if ($varian) {
                    $hitungan = $resepItem->hitung(null, (int) $varian->id);
                    $hppPerUnit = (float) $hitungan['hpp_bahan'] + (float) $hitungan['hpp_kemasan'];
                }

                $jumlah = abs((int) $riwayat->jumlah);
                $alasan = trim(str_replace('[Gagal Racik/Waste]', '', (string) $riwayat->catatan));

                DB::table('kerugian_produk')->insert([
                    'produk_id' => $produk->id,
                    'nama_produk' => $produk->nama,
                    'pengguna_id' => $riwayat->pengguna_id,
                    'jumlah' => $jumlah,
                    'nilai' => (int) round($hppPerUnit * $jumlah),
                    'alasan' => $alasan !== '' ? $alasan : null,
                    'created_at' => $riwayat->created_at,
                ]);
            });
    }

    public function down(): void
    {
        // Data backfill historis tidak dihapus otomatis.
    }
};
