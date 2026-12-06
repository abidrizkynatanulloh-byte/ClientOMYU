<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Resep;
use App\Models\VarianProduk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class LaporanLabaRugiTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function pembuangan_bahan_tercatat_sebagai_kerugian_di_laporan_laba_rugi(): void
    {
        $admin = $this->admin();
        $staf = $this->staf();
        $bahan = $this->bahan(stok: 5000, biayaRataRata: 25);

        $sebelum = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk();

        $totalKerugianSebelum = (float) $sebelum->viewData('totalKerugianBahan');
        $labaBersihSebelum = (float) $sebelum->viewData('labaBersih');

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pembuangan'), [
                'bahan_id' => $bahan->id,
                'jumlah_buang' => 1,
                'satuan_input' => 'kg',
                'alasan' => 'Buah busuk terkena jamur',
            ])
            ->assertRedirect();

        $catatan = DB::table('pergerakan_stok')
            ->where('bahan_id', $bahan->id)
            ->where('jenis', 'rusak')
            ->first();

        $this->assertNotNull($catatan, 'Pembuangan harus tercatat di pergerakan_stok.');
        $this->assertSame(-1000.0, (float) $catatan->jumlah, 'Pembuangan 1 kg dengan rendemen 100% mengurangi 1.000 g.');
        $this->assertSame(25000.0, (float) $catatan->nilai, 'Nilai kerugian = 1.000 g x Rp 25 = Rp 25.000.');

        $sesudah = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk()
            ->assertSee('Kerugian Bahan (Pembuangan & Selisih Stok)')
            ->assertSee($bahan->nama)
            ->assertSee('Rp 25.000')
            ->assertSee('Buah busuk terkena jamur');

        $this->assertEqualsWithDelta(
            $totalKerugianSebelum + 25000,
            (float) $sesudah->viewData('totalKerugianBahan'),
            0.01,
            'Total kerugian bahan harus bertambah sesuai nilai pembuangan.'
        );

        $this->assertEqualsWithDelta(
            $labaBersihSebelum - 25000,
            (float) $sesudah->viewData('labaBersih'),
            0.01,
            'Laba bersih harus berkurang sebesar nilai pembuangan.'
        );
    }

    #[Test]
    public function selisih_audit_opname_negatif_tercatat_sebagai_kerugian_di_laporan_laba_rugi(): void
    {
        $admin = $this->admin();
        $staf = $this->staf();
        $bahan = $this->bahan(stok: 5000, biayaRataRata: 25);

        $sebelum = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk();

        $totalKerugianSebelum = (float) $sebelum->viewData('totalKerugianBahan');
        $labaBersihSebelum = (float) $sebelum->viewData('labaBersih');

        // Stok sistem 5.000 g, fisik hanya 3 kg = 3.000 g (rendemen 100%).
        // Selisih -2.000 g x Rp 25 = kerugian Rp 50.000.
        $this->actingAs($staf)
            ->post(route('panel.staf.stok.audit', $bahan->id), [
                'stok_fisik' => 3,
                'satuan_input' => 'kg',
                'catatan' => 'Hitung ulang fisik, ada yang susut',
            ])
            ->assertRedirect();

        $catatan = DB::table('pergerakan_stok')
            ->where('bahan_id', $bahan->id)
            ->where('jenis', 'opname')
            ->first();

        $this->assertNotNull($catatan, 'Audit opname harus tercatat di pergerakan_stok.');
        $this->assertSame(-2000.0, (float) $catatan->jumlah, 'Selisih opname = 3.000 g - 5.000 g = -2.000 g.');
        $this->assertSame(50000.0, (float) $catatan->nilai, 'Nilai kerugian = 2.000 g x Rp 25 = Rp 50.000.');

        $sesudah = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk()
            ->assertSee('Kerugian Bahan (Pembuangan & Selisih Stok)')
            ->assertSee('selisih opname')
            ->assertSee($bahan->nama)
            ->assertSee('Rp 50.000')
            ->assertSee('Hitung ulang fisik, ada yang susut');

        $this->assertEqualsWithDelta(
            $totalKerugianSebelum + 50000,
            (float) $sesudah->viewData('totalKerugianBahan'),
            0.01,
            'Total kerugian harus bertambah dari selisih opname.'
        );

        $this->assertEqualsWithDelta(
            $labaBersihSebelum - 50000,
            (float) $sesudah->viewData('labaBersih'),
            0.01,
            'Laba bersih harus berkurang sebesar selisih opname.'
        );
    }

    #[Test]
    public function selisih_audit_positif_tidak_dihitung_sebagai_kerugian(): void
    {
        $admin = $this->admin();
        $staf = $this->staf();
        $bahan = $this->bahan(stok: 2000, biayaRataRata: 25);

        $sebelum = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk();

        $totalKerugianSebelum = (float) $sebelum->viewData('totalKerugianBahan');

        // Fisik 5 kg = 5.000 g, lebih banyak dari sistem 2.000 g (selisih +3.000 g).
        $this->actingAs($staf)
            ->post(route('panel.staf.stok.audit', $bahan->id), [
                'stok_fisik' => 5,
                'satuan_input' => 'kg',
                'catatan' => 'Stok fisik lebih banyak dari catatan',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk()
            ->assertViewHas('totalKerugianBahan', fn ($nilai) => abs((float) $nilai - $totalKerugianSebelum) < 0.01);
    }

    #[Test]
    public function kerugian_lama_tanpa_nilai_terekam_tetap_dihitung_dari_biaya_saat_itu(): void
    {
        $admin = $this->admin();
        $bahan = $this->bahan(stok: 0, biayaRataRata: 100);

        $sebelum = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi', ['bulan' => now()->month, 'tahun' => now()->year]))
            ->assertOk();

        $totalKerugianSebelum = (float) $sebelum->viewData('totalKerugianBahan');

        DB::table('pergerakan_stok')->insert([
            'bahan_id' => $bahan->id,
            'jenis' => 'rusak',
            'jumlah' => -500,
            'nilai' => 0,
            'stok_setelah' => 0,
            'biaya_rata_rata_setelah' => 20,
            'rujukan_tipe' => 'pembuangan',
            'rujukan_id' => null,
            'pengguna_id' => $admin->id,
            'alasan' => 'Data pembuangan lama',
            'created_at' => now(),
        ]);

        $sesudah = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi', ['bulan' => now()->month, 'tahun' => now()->year]))
            ->assertOk();

        $this->assertEqualsWithDelta(
            $totalKerugianSebelum + 10000,
            (float) $sesudah->viewData('totalKerugianBahan'),
            0.01,
            'Catatan lama tanpa nilai harus dihitung dari 500 g x Rp 20 = Rp 10.000.'
        );
    }

    #[Test]
    public function gagal_racik_produk_tercatat_sebagai_kerugian_di_laporan_laba_rugi(): void
    {
        $admin = $this->admin();
        $staf = $this->staf();
        $bahan = $this->bahan(stok: 5000, biayaRataRata: 25);
        $produk = $this->produkDenganResep($bahan, 100);

        $sebelum = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk();

        $totalProdukSebelum = (float) $sebelum->viewData('totalKerugianProduk');
        $labaBersihSebelum = (float) $sebelum->viewData('labaBersih');

        $this->actingAs($staf)
            ->post(route('panel.staf.produksi.catat-gagal'), [
                'tipe_item' => 'produk',
                'item_id' => $produk->id,
                'jumlah' => 2,
                'satuan' => 'cup',
                'alasan' => 'Tumpah saat penuangan',
            ])
            ->assertRedirect();

        $catatan = DB::table('kerugian_produk')
            ->where('produk_id', $produk->id)
            ->first();

        $this->assertNotNull($catatan, 'Waste produk harus tercatat sebagai kerugian produk.');
        $this->assertSame(5000, (int) $catatan->nilai, 'HPP 2 cup = 2 x (100 g x Rp 25) = Rp 5.000.');

        $sesudah = $this->actingAs($admin)
            ->get(route('panel.admin.keuangan.laba_rugi'))
            ->assertOk()
            ->assertSee('Kerugian Produk Jadi (Gagal Racik / Waste)')
            ->assertSee('Tumpah saat penuangan')
            ->assertSee('Rp 5.000');

        $this->assertEqualsWithDelta(
            $totalProdukSebelum + 5000,
            (float) $sesudah->viewData('totalKerugianProduk'),
            0.01,
            'Total kerugian produk harus bertambah sebesar nilai HPP waste.'
        );

        $this->assertEqualsWithDelta(
            $labaBersihSebelum - 5000,
            (float) $sesudah->viewData('labaBersih'),
            0.01,
            'Laba bersih harus berkurang sebesar kerugian produk.'
        );
    }

    private function bahan(float $stok, float $biayaRataRata): Bahan
    {
        Bahan::query()->update(['aktif' => 0]);

        return Bahan::create([
            'nama' => 'Bahan Laba Rugi '.Str::upper(Str::random(6)),
            'jenis' => 'buah',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 0,
            'stok' => $stok,
            'biaya_rata_rata' => $biayaRataRata,
            'aktif' => true,
        ]);
    }

    private function produkDenganResep(Bahan $bahan, float $takaran): Produk
    {
        $nama = 'Jus Waste '.Str::upper(Str::random(6));

        $produk = Produk::create([
            'nama' => $nama,
            'slug' => Str::slug($nama).'-'.Str::lower(Str::random(5)),
            'harga' => 10000,
            'stok' => 10,
            'aktif' => true,
        ]);

        $varian = VarianProduk::create([
            'produk_id' => $produk->id,
            'nama' => 'Reguler',
            'harga' => 10000,
            'aktif' => true,
        ]);

        $resep = Resep::create([
            'varian_id' => $varian->id,
            'versi' => 1,
            'berlaku_mulai' => now(),
            'aktif' => true,
        ]);

        $resep->bahanList()->sync([$bahan->id => ['takaran' => $takaran]]);

        return $produk;
    }

    private function staf(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Laba Rugi '.Str::upper(Str::random(5)),
            'email' => 'staf-laba-rugi-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
            'bisa_lihat_hpp' => false,
        ]);
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Laba Rugi '.Str::upper(Str::random(5)),
            'email' => 'admin-laba-rugi-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
            'bisa_lihat_hpp' => true,
        ]);
    }
}
