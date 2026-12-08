<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\ItemPesanan;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class BerandaDanDashboardTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function halaman_beranda_publik_dapat_diakses(): void
    {
        $this->get('/')
            ->assertOk();
    }

    #[Test]
    public function dashboard_staf_menampilkan_ringkasan_shift_dan_antrean_untuk_karyawan(): void
    {
        $staf = $this->pengguna('karyawan');
        $pesanan = $this->pesanan('OMYU-DSH-'.Str::upper(Str::random(5)), 'diproses', 'lunas', 18000);

        $this->actingAs($staf)
            ->get(route('panel.beranda'))
            ->assertOk()
            ->assertViewHasAll([
                'pesananBaru',
                'pesananDiproses',
                'pesananVerif',
                'pesananSiap',
                'pesananSelesaiHariIni',
                'shift',
            ])
            ->assertSee($pesanan->kode_pesanan);
    }

    #[Test]
    public function dashboard_owner_menampilkan_ringkasan_kpi_dan_pesanan_terbaru(): void
    {
        $admin = $this->pengguna('admin');
        $pesananTerbaru = $this->pesanan('OMYU-OWN-'.Str::upper(Str::random(5)), 'selesai', 'lunas', 24000);

        $this->actingAs($admin)
            ->get(route('panel.admin.beranda'))
            ->assertOk()
            ->assertViewHasAll([
                'omzetHariIni',
                'jumlahPesananHariIni',
                'omzetBulanIni',
                'jumlahPesananBulanIni',
                'totalCupBulanIni',
                'totalHppBulanIni',
                'labaKotorBulanIni',
                'marginLabaKotor',
                'bahanKritis',
                'menuTerlaris',
                'pesananTerbaru',
                'grafikPenjualan',
            ])
            ->assertSee($pesananTerbaru->kode_pesanan);
    }

    #[Test]
    public function halaman_penjualan_owner_memfilter_transaksi_dan_menampilkan_detail(): void
    {
        $admin = $this->pengguna('admin');
        $kodeCocok = 'OMYU-JUAL-'.Str::upper(Str::random(5));
        $kodeLain = 'OMYU-LAIN-'.Str::upper(Str::random(5));

        $pesananCocok = $this->pesanan($kodeCocok, 'selesai', 'lunas', 30000);
        $this->pesanan($kodeLain, 'dibatalkan', 'menunggu', 15000);

        Pembayaran::create([
            'pesanan_id' => $pesananCocok->id,
            'gerbang' => 'manual',
            'metode' => 'tunai',
            'jumlah' => 30000,
            'status' => 'lunas',
            'dibayar_pada' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('panel.admin.penjualan.index', [
                'cari' => $kodeCocok,
                'status' => 'selesai',
            ]))
            ->assertOk()
            ->assertSee($kodeCocok)
            ->assertDontSee($kodeLain);

        $this->actingAs($admin)
            ->get(route('panel.admin.penjualan.detail', $pesananCocok->id))
            ->assertOk()
            ->assertSee($kodeCocok)
            ->assertSee('Rp 30.000');
    }

    #[Test]
    public function halaman_resep_hpp_menampilkan_perhitungan_hpp_margin_dan_detail_varian(): void
    {
        $admin = $this->pengguna('admin');
        $kategori = Kategori::create([
            'nama' => 'Kategori Uji '.Str::random(4),
            'slug' => 'kategori-uji-'.Str::lower(Str::random(6)),
            'aktif' => true,
        ]);

        $bahan = Bahan::create([
            'nama' => 'Jeruk Uji '.Str::upper(Str::random(5)),
            'jenis' => 'buah',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 100,
            'stok' => 1000,
            'biaya_rata_rata' => 50,
            'aktif' => true,
        ]);

        $produk = Produk::create([
            'kategori_id' => $kategori->id,
            'nama' => 'Jus Uji '.Str::upper(Str::random(5)),
            'slug' => 'jus-uji-'.Str::lower(Str::random(6)),
            'harga' => 15000,
            'stok' => 10,
            'aktif' => true,
        ]);

        $varian = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Regular 350ml',
            'harga' => 15000,
            'aktif' => true,
        ]);

        $resep = Resep::create([
            'varian_id' => $varian->id,
            'versi' => 1,
            'berlaku_mulai' => now(),
            'aktif' => true,
            'dibuat_oleh' => $admin->id,
        ]);
        $resep->bahanList()->attach($bahan->id, ['takaran' => 100]);

        // HPP = 100 * 50 = Rp 5.000, Laba kotor = Rp 10.000, Kapasitas = 1000 / 100 = 10 cup
        $this->actingAs($admin)
            ->get(route('panel.admin.resep.index', ['cari' => $produk->nama]))
            ->assertOk()
            ->assertSee($produk->nama)
            ->assertSee('Rp 5.000')
            ->assertSee('Rp 10.000');

        $this->actingAs($admin)
            ->get(route('panel.admin.resep.detail', $varian->id))
            ->assertOk()
            ->assertSee($produk->nama)
            ->assertSee($bahan->nama);
    }

    private function pengguna(string $peran): Pengguna
    {
        return Pengguna::create([
            'nama' => ucfirst($peran).' '.Str::random(5),
            'email' => $peran.'.'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
            'aktif' => true,
        ]);
    }

    private function pesanan(string $kode, string $statusPesanan, string $statusPembayaran, int $total): Pesanan
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => $kode,
            'token_akses' => Str::random(32),
            'jenis' => 'online',
            'nama_pembeli' => 'Pembeli '.$kode,
            'subtotal' => $total,
            'ongkir' => 0,
            'total' => $total,
            'metode_bayar' => 'tunai',
            'status_pembayaran' => $statusPembayaran,
            'status_pesanan' => $statusPesanan,
            'diselesaikan_pada' => $statusPesanan === 'selesai' ? now() : null,
        ]);

        ItemPesanan::create([
            'pesanan_id' => $pesanan->id,
            'nama_produk' => 'Jus Uji',
            'nama_varian' => 'Reguler',
            'harga' => $total,
            'jumlah' => 1,
            'subtotal' => $total,
            'hpp_bahan' => 5000,
            'hpp_kemasan' => 0,
        ]);

        return $pesanan;
    }
}
