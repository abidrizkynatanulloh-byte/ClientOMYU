<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class CheckoutUbahItemTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function pesan_langsung_menu_mix_dari_beranda_membuat_draft_di_checkout(): void
    {
        [$menuMix] = $this->menu('Menu Mix '.Str::upper(Str::random(5)), $this->bahan('Cup Mix '.Str::random(5), 'kemasan', 5000, 100), 9000, 50, true);

        $this->post(route('pelanggan.keranjang.tambah'), [
            'produk_id' => $menuMix->id,
            'qty' => 1,
            'langsung' => 1,
        ])->assertRedirect(route('pelanggan.checkout', ['mode' => 'langsung']));

        $draft = collect(session('checkout_langsung'))->first();

        $this->assertNotNull($draft);
        $this->assertTrue((bool) $draft['perlu_mix']);
        $this->assertNull($draft['detail_mix']);
        $this->assertSame((int) $menuMix->harga, (int) $draft['harga']);

        $this->get(route('pelanggan.checkout', ['mode' => 'langsung']))
            ->assertOk()
            ->assertSee('Pilih buah dulu')
            ->assertSee('Pilih buah (2–3)');
    }

    #[Test]
    public function checkout_dapat_mengganti_varian_dan_menghitung_ulang_harga(): void
    {
        [$produk, $reguler] = $this->menu('Menu Varian '.Str::upper(Str::random(5)), $this->bahan('Cup Varian '.Str::random(5), 'kemasan', 5000, 100), 5000);

        $hot = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Hot',
            'harga' => 6000,
            'aktif' => true,
        ]);

        $this->post(route('pelanggan.keranjang.tambah'), [
            'produk_id' => $produk->id,
            'qty' => 1,
            'langsung' => 1,
        ])->assertRedirect(route('pelanggan.checkout', ['mode' => 'langsung']));

        $kunci = array_key_first(session('checkout_langsung'));

        $this->post(route('pelanggan.checkout.item'), [
            'key' => $kunci,
            'mode' => 'langsung',
            'varian_id' => $hot->id,
            'qty' => 2,
        ])->assertRedirect(route('pelanggan.checkout', ['mode' => 'langsung']));

        $item = session('checkout_langsung')[$kunci];

        $this->assertSame($hot->id, (int) $item['varian_id']);
        $this->assertSame('Hot', $item['nama_varian']);
        $this->assertSame(6000, (int) $item['harga']);
        $this->assertSame(2, (int) $item['qty']);

        $this->get(route('pelanggan.checkout', ['mode' => 'langsung']))
            ->assertOk()
            ->assertSee('Hot')
            ->assertSee('Rp 12.000');
    }

    #[Test]
    public function checkout_dapat_memilih_buah_mix_dan_menghitung_harga_buah_termahal(): void
    {
        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(5)), $this->bahan('Bahan Timun '.Str::random(5), 'buah', 5000, 10), 6000);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(5)), $this->bahan('Bahan Jambu '.Str::random(5), 'buah', 5000, 10), 8000);
        [$menuMix] = $this->menu('Menu Mix '.Str::upper(Str::random(5)), $this->bahan('Cup Mix '.Str::random(5), 'kemasan', 5000, 100), 9000, 50, true);

        $this->post(route('pelanggan.keranjang.tambah'), [
            'produk_id' => $menuMix->id,
            'qty' => 1,
            'langsung' => 1,
        ])->assertRedirect(route('pelanggan.checkout', ['mode' => 'langsung']));

        $kunci = array_key_first(session('checkout_langsung'));

        $this->post(route('pelanggan.checkout.item'), [
            'key' => $kunci,
            'mode' => 'langsung',
            'buah_ids' => [$timun->id, $jambu->id],
            'qty' => 1,
        ])->assertRedirect(route('pelanggan.checkout', ['mode' => 'langsung']));

        $item = session('checkout_langsung')[$kunci];

        $this->assertFalse((bool) $item['perlu_mix']);
        $this->assertSame(11000, (int) $item['harga']);
        $this->assertSame('Mix', $item['nama_varian']);

        $this->get(route('pelanggan.checkout', ['mode' => 'langsung']))
            ->assertOk()
            ->assertSee('Mix:')
            ->assertSee('Rp 11.000');
    }

    #[Test]
    public function draft_mix_tidak_bisa_dipesan_sebelum_memilih_buah(): void
    {
        [$menuMix] = $this->menu('Menu Mix '.Str::upper(Str::random(5)), $this->bahan('Cup Mix '.Str::random(5), 'kemasan', 5000, 100), 9000, 50, true);

        $this->post(route('pelanggan.keranjang.tambah'), [
            'produk_id' => $menuMix->id,
            'qty' => 1,
            'langsung' => 1,
        ]);

        $this->post(route('pelanggan.checkout.proses'), [
            'nama_pembeli' => 'Pembeli Mix',
            'telepon_pembeli' => '081234567890',
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12.00-13.00 WIB',
            'metode_bayar' => 'bayar_ditempat',
            'mode_checkout' => 'langsung',
        ])->assertSessionHas('galat');

        $this->assertArrayHasKey('checkout_langsung', session()->all());
        $this->assertSame(0, Pesanan::where('nama_pembeli', 'Pembeli Mix')->count());
    }

    private function menu(string $nama, Bahan $bahan, int $harga, float $takaran = 50, bool $mixDinamis = false): array
    {
        $staf = $this->staf();

        $produk = Produk::create([
            'nama' => $nama,
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(5)),
            'kategori_id' => null,
            'deskripsi' => 'Menu pengujian checkout.',
            'harga' => $harga,
            'stok' => 10,
            'berat_gram' => 250,
            'gambar' => null,
            'aktif' => true,
            'mix_dinamis' => $mixDinamis,
            'dibuat_oleh' => $staf->id,
            'diubah_oleh' => $staf->id,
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
            'alasan_perubahan' => 'Resep pengujian checkout',
            'dibuat_oleh' => $staf->id,
        ]);
        $resep->bahanList()->sync([$bahan->id => ['takaran' => $takaran]]);

        return [$produk, $varian, $resep];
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
        return Pengguna::where('peran', 'karyawan')->where('aktif', 1)->first()
            ?? Pengguna::create([
                'nama' => 'Staf Checkout '.Str::upper(Str::random(5)),
                'email' => 'staf-checkout-'.Str::lower(Str::random(8)).'@omyu.test',
                'password' => 'rahasia123',
                'peran' => 'karyawan',
                'aktif' => true,
            ]);
    }
}
