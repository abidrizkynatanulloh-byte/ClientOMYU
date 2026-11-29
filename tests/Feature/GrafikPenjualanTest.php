<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\Pesanan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class GrafikPenjualanTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function dashboard_menampilkan_grafik_dengan_filter_harian_secara_default(): void
    {
        $admin = $this->admin();
        $hariIni = today();
        $kemarin = today()->subDay();

        $this->pesananSelesai(25000, $hariIni);
        $this->pesananSelesai(15000, $kemarin);
        $this->pesananSelesai(999999, $hariIni, 'dibatalkan');

        $respons = $this->actingAs($admin)->get(route('panel.admin.beranda'));

        $respons->assertOk()
            ->assertSee('Tren Penjualan')
            ->assertSee('id="grafikPenjualan"', false)
            ->assertSee('Mingguan')
            ->assertSee('Bulanan')
            ->assertSee('Tahunan')
            ->assertViewHas('periode', 'harian')
            ->assertViewHas('bulan', now()->month)
            ->assertViewHas('tahun', now()->year);

        $grafik = $respons->viewData('grafikPenjualan');

        $this->assertSame(25000, $grafik->firstWhere('kunci', $hariIni->format('Y-m-d'))['total']);
        $this->assertSame(15000, $grafik->firstWhere('kunci', $kemarin->format('Y-m-d'))['total']);
        $this->assertSame(40000, $grafik->sum('total'));
    }

    #[Test]
    #[DataProvider('periodePenjualan')]
    public function dashboard_mengelompokkan_penjualan_berdasarkan_periode(string $periode, string $kunci, Carbon $tanggal): void
    {
        $admin = $this->admin();

        $this->pesananSelesai(37500, $tanggal);
        $this->pesananSelesai(12500, $tanggal->copy()->addHour());

        $respons = $this->actingAs($admin)->get(route('panel.admin.beranda', ['periode' => $periode]));

        $respons->assertOk()
            ->assertViewHas('periode', $periode);

        $this->assertSame(50000, $respons->viewData('grafikPenjualan')->firstWhere('kunci', $kunci)['total']);
    }

    #[Test]
    public function dashboard_menggunakan_bulan_dan_tahun_pilihan_serta_menyimpannya_di_filter(): void
    {
        $admin = $this->admin();

        $this->pesananSelesai(20000, Carbon::create(2025, 1, 15));
        $this->pesananSelesai(30000, Carbon::create(2025, 2, 15));

        $respons = $this->actingAs($admin)->get(route('panel.admin.beranda', [
            'periode' => 'harian',
            'bulan' => 1,
            'tahun' => 2025,
        ]));

        $respons->assertOk()
            ->assertViewHas('bulan', 1)
            ->assertViewHas('tahun', 2025)
            ->assertSee('bulan=1', false)
            ->assertSee('tahun=2025', false);

        $grafik = $respons->viewData('grafikPenjualan');

        $this->assertSame(20000, $grafik->firstWhere('kunci', '2025-01-15')['total']);
        $this->assertNull($grafik->firstWhere('kunci', '2025-02-15'));
        $this->assertSame(20000, $grafik->sum('total'));
    }

    #[Test]
    public function dashboard_memakai_tahun_pilihan_untuk_grafik_tahunan(): void
    {
        $admin = $this->admin();

        $this->pesananSelesai(10000, Carbon::create(2022, 6, 15));
        $this->pesananSelesai(5000, Carbon::create(2021, 6, 15));

        $respons = $this->actingAs($admin)->get(route('panel.admin.beranda', [
            'periode' => 'tahunan',
            'bulan' => 6,
            'tahun' => 2022,
        ]));

        $respons->assertOk();

        $grafik = $respons->viewData('grafikPenjualan');

        $this->assertSame(10000, $grafik->firstWhere('kunci', '2022')['total']);
        $this->assertSame(5000, $grafik->firstWhere('kunci', '2021')['total']);
        $this->assertNull($grafik->firstWhere('kunci', '2023'));
    }

    #[Test]
    #[DataProvider('filterTidakValid')]
    public function dashboard_menolak_filter_bulan_atau_tahun_tidak_valid(string $nama, int $nilai): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('panel.admin.beranda', [$nama => $nilai]))
            ->assertRedirect()
            ->assertSessionHasErrors($nama);
    }

    /** @return array<string, array{string, int}> */
    public static function filterTidakValid(): array
    {
        return [
            'bulan di luar rentang' => ['bulan', 13],
            'tahun di luar rentang' => ['tahun', 2019],
        ];
    }

    /** @return array<string, array{string, string, Carbon}> */
    public static function periodePenjualan(): array
    {
        $mingguIni = today()->startOfWeek(Carbon::MONDAY);
        $bulanIni = today()->startOfMonth();
        $tahunIni = today()->startOfYear();

        return [
            'mingguan' => [
                'mingguan',
                $mingguIni->isoWeekYear().'-'.str_pad((string) $mingguIni->isoWeek(), 2, '0', STR_PAD_LEFT),
                $mingguIni,
            ],
            'bulanan' => ['bulanan', $bulanIni->format('Y-m'), $bulanIni],
            'tahunan' => ['tahunan', $tahunIni->format('Y'), $tahunIni],
        ];
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Grafik '.Str::upper(Str::random(5)),
            'email' => 'admin-grafik-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
        ]);
    }

    private function pesananSelesai(int $total, Carbon $tanggal, string $status = 'selesai'): Pesanan
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'GRAF'.Str::upper(Str::random(8)),
            'token_akses' => hash('sha256', Str::random(32)),
            'jenis' => 'online',
            'nama_pembeli' => 'Pelanggan Grafik',
            'telepon_pembeli' => '081234567890',
            'subtotal' => $total,
            'total' => $total,
            'metode_bayar' => 'qris',
            'status_pembayaran' => 'lunas',
            'status_pesanan' => $status,
        ]);

        return tap($pesanan, fn (Pesanan $item) => $item->forceFill(['created_at' => $tanggal])->save());
    }
}
