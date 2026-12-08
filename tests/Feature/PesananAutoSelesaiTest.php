<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class PesananAutoSelesaiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    #[Test]
    public function checkout_menyimpan_jadwal_pengambilan_dari_tanggal_dan_rentang_jam(): void
    {
        $produk = $this->produk('Jus Jadwal', 15000);
        $kunci = $produk->id.'_0';

        $this->withSession(['keranjang' => [
            $kunci => [
                'produk_id' => $produk->id,
                'varian_id' => null,
                'nama_produk' => $produk->nama,
                'nama_varian' => 'Reguler',
                'harga' => 15000,
                'qty' => 1,
                'catatan' => '-',
                'detail_mix' => null,
            ],
        ]])
            ->post(route('pelanggan.checkout.proses'), [
                'nama_pembeli' => 'Pembeli Jadwal',
                'telepon_pembeli' => '081234567890',
                'tanggal_ambil' => '2026-12-10',
                'jam_ambil' => '13.00-14.00 WIB',
                'metode_bayar' => 'bayar_ditempat',
                'pilih' => [$kunci],
            ])
            ->assertRedirect();

        $pesanan = Pesanan::where('nama_pembeli', 'Pembeli Jadwal')->firstOrFail();

        $this->assertSame('2026-12-10 13:00:00', $pesanan->jadwal_ambil_mulai?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-10 14:00:00', $pesanan->jadwal_ambil_selesai?->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function pesanan_siap_diambil_yang_lewat_jadwal_otomatis_selesai(): void
    {
        Carbon::setTestNow('2026-12-10 16:00:00');
        $this->bersihkanPesananSiapDiambilLama();

        $pesanan = $this->pesananSiapAmbil(
            jadwalSelesai: now()->subHours(3),
            dibuatPada: now()->subHours(5),
        );

        $jumlah = Pesanan::selesaikanYangLewatJadwal();

        $this->assertSame(1, $jumlah);

        $pesanan->refresh();
        $this->assertSame('selesai', $pesanan->status_pesanan);
        $this->assertNotNull($pesanan->diselesaikan_pada);

        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'penyelesaian_otomatis',
            'id_objek' => $pesanan->id,
            'pengguna_id' => null,
        ]);
    }

    #[Test]
    public function pesanan_yang_masih_dalam_tenggang_atau_belum_lewat_jadwal_tidak_diselesaikan(): void
    {
        Carbon::setTestNow('2026-12-10 16:00:00');
        $this->bersihkanPesananSiapDiambilLama();

        $masihTenggang = $this->pesananSiapAmbil(jadwalSelesai: now()->subMinutes(30));
        $belumLewat = $this->pesananSiapAmbil(jadwalSelesai: now()->addHour());

        $jumlah = Pesanan::selesaikanYangLewatJadwal();

        $this->assertSame(0, $jumlah);
        $this->assertSame('siap_diambil', $masihTenggang->refresh()->status_pesanan);
        $this->assertSame('siap_diambil', $belumLewat->refresh()->status_pesanan);
    }

    #[Test]
    public function pesanan_lama_tanpa_jadwal_diselesaikan_setelah_sehari(): void
    {
        Carbon::setTestNow('2026-12-10 16:00:00');
        $this->bersihkanPesananSiapDiambilLama();

        $lama = $this->pesananSiapAmbil(jadwalSelesai: null, dibuatPada: now()->subHours(30));
        $baru = $this->pesananSiapAmbil(jadwalSelesai: null, dibuatPada: now()->subHours(2));

        $jumlah = Pesanan::selesaikanYangLewatJadwal();

        $this->assertSame(1, $jumlah);
        $this->assertSame('selesai', $lama->refresh()->status_pesanan);
        $this->assertSame('siap_diambil', $baru->refresh()->status_pesanan);
    }

    #[Test]
    public function perintah_artisan_menyelesaikan_pesanan_yang_lewat_jadwal(): void
    {
        Carbon::setTestNow('2026-12-10 16:00:00');
        $this->bersihkanPesananSiapDiambilLama();

        $pesanan = $this->pesananSiapAmbil(jadwalSelesai: now()->subHours(3));

        $this->artisan('pesanan:auto-selesai')
            ->expectsOutput('Pesanan otomatis diselesaikan: 1')
            ->assertSuccessful();

        $this->assertSame('selesai', $pesanan->refresh()->status_pesanan);
    }

    private function bersihkanPesananSiapDiambilLama(): void
    {
        // Database lokal dipakai bersama test lain dan tidak ikut rollback,
        // jadi netralkan pesanan yang sudah ada agar hitungan test akurat.
        Pesanan::where('status_pesanan', 'siap_diambil')->update([
            'status_pesanan' => 'selesai',
            'diselesaikan_pada' => now(),
        ]);
    }

    private function pesananSiapAmbil(?Carbon $jadwalSelesai, ?Carbon $dibuatPada = null): Pesanan
    {
        $pesanan = Pesanan::create([
            'kode_pesanan' => 'TEST-'.Str::upper(Str::random(8)),
            'token_akses' => hash('sha256', Str::random(32)),
            'nama_pembeli' => 'Pembeli Auto '.Str::upper(Str::random(4)),
            'telepon_pembeli' => '081234567890',
            'subtotal' => 15000,
            'ongkir' => 0,
            'total' => 15000,
            'metode_bayar' => 'bayar_ditempat',
            'status_pembayaran' => 'lunas',
            'status_pesanan' => 'siap_diambil',
            'jadwal_ambil_mulai' => $jadwalSelesai?->copy()->subHour(),
            'jadwal_ambil_selesai' => $jadwalSelesai,
        ]);

        if ($dibuatPada) {
            $pesanan->forceFill(['created_at' => $dibuatPada])->saveQuietly();
        }

        return $pesanan;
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
}
