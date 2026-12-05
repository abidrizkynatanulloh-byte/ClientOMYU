<?php

namespace Tests\Feature;

use App\Models\Produk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class PilihItemKeranjangTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function halaman_keranjang_menampilkan_checkbox_yang_belum_terpilih(): void
    {
        [$pertama, $kedua] = $this->duaProduk();
        $keranjang = $this->sesiKeranjang($pertama, $kedua);

        $response = $this->withSession(['keranjang' => $keranjang])
            ->get(route('pelanggan.keranjang'));

        $response->assertOk()
            ->assertSee('name="pilih[]"', false)
            ->assertSee('value="'.$pertama->id.'_0"', false)
            ->assertSee('value="'.$kedua->id.'_0"', false);

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($response->getContent());

        $checkbox = (new \DOMXPath($dom))->query('//input[@name="pilih[]"]');

        $this->assertCount(2, $checkbox);

        foreach ($checkbox as $input) {
            $this->assertFalse($input->hasAttribute('checked'), 'Checkbox keranjang tidak boleh terpilih otomatis.');
        }
    }

    #[Test]
    public function checkout_hanya_menampilkan_menu_yang_dipilih(): void
    {
        [$pertama, $kedua] = $this->duaProduk();
        $keranjang = $this->sesiKeranjang($pertama, $kedua);

        $this->withSession(['keranjang' => $keranjang])
            ->get(route('pelanggan.checkout', [
                'pilih' => [$pertama->id.'_0'],
                'dari_keranjang' => 1,
            ]))
            ->assertOk()
            ->assertSee($pertama->nama)
            ->assertDontSee($kedua->nama);
    }

    #[Test]
    public function checkout_tanpa_pilihan_mengembalikan_ke_keranjang(): void
    {
        [$pertama, $kedua] = $this->duaProduk();
        $keranjang = $this->sesiKeranjang($pertama, $kedua);

        $this->withSession(['keranjang' => $keranjang])
            ->get(route('pelanggan.checkout', ['dari_keranjang' => 1]))
            ->assertRedirect(route('pelanggan.keranjang'))
            ->assertSessionHas('galat');
    }

    #[Test]
    public function proses_checkout_hanya_menyimpan_item_terpilih_dan_sisanya_tetap_di_keranjang(): void
    {
        [$pertama, $kedua] = $this->duaProduk();
        $keranjang = $this->sesiKeranjang($pertama, $kedua);

        $this->withSession(['keranjang' => $keranjang])
            ->post(route('pelanggan.checkout.proses'), [
                'nama_pembeli' => 'Pembeli Pilih Item',
                'telepon_pembeli' => '081234567890',
                'tanggal_ambil' => now()->toDateString(),
                'jam_ambil' => '12:00',
                'metode_bayar' => 'bayar_ditempat',
                'pilih' => [$pertama->id.'_0'],
                'dari_keranjang' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pesanan', [
            'nama_pembeli' => 'Pembeli Pilih Item',
            'subtotal' => $pertama->harga,
        ]);
        $this->assertDatabaseMissing('item_pesanan', [
            'nama_produk' => $kedua->nama,
        ]);

        $sisaKeranjang = session('keranjang');

        $this->assertArrayNotHasKey($pertama->id.'_0', $sisaKeranjang);
        $this->assertArrayHasKey($kedua->id.'_0', $sisaKeranjang);
    }

    /**
     * @return array{0: Produk, 1: Produk}
     */
    private function duaProduk(): array
    {
        $pertama = $this->produk('Jus Pilih Pertama', 15000);
        $kedua = $this->produk('Jus Pilih Kedua', 18000);

        return [$pertama, $kedua];
    }

    private function produk(string $nama, int $harga): Produk
    {
        return Produk::create([
            'nama' => $nama.' '.Str::upper(Str::random(5)),
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(8)),
            'harga' => $harga,
            'stok' => 10,
            'aktif' => true,
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sesiKeranjang(Produk $pertama, Produk $kedua): array
    {
        return [
            $pertama->id.'_0' => [
                'produk_id' => $pertama->id,
                'varian_id' => null,
                'nama_produk' => $pertama->nama,
                'nama_varian' => 'Reguler',
                'harga' => (int) $pertama->harga,
                'qty' => 1,
                'catatan' => '-',
                'detail_mix' => null,
            ],
            $kedua->id.'_0' => [
                'produk_id' => $kedua->id,
                'varian_id' => null,
                'nama_produk' => $kedua->nama,
                'nama_varian' => 'Reguler',
                'harga' => (int) $kedua->harga,
                'qty' => 1,
                'catatan' => '-',
                'detail_mix' => null,
            ],
        ];
    }
}
