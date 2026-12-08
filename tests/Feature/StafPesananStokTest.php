<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use App\Support\KapasitasMenu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class StafPesananStokTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function menandai_siap_diambil_mengurangi_stok_dan_tidak_mengulang_saat_selesai(): void
    {
        $staf = $this->staf();
        [$produk, $bahan] = $this->menu(stokBahan: 1000, stokProduk: 20);
        $pesanan = $this->pesanan($produk, 'diproses', 'lunas', 2);

        $this->actingAs($staf)
            ->post(route('panel.staf.pesanan.update-status', $pesanan->id), [
                'status_pesanan' => 'siap_diambil',
            ])
            ->assertRedirect();

        $this->assertSame(900.0, (float) $bahan->fresh()->stok);
        $this->assertSame(18, (int) $produk->fresh()->stok);
        $this->assertSame(1, $this->jumlahKeluarProduk($pesanan));
        $this->assertSame(1, $this->jumlahPemakaianResep($pesanan));

        $this->actingAs($staf)
            ->post(route('panel.staf.pesanan.update-status', $pesanan->id), [
                'status_pesanan' => 'selesai',
            ])
            ->assertRedirect(route('panel.staf.pesanan.struk', $pesanan->id));

        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);
        $this->assertSame(900.0, (float) $bahan->fresh()->stok);
        $this->assertSame(1, $this->jumlahKeluarProduk($pesanan));
        $this->assertSame(1, $this->jumlahPemakaianResep($pesanan));
    }

    #[Test]
    public function selesai_racik_menyinkronkan_stok_menu_dari_sisa_bahan(): void
    {
        $staf = $this->staf();
        [$produk, $bahan] = $this->menu(stokBahan: 10, stokProduk: 20, takaran: 1);
        $pesanan = $this->pesanan($produk, 'diproses', 'lunas', 2);

        $this->actingAs($staf)
            ->post(route('panel.staf.produksi.selesai-racik', $pesanan->id))
            ->assertRedirect();

        $this->assertSame(8.0, (float) $bahan->fresh()->stok);
        $this->assertSame(8, (int) $produk->fresh()->stok);
        $this->assertSame('siap_diambil', $pesanan->fresh()->status_pesanan);
    }

    #[Test]
    public function menutup_bahan_langsung_mengosongkan_stok_menu_yang_memakainya(): void
    {
        $staf = $this->staf();
        [$produk, $bahan] = $this->menu(stokBahan: 10, stokProduk: 10);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.toggle-aktif', $bahan->id))
            ->assertRedirect();

        $this->assertFalse($bahan->fresh()->aktif);
        $this->assertSame(0, (int) $produk->fresh()->stok);
    }

    #[Test]
    public function pasokan_menolak_satuan_tidak_kompatibel_tanpa_mengubah_stok(): void
    {
        $staf = $this->staf();
        [, $bahan] = $this->menu(stokBahan: 100, stokProduk: 10);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pasokan'), [
                'bahan_id' => $bahan->id,
                'jumlah_masuk' => 1,
                'satuan_input' => 'liter',
                'catatan' => 'Satuan salah',
            ])
            ->assertSessionHas('error');

        $this->assertSame(100.0, (float) $bahan->fresh()->stok);
        $this->assertSame(0, DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->count());
    }

    #[Test]
    public function pasokan_menolak_jumlah_setelah_rendemen_nol_tanpa_mengubah_stok(): void
    {
        $staf = $this->staf();
        [, $bahan] = $this->menu(stokBahan: 100, stokProduk: 10);
        $bahan->update(['rendemen_standar' => 1]);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pasokan'), [
                'bahan_id' => $bahan->id,
                'jumlah_masuk' => 0.001,
                'satuan_input' => 'g',
                'catatan' => 'Rendemen menghasilkan nol',
            ])
            ->assertSessionHas('error');

        $this->assertSame(100.0, (float) $bahan->fresh()->stok);
        $this->assertSame(0, DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->count());
    }

    #[Test]
    public function penyesuaian_stok_mengizinkan_atur_nol_dan_penambahan_manual_tidak_ditimpa_sinkronisasi(): void
    {
        $staf = $this->staf();
        [$produkNol] = $this->menu(stokBahan: 100, stokProduk: 10, takaran: 50);
        [$produkTambah] = $this->menu(stokBahan: 100, stokProduk: 0, takaran: 50);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.penyesuaian', $produkNol->id), [
                'tipe_aksi' => 'atur',
                'jumlah' => 0,
                'alasan' => 'Stok fisik habis',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(0, (int) $produkNol->fresh()->stok);

        $this->app->make(KapasitasMenu::class)->sinkronkan();
        $this->assertSame(0, (int) $produkNol->fresh()->stok);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.penyesuaian', $produkTambah->id), [
                'tipe_aksi' => 'tambah',
                'jumlah' => 5,
                'alasan' => 'Temuan stok tambahan',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(7, (int) $produkTambah->fresh()->stok);

        $this->app->make(KapasitasMenu::class)->sinkronkan();
        $this->assertSame(7, (int) $produkTambah->fresh()->stok);
    }

    #[Test]
    public function waste_produk_menolak_jumlah_pecahan_tanpa_mengubah_stok(): void
    {
        $staf = $this->staf();
        [$produk] = $this->menu(stokBahan: 1000, stokProduk: 10);

        $this->actingAs($staf)
            ->post(route('panel.staf.produksi.catat-gagal'), [
                'tipe_item' => 'produk',
                'item_id' => $produk->id,
                'jumlah' => 1.5,
                'satuan' => 'cup',
                'alasan' => 'Tumpah sebagian',
            ])
            ->assertSessionHas('error');

        $this->assertSame(10, (int) $produk->fresh()->stok);
        $this->assertSame(0, DB::table('kerugian_produk')->where('produk_id', $produk->id)->count());
    }

    #[Test]
    public function waste_bahan_memakai_konversi_rendemen(): void
    {
        $staf = $this->staf();
        [, $bahan] = $this->menu(stokBahan: 1000, stokProduk: 10);
        $bahan->update(['rendemen_standar' => 60]);

        $this->actingAs($staf)
            ->post(route('panel.staf.produksi.catat-gagal'), [
                'tipe_item' => 'bahan',
                'item_id' => $bahan->id,
                'jumlah' => 1,
                'satuan' => 'kg',
                'alasan' => 'Bahan tumpah',
            ])
            ->assertRedirect();

        $this->assertSame(400.0, (float) $bahan->fresh()->stok);
        $this->assertSame(
            -600.0,
            (float) DB::table('pergerakan_stok')
                ->where('bahan_id', $bahan->id)
                ->where('jenis', 'rusak')
                ->value('jumlah')
        );
    }

    #[Test]
    public function pengembalian_stok_kedaluwarsa_memakai_rujukan_tipe_yang_benar_dan_hanya_sekali(): void
    {
        $staf = $this->staf();
        [$produk, $bahan] = $this->menu(stokBahan: 1000, stokProduk: 20);
        $pesanan = $this->pesanan($produk, 'menunggu_pembayaran', 'menunggu', 2);

        $pesanan->catatPenguranganStokProduksi($staf->id);
        $this->assertSame(900.0, (float) $bahan->fresh()->stok);

        $pesanan->kembalikanStokPesanan(0, 'pesanan_kedaluwarsa');

        $this->assertSame(1000.0, (float) $bahan->fresh()->stok);
        $this->assertSame(20, (int) $produk->fresh()->stok);
        $this->assertSame(1, DB::table('pergerakan_stok')
            ->where('rujukan_tipe', 'pesanan_kedaluwarsa')
            ->where('rujukan_id', $pesanan->id)
            ->where('jenis', 'penyesuaian')
            ->count());

        $pesanan->kembalikanStokPesanan(0, 'pesanan_kedaluwarsa');

        $this->assertSame(1000.0, (float) $bahan->fresh()->stok);
        $this->assertSame(1, DB::table('pergerakan_stok')
            ->where('rujukan_tipe', 'pesanan_kedaluwarsa')
            ->where('rujukan_id', $pesanan->id)
            ->where('jenis', 'penyesuaian')
            ->count());
    }

    private function jumlahKeluarProduk(Pesanan $pesanan): int
    {
        return DB::table('riwayat_stok')
            ->where('pesanan_id', $pesanan->id)
            ->where('jenis', 'keluar_pesanan')
            ->count();
    }

    private function jumlahPemakaianResep(Pesanan $pesanan): int
    {
        return DB::table('pergerakan_stok')
            ->where('rujukan_tipe', 'pesanan')
            ->where('rujukan_id', $pesanan->id)
            ->where('jenis', 'pemakaian_resep')
            ->count();
    }

    /**
     * @return array{0: Produk, 1: Bahan}
     */
    private function menu(float $stokBahan, int $stokProduk, float $takaran = 50): array
    {
        $bahan = Bahan::create([
            'nama' => 'Bahan Alur '.Str::upper(Str::random(6)),
            'jenis' => 'bahan_lain',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 0,
            'stok' => $stokBahan,
            'biaya_rata_rata' => 1,
            'aktif' => true,
        ]);

        $produk = Produk::create([
            'nama' => 'Menu Alur '.Str::upper(Str::random(6)),
            'slug' => 'menu-alur-'.Str::lower(Str::random(8)),
            'harga' => 15000,
            'berat_gram' => 250,
            'stok' => $stokProduk,
            'aktif' => true,
        ]);

        $varian = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Reguler',
            'harga' => 15000,
            'aktif' => true,
        ]);

        $resep = Resep::create([
            'varian_id' => $varian->id,
            'versi' => 1,
            'berlaku_mulai' => now(),
            'aktif' => true,
        ]);

        $resep->bahanList()->attach($bahan->id, ['takaran' => $takaran]);

        return [$produk, $bahan];
    }

    private function pesanan(Produk $produk, string $statusPesanan, string $statusPembayaran, int $jumlah): Pesanan
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'OMYU-ALUR-'.Str::upper(Str::random(6)),
            'token_akses' => Str::random(32),
            'jenis' => 'online',
            'nama_pembeli' => 'Pembeli Alur',
            'telepon_pembeli' => '081234567890',
            'subtotal' => 15000 * $jumlah,
            'total' => 15000 * $jumlah,
            'metode_bayar' => 'qris',
            'status_pembayaran' => $statusPembayaran,
            'status_pesanan' => $statusPesanan,
            'kedaluwarsa_pada' => now()->addDay(),
        ]);

        ItemPesanan::create([
            'pesanan_id' => $pesanan->id,
            'produk_id' => $produk->id,
            'varian_id' => $produk->varian()->value('id'),
            'nama_produk' => $produk->nama,
            'nama_varian' => 'Reguler',
            'harga' => 15000,
            'jumlah' => $jumlah,
            'subtotal' => 15000 * $jumlah,
            'resep_id' => Resep::where('varian_id', $produk->varian()->value('id'))->value('id'),
        ]);

        return $pesanan;
    }

    private function staf(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Alur '.Str::upper(Str::random(5)),
            'email' => 'staf-alur-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
            'bisa_lihat_hpp' => false,
        ]);
    }
}
