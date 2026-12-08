<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class KasirMixBuahTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function kasir_menampilkan_pilihan_buah_untuk_menu_mix(): void
    {
        $staf = $this->staf();
        $namaBuah = 'Timun Kasir '.Str::upper(Str::random(5));
        $namaMenuMix = 'Menu Mix Kasir '.Str::upper(Str::random(5));

        $this->menu($namaBuah, $this->bahan('Bahan Timun Kasir '.Str::random(4), 'buah', 5000, 10), 6000);
        $this->menu($namaMenuMix, $this->bahan('Cup Mix Kasir '.Str::random(4), 'kemasan', 100, 5000), 9000, 1, true);

        $this->actingAs($staf)
            ->get(route('panel.staf.kasir.index'))
            ->assertOk()
            ->assertSee('Pilih buah (2–3)', false)
            ->assertSee('name="buah_ids[]"', false)
            ->assertSee('data-nama="'.$namaBuah.'"', false)
            ->assertSee('data-mix="1"', false)
            ->assertSee('Mix 2–3 buah', false)
            ->assertSee('Harga = buah termahal + Rp 3.000', false);
    }

    #[Test]
    public function kasir_menyimpan_menu_mix_dengan_harga_buah_termahal_dan_detail_mix(): void
    {
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Bahan Timun Kasir '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu Kasir '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix Kasir '.Str::random(4), 'kemasan', 100, 5000);

        [$timun] = $this->menu('Timun Kasir '.Str::upper(Str::random(5)), $bahanTimun, 6000);
        [$jambu] = $this->menu('Jambu Kasir '.Str::upper(Str::random(5)), $bahanJambu, 8000);
        [$menuMix, $varianMix] = $this->menu('Menu Mix Kasir '.Str::upper(Str::random(5)), $bahanCup, 9000, 1, true);

        $this->actingAs($staf)
            ->post(route('panel.staf.kasir.simpan'), [
                'metode_bayar' => 'tunai',
                'uang_diterima' => 50000,
                'nama_pembeli' => 'Pembeli POS Mix',
                'items' => [
                    [
                        'id' => $menuMix->id,
                        'varian_id' => $varianMix->id,
                        'qty' => 1,
                        'buah_ids' => [$jambu->id, $timun->id],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->get(route('panel.staf.kasir.struk', Pesanan::where('nama_pembeli', 'Pembeli POS Mix')->value('id')))
            ->assertOk()
            ->assertSee('Mix: '.$timun->nama.' + '.$jambu->nama);

        $pesanan = Pesanan::where('nama_pembeli', 'Pembeli POS Mix')->firstOrFail();
        $item = ItemPesanan::where('pesanan_id', $pesanan->id)->firstOrFail();

        $this->assertSame(11000, (int) $pesanan->total);
        $this->assertSame(11000, (int) $item->harga);
        $this->assertSame('Mix', $item->nama_varian);
        $this->assertSame(
            [$timun->id, $jambu->id],
            collect($item->detail_mix)->pluck('produk_id')->map(fn ($id): int => (int) $id)->all()
        );
        $this->assertSame(4975.0, (float) $bahanTimun->fresh()->stok);
        $this->assertSame(4975.0, (float) $bahanJambu->fresh()->stok);
        $this->assertSame(99.0, (float) $bahanCup->fresh()->stok);
    }

    #[Test]
    public function kasir_menerima_tiga_buah_sesuai_kapasitas_takaran_dibagi_tiga(): void
    {
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Bahan Timun Tiga '.Str::random(4), 'buah', 75, 10);
        $bahanNanas = $this->bahan('Bahan Nanas Tiga '.Str::random(4), 'buah', 75, 10);
        $bahanJambu = $this->bahan('Bahan Jambu Tiga '.Str::random(4), 'buah', 75, 10);
        $bahanCup = $this->bahan('Cup Mix Tiga '.Str::random(4), 'kemasan', 100, 5000);

        [$timun] = $this->menu('Timun Tiga '.Str::upper(Str::random(5)), $bahanTimun, 6000, 90);
        [$nanas] = $this->menu('Nanas Tiga '.Str::upper(Str::random(5)), $bahanNanas, 7000, 90);
        [$jambu] = $this->menu('Jambu Tiga '.Str::upper(Str::random(5)), $bahanJambu, 8000, 90);
        [$menuMix, $varianMix] = $this->menu('Menu Mix Tiga '.Str::upper(Str::random(5)), $bahanCup, 9000, 1, true);

        $this->actingAs($staf)
            ->post(route('panel.staf.kasir.simpan'), [
                'metode_bayar' => 'tunai',
                'uang_diterima' => 50000,
                'nama_pembeli' => 'Pembeli Tiga Buah',
                'items' => [
                    [
                        'id' => $menuMix->id,
                        'varian_id' => $varianMix->id,
                        'qty' => 2,
                        'buah_ids' => [$jambu->id, $timun->id, $nanas->id],
                    ],
                ],
            ])
            ->assertRedirect();

        $pesanan = Pesanan::where('nama_pembeli', 'Pembeli Tiga Buah')->firstOrFail();
        $item = ItemPesanan::where('pesanan_id', $pesanan->id)->firstOrFail();

        $this->assertSame(22000, (int) $pesanan->total);
        $this->assertSame(11000, (int) $item->harga);
        $this->assertSame(15.0, (float) $bahanTimun->fresh()->stok);
        $this->assertSame(15.0, (float) $bahanNanas->fresh()->stok);
        $this->assertSame(15.0, (float) $bahanJambu->fresh()->stok);
        $this->assertSame(98.0, (float) $bahanCup->fresh()->stok);
    }

    #[Test]
    public function kasir_menolak_menu_mix_tanpa_pilihan_buah(): void
    {
        $staf = $this->staf();
        $bahanCup = $this->bahan('Cup Mix Kasir '.Str::random(4), 'kemasan', 100, 5000);
        [$menuMix, $varianMix] = $this->menu('Menu Mix Kasir '.Str::upper(Str::random(5)), $bahanCup, 9000, 1, true);

        $this->actingAs($staf)
            ->post(route('panel.staf.kasir.simpan'), [
                'metode_bayar' => 'tunai',
                'uang_diterima' => 50000,
                'nama_pembeli' => 'Pembeli Tanpa Buah',
                'items' => [
                    [
                        'id' => $menuMix->id,
                        'varian_id' => $varianMix->id,
                        'qty' => 1,
                    ],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertNull(Pesanan::where('nama_pembeli', 'Pembeli Tanpa Buah')->first());
    }

    #[Test]
    public function kasir_menolak_pilihan_buah_pada_menu_biasa(): void
    {
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Bahan Timun Kasir '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu Kasir '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Biasa Kasir '.Str::random(4), 'kemasan', 100, 5000);

        [$timun] = $this->menu('Timun Kasir '.Str::upper(Str::random(5)), $bahanTimun, 6000);
        [$jambu] = $this->menu('Jambu Kasir '.Str::upper(Str::random(5)), $bahanJambu, 8000);
        [$menuBiasa, $varianBiasa] = $this->menu('Menu Biasa Kasir '.Str::upper(Str::random(5)), $bahanCup, 9000, 1);

        $this->actingAs($staf)
            ->post(route('panel.staf.kasir.simpan'), [
                'metode_bayar' => 'tunai',
                'uang_diterima' => 50000,
                'nama_pembeli' => 'Pembeli Menu Biasa',
                'items' => [
                    [
                        'id' => $menuBiasa->id,
                        'varian_id' => $varianBiasa->id,
                        'qty' => 1,
                        'buah_ids' => [$timun->id, $jambu->id],
                    ],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertNull(Pesanan::where('nama_pembeli', 'Pembeli Menu Biasa')->first());
    }

    #[Test]
    public function kasir_menolak_total_qty_melebihi_stok_produk_lintas_varian(): void
    {
        $staf = $this->staf();
        $bahan = $this->bahan('Bahan Multi Varian '.Str::random(4), 'kemasan', 100, 5000);
        [$produk, $varianPertama] = $this->menu('Menu Multi Varian '.Str::upper(Str::random(5)), $bahan, 9000);
        $varianKedua = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Ice',
            'harga' => 9000,
            'aktif' => true,
        ]);

        $this->actingAs($staf)
            ->post(route('panel.staf.kasir.simpan'), [
                'metode_bayar' => 'tunai',
                'uang_diterima' => 500000,
                'nama_pembeli' => 'Pembeli Multi Varian',
                'items' => [
                    [
                        'id' => $produk->id,
                        'varian_id' => $varianPertama->id,
                        'qty' => 6,
                    ],
                    [
                        'id' => $produk->id,
                        'varian_id' => $varianKedua->id,
                        'qty' => 5,
                    ],
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(10, (int) $produk->fresh()->stok);
        $this->assertNull(Pesanan::where('nama_pembeli', 'Pembeli Multi Varian')->first());
    }

    /**
     * @return array{Produk, VarianProduk}
     */
    private function menu(string $nama, Bahan $bahan, int $harga, float $takaran = 50, bool $mixDinamis = false): array
    {
        $produk = Produk::create([
            'nama' => $nama,
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(5)),
            'kategori_id' => null,
            'deskripsi' => 'Menu pengujian kasir mix buah.',
            'harga' => $harga,
            'stok' => 10,
            'berat_gram' => 250,
            'gambar' => null,
            'aktif' => true,
            'mix_dinamis' => $mixDinamis,
            'dibuat_oleh' => $this->staf()->id,
            'diubah_oleh' => $this->staf()->id,
        ]);

        $varian = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Reguler',
            'harga' => $harga,
            'aktif' => true,
        ]);

        $resep = Resep::create([
            'varian_id' => $varian->id,
            'versi' => 1,
            'berlaku_mulai' => now(),
            'aktif' => true,
            'alasan_perubahan' => 'Resep pengujian kasir mix buah',
            'dibuat_oleh' => $this->staf()->id,
        ]);
        $resep->bahanList()->sync([$bahan->id => ['takaran' => $takaran]]);

        return [$produk, $varian];
    }

    private function bahan(string $nama, string $jenis, int $stok, int $biaya): Bahan
    {
        $bahan = Bahan::create([
            'nama' => $nama,
            'jenis' => $jenis,
            'satuan_dasar' => $jenis === 'kemasan' ? 'pcs' : 'g',
            'satuan_beli' => $jenis === 'kemasan' ? 'pack' : 'kg',
            'konversi' => $jenis === 'kemasan' ? 1 : 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 0,
            'stok' => $stok,
            'stok_dicadangkan' => 0,
            'biaya_rata_rata' => $biaya,
            'aktif' => true,
        ]);
        $bahan->update(['stok_dicadangkan' => 0]);

        return $bahan;
    }

    private function staf(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Kasir Mix '.Str::upper(Str::random(5)),
            'email' => 'staf-kasir-mix-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
        ]);
    }
}
