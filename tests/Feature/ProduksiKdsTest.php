<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Pesanan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class ProduksiKdsTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function halaman_produksi_menampilkan_kds_tanpa_pilihan_mode_kartu(): void
    {
        $staf = $this->staf();

        $this->actingAs($staf)
            ->get(route('panel.staf.produksi.index'))
            ->assertOk()
            ->assertSee('Kitchen Display System')
            ->assertSee('Refresh Layar')
            ->assertDontSee('Tampilan Kartu')
            ->assertDontSee('KDS Mode');
    }

    #[Test]
    public function kds_menampilkan_pesanan_lunas_yang_masih_aktif_saja(): void
    {
        $staf = $this->staf();
        $aktif = $this->pesanan('diproses', 'lunas');
        $belumLunas = $this->pesanan('diproses', 'menunggu');
        $selesai = $this->pesanan('selesai', 'lunas');

        $this->actingAs($staf)
            ->get(route('panel.staf.produksi.index'))
            ->assertOk()
            ->assertSee($aktif->kode_pesanan)
            ->assertSee('Selesai Racik')
            ->assertDontSee($belumLunas->kode_pesanan)
            ->assertDontSee($selesai->kode_pesanan);
    }

    private function staf(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf KDS '.Str::upper(Str::random(5)),
            'email' => 'staf-kds-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
        ]);
    }

    private function pesanan(string $statusPesanan, string $statusPembayaran): Pesanan
    {
        return Pesanan::create([
            'kode_pesanan' => 'OMYU-KDS-'.Str::upper(Str::random(6)),
            'token_akses' => Str::random(32),
            'jenis' => 'online',
            'nama_pembeli' => 'Pembeli KDS',
            'telepon_pembeli' => '081234567890',
            'subtotal' => 15000,
            'total' => 15000,
            'metode_bayar' => 'qris',
            'status_pembayaran' => $statusPembayaran,
            'status_pesanan' => $statusPesanan,
            'kedaluwarsa_pada' => now()->addDay(),
        ]);
    }
}
