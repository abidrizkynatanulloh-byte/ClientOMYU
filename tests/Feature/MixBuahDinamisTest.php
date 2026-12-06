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
use Illuminate\Support\Facades\DB;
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

        [$timun] = $this->menu($namaTimun, $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10), 7000);
        [$jambu] = $this->menu($namaJambu, $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10), 8000);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 9000, 50, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
                'buah_ids' => [$jambu->id, $timun->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $kunci = $menu->id.'_'.$this->varianReguler($menu)->id.'_mix'.$timun->id.'-'.$jambu->id;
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
    public function pelanggan_memesan_reguler_memakai_harga_varian_tanpa_detail_mix(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanCup = $this->bahan('Cup Reguler '.Str::random(4), 'kemasan', 5000, 100);
        [$menu] = $this->menu('Menu Reguler '.Str::upper(Str::random(4)), $bahanCup, 9000, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'reguler',
                'qty' => 2,
            ])
            ->assertRedirect();

        $kunci = $menu->id.'_'.$this->varianReguler($menu)->id;
        $keranjang = session('keranjang');

        $this->assertSame(9000, (int) $keranjang[$kunci]['harga']);
        $this->assertNull($keranjang[$kunci]['detail_mix']);
        $this->assertSame('Reguler', $keranjang[$kunci]['nama_varian']);

        $this->post(route('pelanggan.checkout.proses'), [
            'tanggal_ambil' => now()->toDateString(),
            'jam_ambil' => '12:00',
            'metode_bayar' => 'bayar_ditempat',
            'catatan' => '-',
        ])->assertRedirect();

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->id)->firstOrFail();

        $this->assertSame(18000, (int) $pesanan->total);
        $this->assertSame(2.0, (float) CadanganBahan::where('pesanan_id', $pesanan->id)->where('bahan_id', $bahanCup->id)->value('jumlah'));
    }

    #[Test]
    public function checkout_menyimpan_detail_mix_dan_mencadangkan_hanya_buah_terpilih(): void
    {
        $pelanggan = $this->pelanggan();
        $bahanTimun = $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10);
        $bahanNanas = $this->bahan('Bahan Nanas '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Bahan Jambu '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, 90);
        [$nanas] = $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000, 90);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, 90);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000, 90);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000, 90);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);
        $this->varianReguler($menu)->resepAktif->bahanList()->attach($bahanBuahDasar->id, ['takaran' => 90]);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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

        $this->assertSame(0, DB::table('pergerakan_stok')
            ->where('rujukan_tipe', 'pesanan')
            ->where('rujukan_id', $pesanan->id)
            ->whereNull('created_at')
            ->count());
    }

    #[Test]
    public function detail_pesanan_dan_kds_menampilkan_rincian_bahan_mix(): void
    {
        $pelanggan = $this->pelanggan();
        $staf = $this->staf();
        $bahanTimun = $this->bahan('Timun Rincian '.Str::random(4), 'buah', 5000, 10);
        $bahanJambu = $this->bahan('Jambu Rincian '.Str::random(4), 'buah', 5000, 10);
        $bahanCup = $this->bahan('Cup Rincian '.Str::random(4), 'kemasan', 5000, 100);

        [$timun] = $this->menu('Timun Mix Rincian '.Str::upper(Str::random(4)), $bahanTimun, 6000);
        [$jambu] = $this->menu('Jambu Mix Rincian '.Str::upper(Str::random(4)), $bahanJambu, 8000);
        [$menu] = $this->menu('Menu Mix Rincian '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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
        $pesanan->update(['status_pembayaran' => 'lunas', 'status_pesanan' => 'dikonfirmasi']);

        $this->actingAs($staf)
            ->get(route('panel.staf.pesanan.detail', $pesanan->id))
            ->assertOk()
            ->assertSee('Mix buah:')
            ->assertSee($bahanTimun->nama.' 25 g')
            ->assertSee($bahanJambu->nama.' 25 g')
            ->assertSee('1 pcs '.$bahanCup->nama);

        $this->actingAs($staf)
            ->get(route('panel.staf.produksi.index'))
            ->assertOk()
            ->assertSee('Mix buah:')
            ->assertSee($bahanTimun->nama.' 25 g')
            ->assertSee($bahanJambu->nama.' 25 g')
            ->assertSee('1 pcs '.$bahanCup->nama);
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

        [$timun] = $this->menu('Timun Mix '.Str::upper(Str::random(4)), $bahanTimun, 6000);
        $this->menu('Nanas Mix '.Str::upper(Str::random(4)), $bahanNanas, 7000);
        [$jambu] = $this->menu('Jambu Mix '.Str::upper(Str::random(4)), $bahanJambu, 8000);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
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

        $this->assertSame(0, DB::table('pergerakan_stok')
            ->where('rujukan_id', $pesanan->id)
            ->whereIn('rujukan_tipe', ['pesanan', 'pembatalan_pesanan'])
            ->whereNull('created_at')
            ->count());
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
                6000
            );
            $buahIds[] = $buah->id;
        }

        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
                'buah_ids' => $buahIds,
                'qty' => 1,
            ])
            ->assertSessionHasErrors(['buah_ids' => 'Pilih 2 sampai 3 buah yang berbeda untuk menu mix.']);

        $this->assertNull(session('keranjang'));
    }

    #[Test]
    public function keranjang_menerima_semua_menu_berbahan_buah_sebagai_pilihan_mix(): void
    {
        $pelanggan = $this->pelanggan();
        $namaTimun = 'Timun Mix '.Str::upper(Str::random(4));
        $namaWortel = 'Wortel '.Str::upper(Str::random(4));

        [$timun] = $this->menu($namaTimun, $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000);
        [$wortel] = $this->menu($namaWortel, $this->bahan('Bahan Wortel '.Str::random(4), 'buah', 5000, 10), 6000);
        [$menu] = $this->menu('Menu Bisa Mix '.Str::upper(Str::random(4)), $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 9000, 1, true);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
                'buah_ids' => [$timun->id, $wortel->id],
                'qty' => 1,
            ])
            ->assertRedirect();

        $kunci = $menu->id.'_'.$this->varianReguler($menu)->id.'_mix'.$timun->id.'-'.$wortel->id;
        $keranjang = session('keranjang');

        $this->assertArrayHasKey($kunci, $keranjang);
        $this->assertSame(
            [$namaTimun, $namaWortel],
            collect($keranjang[$kunci]['detail_mix'])->pluck('nama')->sort()->values()->all()
        );
    }

    #[Test]
    public function katalog_hanya_menampilkan_pemilih_buah_untuk_menu_mix(): void
    {
        $namaBuah = 'Timun Mix '.Str::upper(Str::random(4));
        $namaMenuMix = 'Menu Mix '.Str::upper(Str::random(4));
        $namaMenuBiasa = 'Menu Biasa '.Str::upper(Str::random(4));

        $this->menu($namaBuah, $this->bahan('Bahan Timun '.Str::random(4), 'buah', 5000, 10), 6000);
        $this->menu($namaMenuMix, $this->bahan('Cup Mix '.Str::random(4), 'kemasan', 5000, 100), 9000, 1, true);
        $this->menu($namaMenuBiasa, $this->bahan('Cup Biasa '.Str::random(4), 'kemasan', 5000, 100), 9000, 1);

        $this->get(route('pelanggan.katalog'))
            ->assertOk()
            ->assertSee('"mix_dinamis":true', false)
            ->assertSee('"mix_dinamis":false', false)
            ->assertDontSee('Cara pesan', false)
            ->assertDontSee('Mix 2–3 buah', false)
            ->assertSee('Pilih buah (2–3)', false)
            ->assertSee('name="buah_ids[]"', false)
            ->assertSee('data-nama="'.$namaBuah.'"', false)
            ->assertDontSee('data-nama="'.$namaMenuMix.'"', false)
            ->assertSee('Harga = buah termahal + Rp 3.000', false);
    }

    #[Test]
    public function katalog_menampilkan_buah_habis_dengan_status_tidak_bisa_dipilih(): void
    {
        $namaTersedia = 'Jambu Tersedia '.Str::upper(Str::random(4));
        $namaHabis = 'Jambu Habis '.Str::upper(Str::random(4));

        [$menuTersedia] = $this->menu($namaTersedia, $this->bahan('Bahan Jambu Ada '.Str::random(4), 'buah', 5000, 10), 8000);
        $bahanHabis = $this->bahan('Bahan Jambu Habis '.Str::random(4), 'buah', 0, 10);
        [$menuHabis] = $this->menu($namaHabis, $bahanHabis, 8000);

        $response = $this->get(route('pelanggan.katalog'));

        $response->assertOk()
            ->assertSee('data-nama="'.$namaTersedia.'"', false)
            ->assertSee('data-nama="'.$namaHabis.'"', false)
            ->assertSee('Buah ini sedang habis');

        $html = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/name="buah_ids\[\]"\s+value="'.$menuHabis->id.'"[^>]*disabled/s',
            $html
        );
        $this->assertDoesNotMatchRegularExpression(
            '/name="buah_ids\[\]"\s+value="'.$menuTersedia->id.'"[^>]*disabled/s',
            $html
        );
    }

    #[Test]
    public function stok_menu_mix_mengikuti_stok_cup_bukan_stok_buah(): void
    {
        $this->menu('Buah Naga Stok '.Str::upper(Str::random(4)), $this->bahan('Bahan Naga Stok '.Str::random(4), 'buah', 90, 10), 6000, 90);
        $this->menu('Buah Sirsak Stok '.Str::upper(Str::random(4)), $this->bahan('Bahan Sirsak Stok '.Str::random(4), 'buah', 90, 10), 7000, 90);
        $bahanCup = $this->bahan('Cup Mix Stok '.Str::random(4), 'kemasan', 7, 100);
        [$menuMix] = $this->menu('Menu Mix Stok '.Str::upper(Str::random(4)), $bahanCup, 9000, 1, true);

        $kapasitas = app(KapasitasMenu::class)->sinkronkan();

        $this->assertSame(7, $kapasitas['kapasitas'][$menuMix->id]);
        $this->assertSame(7, (int) $menuMix->fresh()->stok);

        $bahanCup->update(['stok' => 6]);
        app(KapasitasMenu::class)->sinkronkan();

        $this->assertSame(6, (int) $menuMix->fresh()->stok);
    }

    #[Test]
    public function form_admin_tidak_menawarkan_penandaan_pilihan_buah(): void
    {
        $admin = $this->admin();
        $bahan = $this->bahan('Cup Form Admin '.Str::random(4), 'kemasan', 5000, 100);
        [$produk] = $this->menu('Menu Form '.Str::upper(Str::random(6)), $bahan, 10000);

        $this->actingAs($admin)
            ->get(route('panel.admin.menu.create'))
            ->assertOk()
            ->assertDontSee('name="bisa_dicampur"', false)
            ->assertDontSee('Jadikan menu ini sebagai pilihan buah', false);

        $this->get(route('panel.admin.menu.edit', $produk->id))
            ->assertOk()
            ->assertDontSee('name="bisa_dicampur"', false)
            ->assertDontSee('Jadikan menu ini sebagai pilihan buah', false);
    }

    #[Test]
    public function admin_dapat_menyimpan_menu_biasa_sebagai_menu_reguler(): void
    {
        $bahan = $this->bahan('Cup Menu Biasa '.Str::random(4), 'kemasan', 5000, 100);
        $nama = 'Menu Biasa '.Str::upper(Str::random(6));

        $this->actingAs($this->admin())
            ->post(route('panel.admin.menu.store'), $this->payloadMenu($nama, $bahan))
            ->assertRedirect();

        $produk = Produk::where('nama', $nama)->firstOrFail();

        $this->assertFalse($produk->mix_dinamis);
        $this->assertDatabaseHas('varian_produk', [
            'produk_id' => $produk->id,
            'nama' => 'Reguler',
            'mode_buah' => null,
        ]);
    }

    #[Test]
    public function admin_dapat_menandai_menu_sebagai_menu_mix(): void
    {
        $bahan = $this->bahan('Cup Menu Mix '.Str::random(4), 'kemasan', 5000, 100);
        $nama = 'Menu Mix '.Str::upper(Str::random(6));
        $payload = $this->payloadMenu($nama, $bahan);
        $payload['mix_dinamis'] = 1;

        $this->actingAs($this->admin())
            ->post(route('panel.admin.menu.store'), $payload)
            ->assertRedirect();

        $produk = Produk::where('nama', $nama)->firstOrFail();

        $this->assertTrue($produk->mix_dinamis);

        $this->actingAs($this->admin())
            ->get(route('panel.admin.menu.create'))
            ->assertOk()
            ->assertSee('name="mix_dinamis"', false)
            ->assertSee('Jadikan menu ini sebagai Menu Mix Buah', false);

        $this->get(route('panel.admin.menu.edit', $produk->id))
            ->assertOk()
            ->assertSee('name="mix_dinamis"', false)
            ->assertSee('Jadikan menu ini sebagai Menu Mix Buah', false);
    }

    #[Test]
    public function menu_reguler_menolak_pesanan_versi_mix(): void
    {
        $pelanggan = $this->pelanggan();
        [$buahSatu] = $this->menu('Buah Satu '.Str::upper(Str::random(4)), $this->bahan('Bahan Buah Satu '.Str::random(4), 'buah', 5000, 10), 6000);
        [$buahDua] = $this->menu('Buah Dua '.Str::upper(Str::random(4)), $this->bahan('Bahan Buah Dua '.Str::random(4), 'buah', 5000, 10), 7000);
        [$menu] = $this->menu('Menu Reguler '.Str::upper(Str::random(4)), $this->bahan('Cup Reguler '.Str::random(4), 'kemasan', 5000, 100), 9000, 1);

        $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.keranjang.tambah'), [
                'produk_id' => $menu->id,
                'varian_id' => $this->varianReguler($menu)->id,
                'mode_pesan' => 'mix',
                'buah_ids' => [$buahSatu->id, $buahDua->id],
                'qty' => 1,
            ])
            ->assertSessionHas('galat');

        $this->assertNull(session('keranjang'));
    }

    /**
     * @return array{Produk, VarianProduk, Resep}
     */
    private function menu(string $nama, Bahan $bahan, int $harga, float $takaran = 50, bool $mixDinamis = false): array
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

    private function varianReguler(Produk $produk): VarianProduk
    {
        return $produk->varian()->where('nama', 'Reguler')->firstOrFail();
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
     * @return array<string, mixed>
     */
    private function payloadMenu(string $nama, Bahan $bahan): array
    {
        return [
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
        ];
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
