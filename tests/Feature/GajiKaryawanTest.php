<?php

namespace Tests\Feature;

use App\Models\GajiKaryawan;
use App\Models\Pengguna;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class GajiKaryawanTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function admin_dapat_mencatat_gaji_per_bulan_dan_melihat_riwayat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('panel.admin.keuangan.gaji.store'), [
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 2500000,
            'keterangan' => 'Gaji 3 karyawan',
        ])->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('gaji_karyawan', [
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 2500000,
            'keterangan' => 'Gaji 3 karyawan',
            'dicatat_oleh' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.gaji'))
            ->assertOk()
            ->assertSee('January 2024')
            ->assertSee('Rp 2.500.000')
            ->assertSee($admin->nama);
    }

    #[Test]
    public function gaji_pada_bulan_yang_sama_memperbarui_catatan_yang_ada(): void
    {
        $admin = $this->admin();
        $gaji = GajiKaryawan::create([
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 2000000,
            'keterangan' => 'Gaji lama',
        ]);

        $this->actingAs($admin)->post(route('panel.admin.keuangan.gaji.store'), [
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 2750000,
            'keterangan' => 'Gaji baru',
        ])->assertRedirect();

        $this->assertDatabaseCount('gaji_karyawan', 1);
        $this->assertSame(2750000, $gaji->fresh()->jumlah);
        $this->assertSame('Gaji baru', $gaji->fresh()->keterangan);
    }

    #[Test]
    public function karyawan_tidak_dapat_melihat_atau_menginput_gaji(): void
    {
        $karyawan = $this->karyawan();

        $this->actingAs($karyawan)
            ->get(route('panel.admin.keuangan.gaji'))
            ->assertForbidden();

        $this->actingAs($karyawan)->post(route('panel.admin.keuangan.gaji.store'), [
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 1000000,
        ])->assertForbidden();

        $this->assertDatabaseCount('gaji_karyawan', 0);
    }

    #[Test]
    #[DataProvider('inputGajiTidakValid')]
    public function input_gaji_tidak_valid_ditolak(string $nama, mixed $nilai, string $kolom): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('panel.admin.keuangan.gaji.store'), [
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 1000000,
            $nama => $nilai,
        ])->assertRedirect()
            ->assertSessionHasErrors($kolom);

        $this->assertDatabaseCount('gaji_karyawan', 0);
    }

    /** @return array<string, array{string, mixed, string}> */
    public static function inputGajiTidakValid(): array
    {
        return [
            'bulan di luar rentang' => ['bulan', 13, 'bulan'],
            'tahun di luar rentang' => ['tahun', 2019, 'tahun'],
            'jumlah bukan angka' => ['jumlah', 'sejuta', 'jumlah'],
            'jumlah negatif' => ['jumlah', -1, 'jumlah'],
        ];
    }

    #[Test]
    public function gaji_mengurangi_laba_bersih_dan_tercantum_di_laporan(): void
    {
        $admin = $this->admin();
        $this->pesananSelesai(100000, Carbon::create(2024, 1, 15));
        GajiKaryawan::create([
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 25000,
            'keterangan' => 'Gaji karyawan Januari 2024',
        ]);

        $respons = $this->actingAs($admin)->get(route('panel.admin.keuangan.laba_rugi', [
            'bulan' => 1,
            'tahun' => 2024,
        ]));

        $respons->assertOk()
            ->assertSee('TOTAL BEBAN (OPERASIONAL + GAJI + KERUGIAN PERSEDIAAN)')
            ->assertSee('Gaji karyawan Januari 2024')
            ->assertViewHas('totalGaji', 25000)
            ->assertViewHas('totalBebanUsaha', 25000)
            ->assertViewHas('labaBersih', 75000);
    }

    #[Test]
    public function gaji_tercatat_sebagai_kas_keluar_di_buku_kas(): void
    {
        $admin = $this->admin();
        GajiKaryawan::create([
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 25000,
            'keterangan' => 'Gaji karyawan Januari 2024',
            'dicatat_oleh' => $admin->id,
        ]);

        $respons = $this->actingAs($admin)->get(route('panel.admin.keuangan.buku_kas', [
            'bulan' => 1,
            'tahun' => 2024,
        ]));

        $respons->assertOk()
            ->assertSee('Gaji karyawan January 2024')
            ->assertViewHas('totalKasKeluar', 25000);
    }

    #[Test]
    public function admin_dapat_menghapus_catatan_gaji(): void
    {
        $admin = $this->admin();
        $gaji = GajiKaryawan::create([
            'bulan' => 1,
            'tahun' => 2024,
            'jumlah' => 25000,
        ]);

        $this->actingAs($admin)
            ->delete(route('panel.admin.keuangan.gaji.destroy', $gaji))
            ->assertRedirect();

        $this->assertModelMissing($gaji);

        $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi', ['bulan' => 1, 'tahun' => 2024]))
            ->assertViewHas('totalGaji', 0);
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Gaji '.Str::upper(Str::random(5)),
            'email' => 'admin-gaji-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
        ]);
    }

    private function karyawan(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Gaji '.Str::upper(Str::random(5)),
            'email' => 'staf-gaji-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
        ]);
    }

    private function pesananSelesai(int $total, Carbon $tanggal): Pesanan
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'GAJ'.Str::upper(Str::random(8)),
            'token_akses' => hash('sha256', Str::random(32)),
            'jenis' => 'online',
            'nama_pembeli' => 'Pelanggan Gaji',
            'telepon_pembeli' => '081234567890',
            'subtotal' => $total,
            'total' => $total,
            'metode_bayar' => 'qris',
            'status_pembayaran' => 'lunas',
            'status_pesanan' => 'selesai',
        ]);

        return tap($pesanan, fn (Pesanan $item) => $item->forceFill(['created_at' => $tanggal])->save());
    }
}
