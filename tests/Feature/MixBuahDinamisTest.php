<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\CadanganBahan;
use App\Models\ItemPesanan;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use App\Support\KapasitasMenu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class MixBuahDinamisTest extends TestCase
{
    use DatabaseTransactions;

    public static function jumlahBuahTidakValid(): array
    {
        return [
            'satu buah' => [1],
            'empat buah' => [4],
        ];
    }

    #[Test]
    public function pelanggan_membayar_harga_buah_termahal_saat_memilih_dua_buah(): void
    {
        $pelanggan = $this->pelanggan();
        $namaTimun = 'Timun Mix '.Str::upper(Str::random(4));
        $namaJambu = 'Jambu Mix '.Str::upper(Str::random(4));

        [$timun] = $this->menu($namaTimun, $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000, true);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10), 7000, true);
        [$jambu] = $this->menu($namaJambu, $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10), 8000, true);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$jambu->id, $timun->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $kunci = $mix->id.'_'.$this->varianMix($mix)->id.'_mix'.$timun->id.'-'.$jambu->id;
        $keranjang = session('keranjang');

        $this->assertArrayHasKey($kunci, $keranjang);
        $this->assertSame(11000, (int) $keranjang[$kunci]['harga']);
        $this->assertSame('Mix', $keranjang[$kunci]['nama_varian']);
        $this->assertSame(
            [$namaJambu, $namaTimun],
            collect($keranjang[$kunci]['detail_mix'])->pluck('nama')->sort()->values()->all()
        );

        $this->get(route('pelanggan.checkout'))
            ->assertOk()
            ->assertSee('Rp 11.000');
    }

    #[Test]
    public function varian_reguler_memakai_satu_buah_harga_buah_dan_takaran_penuh(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Reguler '.Str::random(4), 'kemasan', 5000, 100);

        [$jambu] = $this->menu('Jambu Reguler '.Str::upper(Str::random(4)), $bahanJambu, 8000, true, false, 100);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianReguler($mix)->id,
                'buah_ids' => [$jambu->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $kunci = $mix->id.'_'.$this->varianReguler($mix)->id.'_mix'.$jambu->id;
        $keranjang = session('keranjang');

        $this->assertSame(8000, (int) $keranjang[$kunci]['harga']);
        $this->assertSame('Reguler', $keranjang[$kunci]['nama_varian']);
        $this->assertSame('tunggal', $keranjang[$kunci]['detail_mix'][0]['mode']);

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();

        $this->assertSame(8000, (int) $pesanan->total);
        $this->assertSame(100.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanJambu->id)->value('jumlah'));
        $this->assertStringContainsString('Buah: '.$jambu->nama, $pesanan->catatan);
    }

    #[Test]
    public function varian_reguler_menolak_lebih_dari_satu_buah(): void
    {
        $pelanggan = $this->pelanggan();
        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000, true);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10), 8000, true);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianReguler($mix)->id,
                'buah_ids' => [$timun->id, $jambu->id],
                'qty' => 1,
            ])
            ->assertSessionHasErrors(['buah_ids' => 'Pilih 1 buah untuk varian ini.']);

        $this->assertNull(session('keranjang'));
    }

    #[Test]
    public function checkout_menyimpan_detail_mix_dan_mencadangkan_hanya_buah_terpilih(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10);
        $bahanNanas = $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, true);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000, true);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, true);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $jambu->id],
                'qty' => 2,
            ])
            ->assertRedirect();

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();
        $item = ItemPesanan::where('pesanan_id', $pesanan->id)->firstOrFail();

        $this->assertSame(22000, (int) $pesanan->total);
        $this->assertSame(11000, (int) $item->harga);
        $this->assertSame(
            [$timun->id, $jambu->id],
            collect($item->detail_mix)->pluck('produk_id')->map(fn ($id): int => (int) $id)->all()
        );
        $this->assertSame(50.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanTimun->id)->value('jumlah'));
        $this->assertSame(50.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanJambu->id)->value('jumlah'));
        $this->assertNull(CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanNanas->id)->value('id'));
        $this->assertSame(2.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanCup->id)->value('jumlah'));
    }

    #[Test]
    public function checkout_membagi_takaran_buah_untuk_tiga_pilihan(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10);
        $bahanNanas = $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, true, false, 90);
        [$nanas] = $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000, true, false, 90);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, true, false, 90);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $nanas->id, $jambu->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();
        $item = ItemPesanan::where('pesanan_id', $pesanan->id)->firstOrFail();

        $this->assertSame(11000, (int) $pesanan->total);
        $this->assertSame(30.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanTimun->id)->value('jumlah'));
        $this->assertSame(30.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanNanas->id)->value('jumlah'));
        $this->assertSame(30.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanJambu->id)->value('jumlah'));
        $this->assertSame(1.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanCup->id)->value('jumlah'));
        $this->assertSame(900.0, (float) $item->hpp_bahan);
    }

    #[Test]
    public function resep_dasar_mix_tidak_menghitung_buah_yang_tidak_dipilih(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanBuahDasar = $this->bahan('Buah Dasar Mix '.Str::random(4), 'buah', 5000, 10);
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 5);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 5);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, true, false, 90);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, true, false, 90);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);
        $this->varianMix($mix)->resepAktif->bahanList()->attach($bahanBuahDasar->id, ['takaran' => 90]);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $jambu->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();
        $item = ItemPesanan::where('pesanan_id', $pesanan->id)->firstOrFail();

        $this->assertNull(CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanBuahDasar->id)->value('id'));
        $this->assertSame(45.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanTimun->id)->value('jumlah'));
        $this->assertSame(45.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanJambu->id)->value('jumlah'));
        $this->assertSame(1.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanCup->id)->value('jumlah'));
        $this->assertSame(450.0, (float) $item->hpp_bahan);
    }

    #[Test]
    public function produksi_mengurangi_bahan_buah_terpilih_sesuai_resep(): void
    {
        $pelanggan = $this->pelanggan();
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10);
        $bahanNanas = $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, true);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000, true);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, true);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $jambu->id],
                'qty' => 2,
            ])
            ->assertRedirect();

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();
        $this->assertTrue($pesanan->catatPenguranganStokProduksi($staf->id));

        $this->assertSame(4950.0, (float) $bahanTimun->fresh()->stok);
        $this->assertSame(4950.0, (float) $bahanJambu->fresh()->stok);
        $this->assertSame(5000.0, (float) $bahanNanas->fresh()->stok);
        $this->assertSame(4998.0, (float) $bahanCup->fresh()->stok);
        $this->assertSame(
            ['terpakai', 'terpakai', 'terpakai'],
            CadanganBahan::where('pesanan_id', $pesanan->id)->orderBy('id')->pluck('status')->all()
        );
    }

    #[Test]
    public function pembatalan_mengembalikan_bahan_buah_terpilih(): void
    {
        $pelanggan = $this->pelanggan();
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10);
        $bahanNanas = $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, true);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000, true);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, true);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $bahanCup, 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $jambu->id],
                'qty' => 2,
            ])
            ->assertRedirect();

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();
        $pesanan->catatPenguranganStokProduksi($staf->id);
        $this->assertTrue($pesanan->kembalikanStokPesanan($staf->id));

        $this->assertSame(5000.0, (float) $bahanTimun->fresh()->stok);
        $this->assertSame(5000.0, (float) $bahanJambu->fresh()->stok);
        $this->assertSame(5000.0, (float) $bahanCup->fresh()->stok);
        $this->assertSame(5000.0, (float) $bahanNanas->fresh()->stok);
        $this->assertSame(
            ['terpakai', 'terpakai', 'terpakai'],
            CadanganBahan::where('pesanan_id', $pesanan->id)->orderBy('id')->pluck('status')->all()
        );
    }

    #[Test]
    public function stok_menu_dengan_reguler_dan_mix_dibatasi_oleh_takaran_reguler(): void
    {
        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Timun '.Str::random(4), 'buah', 500, 10), 6000, true, false, 100);
        [$nanas] = $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 300, 10), 7000, true, false, 100);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 1000, 10), 8000, true, false, 100);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 1000, 100), 5000, false, true, 1);

        app(KapasitasMenu::class)->sinkronkan();

        $this->assertSame(3, (int) $mix->fresh()->stok);
        $this->assertSame(5, (int) $timun->fresh()->stok);
        $this->assertSame(3, (int) $nanas->fresh()->stok);
        $this->assertSame(10, (int) $jambu->fresh()->stok);
    }

    #[Test]
    #[DataProvider('jumlahBuahTidakValid')]
    public function keranjang_menolak_pilihan_buah_di_luar_rentang_dua_sampai_tiga(int $jumlahBuah): void
    {
        $pelanggan = $this->pelanggan();
        $buahIds = [];

        for ($i = 0; $i < $jumlahBuah; $i++) {
            [$buah] = $this->menu(
                'Buah Mix '.Str::upper(Str::random(6)),
                $this->bahan('Bahan Buah '.Str::random(6), 'buah', 5000, 10),
                6000,
                true
            );
            $buahIds[] = $buah->id;
        }

        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => $buahIds,
                'qty' => 1,
            ])
            ->assertSessionHasErrors(['buah_ids' => 'Pilih 2 sampai 3 buah yang berbeda untuk menu mix.']);

        $this->assertNull(session('keranjang'));
    }

    #[Test]
    public function keranjang_menolak_buah_yang_tidak_disetujui_admin(): void
    {
        $pelanggan = $this->pelanggan();
        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000, true);
        [$wortel] = $this->menu('Wortel '.Str::upper(Str::random(4)), $this->bahan('Bahan Wortel '.Str::random(4), 'buah', 5000, 10), 6000);
        [$mix] = $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 5000, false, true, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $mix->id,
                'varian_id' => $this->varianMix($mix)->id,
                'buah_ids' => [$timun->id, $wortel->id],
                'qty' => 1,
            ])
            ->assertSessionHasErrors(['buah_ids' => 'Salah satu buah yang dipilih tidak tersedia untuk mix.']);
    }

    #[Test]
    public function katalog_menampilkan_varian_dan_aturan_harga_per_varian(): void
    {
        $this->menu('Timun Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000, true);
        $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10), 8000, true);
        $this->menu('Mix Dinamis '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 5000, false, true, 1);

        $this->get(route('pelanggan.katalog'))
            ->assertOk()
            ->assertSee('Pilih buah (1)', false)
            ->assertSee('name="buah_ids[]"', false)
            ->assertSee('data-mode-buah="mix"', false)
            ->assertSee('data-harga-format="Rp 9.000"', false)
            ->assertSee('Harga = buah terpilih', false)
            ->assertSee('Harga = buah termahal + Rp 3.000', false);
    }

    #[Test]
    public function admin_tidak_dapat_menandai_satu_menu_sebagai_buah_sekaligus_mix(): void
    {
        $bahan = $this->bahan('Bahan Buah '.Str::random(4), 'buah', 5000, 10);
        $nama = 'Menu Flag '.Str::upper(Str::random(6));

        $this->actingAs($this->admin())
            ->post(route('panel.admin.menu.store'), $this->payloadMenu($nama, $bahan, [
                'bisa_dicampur' => 1,
                'mix_dinamis' => 1,
            ]))
            ->assertSessionHasErrors(['mix_dinamis' => 'Satu menu tidak bisa menjadi buah sekaligus menu mix.']);

        $this->assertDatabaseMissing('produk', ['nama' => $nama]);
    }

    #[Test]
    public function admin_tidak_dapat_mengaktifkan_menu_dinamis_tanpa_varian_reguler_dan_mix(): void
    {
        $bahan = $this->bahan('Cup Dinamis '.Str::random(4), 'kemasan', 5000, 100);
        $nama = 'Menu Tanpa Varian Mix '.Str::upper(Str::random(6));

        $this->actingAs($this->admin())
            ->post(route('panel.admin.menu.store'), $this->payloadMenu($nama, $bahan, [
                'mix_dinamis' => 1,
            ]))
            ->assertSessionHasErrors(['varians' => 'Menu mix dinamis harus memiliki varian Reguler (1 buah) dan varian Mix (2–3 buah).']);

        $this->assertDatabaseMissing('produk', ['nama' => $nama]);
    }

    #[Test]
    public function admin_tidak_dapat_menandai_menu_tanpa_bahan_berjenis_buah_sebagai_buah_mix(): void
    {
        $bahan = $this->bahan('Cup Tanpa Buah '.Str::random(4), 'kemasan', 5000, 100);
        $nama = 'Menu Flag '.Str::upper(Str::random(6));

        $this->actingAs($this->admin())
            ->post(route('panel.admin.menu.store'), $this->payloadMenu($nama, $bahan, [
                'bisa_dicampur' => 1,
            ]))
            ->assertSessionHasErrors(['bisa_dicampur' => 'Menu yang bisa dicampur harus memiliki minimal satu bahan berjenis buah pada resepnya.']);
    }

    /**
     * @return array{Produk, VarianProduk, Resep}
     */
    private function menu(string $nama, Bahan $bahan, int $harga, bool $bisaDicampur = false, bool $mixDinamis = false, float $takaran = 50): array
    {
        $produk = Produk::create([
            'nama' => $nama,
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(5)),
            'kategori_id' => null,
            'deskripsi' => 'Menu untuk pengujian mix buah.',
            'harga' => $harga,
            'stok' => 10,
            'berat_gram' => 250,
            'gambar' => null,
            'aktif' => true,
            'bisa_dicampur' => $bisaDicampur,
            'mix_dinamis' => $mixDinamis,
            'dibuat_oleh' => $this->staf()->id,
            'diubah_oleh' => $this->staf()->id,
        ]);

        if ($mixDinamis) {
            $reguler = VarianProduk::create([
                'produk_id' => $produk->id,
                'nama' => 'Reguler',
                'mode_buah' => 'tunggal',
                'harga' => $harga,
                'aktif' => true,
            ]);
            $mix = VarianProduk::create([
                'produk_id' => $produk->id,
                'nama' => 'Mix',
                'mode_buah' => 'mix',
                'harga' => $harga,
                'aktif' => true,
            ]);

            $resepMix = null;

            foreach ([$reguler, $mix] as $varian) {
                $resep = $this->resep($varian, $bahan, $takaran);

                if ($varian->is($mix)) {
                    $resepMix = $resep;
                }
            }

            return [$produk, $mix, $resepMix];
        }

        $varian = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Reguler',
            'harga' => $harga,
            'aktif' => true,
        ]);

        return [$produk, $varian, $this->resep($varian, $bahan, $takaran)];
    }

    private function resep(VarianProduk $varian, Bahan $bahan, float $takaran): Resep
    {
        $resep = Resep::create([
            'varian_id' => $varian->id,
            'versi' => 1,
            'berlaku_mulai' => now(),
            'aktif' => true,
            'alasan_perubahan' => 'Resep pengujian mix buah',
            'dibuat_oleh' => $this->staf()->id,
        ]);
        $resep->bahanList()->sync([$bahan->id => ['takaran' => $takaran]]);

        return $resep;
    }

    private function varianMix(Produk $produk): VarianProduk
    {
        return $produk->varian()->where('mode_buah', 'mix')->firstOrFail();
    }

    private function varianReguler(Produk $produk): VarianProduk
    {
        return $produk->varian()->where('mode_buah', 'tunggal')->firstOrFail();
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

    /**
     * @param  array<string, int>  $flags
     * @return array<string, mixed>
     */
    private function payloadMenu(string $nama, Bahan $bahan, array $flags): array
    {
        return array_merge([
            'nama' => $nama,
            'kategori_nama' => null,
            'deskripsi' => 'Menu pengujian admin.',
            'harga' => 10000,
            'varians' => [
                ['nama' => 'Reguler', 'harga' => 10000],
            ],
            'resep_bahan' => [
                ['bahan_id' => $bahan->id, 'takaran' => 50],
            ],
            'aktif' => 1,
        ], $flags);
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Mix '.Str::upper(Str::random(5)),
            'email' => 'admin-mix-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
        ]);
    }

    private function staf(): Pengguna
    {
        return Pengguna::where('peran', 'karyawan')->where('aktif', 1)->first()
            ?? Pengguna::create([
                'nama' => 'Staf Mix '.Str::upper(Str::random(5)),
                'email' => 'staf-mix-'.Str::lower(Str::random(8)).'@omyu.test',
                'password' => 'rahasia123',
                'peran' => 'karyawan',
                'aktif' => true,
            ]);
    }

    private function pelanggan(): Pelanggan
    {
        return Pelanggan::create([
            'nama' => 'Pelanggan Mix '.Str::upper(Str::random(5)),
            'email' => 'pelanggan-mix-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'telepon' => '081234567890',
        ]);
    }
}
