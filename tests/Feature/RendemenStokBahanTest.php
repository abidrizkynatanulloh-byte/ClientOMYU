<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class RendemenStokBahanTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function stok_awal_buah_dikonversi_sesuai_rendemen_saat_owner_menambah_bahan(): void
    {
        $admin = $this->admin();
        $nama = 'Semangka Rendemen '.Str::upper(Str::random(6));

        $this->actingAs($admin)
            ->post(route('panel.admin.bahan.store'), [
                'nama' => $nama,
                'jenis' => 'buah',
                'satuan_dasar' => 'g',
                'satuan_beli' => 'kg',
                'konversi' => 1000,
                'rendemen_standar' => 60,
                'batas_minimum' => 500,
                'stok_awal' => 1000,
                'harga_beli' => 15000,
            ])
            ->assertRedirect(route('panel.admin.bahan.index'));

        $bahan = Bahan::where('nama', $nama)->firstOrFail();

        $this->assertSame(600.0, (float) $bahan->stok, 'Stok 1 kg dengan rendemen 60% harus tercatat 600 g siap pakai.');
        $this->assertSame(25.0, (float) $bahan->biaya_rata_rata, 'Biaya per gram siap pakai harus menyesuaikan rendemen.');
        $this->assertSame(15000.0, (float) $bahan->harga_beli, 'Harga beli per kg tetap sama seperti yang diinput.');
    }

    #[Test]
    public function stok_awal_bahan_non_buah_tidak_berubah_karena_rendemen_100_persen(): void
    {
        $admin = $this->admin();
        $nama = 'Gula Rendemen '.Str::upper(Str::random(6));

        $this->actingAs($admin)
            ->post(route('panel.admin.bahan.store'), [
                'nama' => $nama,
                'jenis' => 'bahan_lain',
                'satuan_dasar' => 'g',
                'satuan_beli' => 'kg',
                'konversi' => 1000,
                'rendemen_standar' => 100,
                'batas_minimum' => 100,
                'stok_awal' => 1000,
                'harga_beli' => 20000,
            ])
            ->assertRedirect(route('panel.admin.bahan.index'));

        $bahan = Bahan::where('nama', $nama)->firstOrFail();

        $this->assertSame(1000.0, (float) $bahan->stok);
        $this->assertSame(20.0, (float) $bahan->biaya_rata_rata);
    }

    #[Test]
    public function pasokan_staf_menambah_stok_siap_pakai_setelah_rendemen(): void
    {
        $staf = $this->staf();
        $bahan = $this->bahan(rendemen: 60);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pasokan'), [
                'bahan_id' => $bahan->id,
                'jumlah_masuk' => 1,
                'satuan_input' => 'kg',
                'total_harga' => 15000,
                'catatan' => 'Supplier Buah Segar',
            ])
            ->assertRedirect();

        $bahan->refresh();

        $this->assertSame(600.0, (float) $bahan->stok, 'Pasokan 1 kg dengan rendemen 60% harus menambah 600 g stok siap pakai.');
        $this->assertSame(25.0, (float) $bahan->biaya_rata_rata);
        $this->assertSame(600.0, (float) DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->value('jumlah'));
        $this->assertSame(15000.0, (float) DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->value('nilai'));
    }

    #[Test]
    public function pasokan_tanpa_total_harga_memakai_biaya_per_stok_siap_pakai(): void
    {
        $staf = $this->staf();
        $bahan = $this->bahan(rendemen: 60, biayaRataRata: 25);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pasokan'), [
                'bahan_id' => $bahan->id,
                'jumlah_masuk' => 1,
                'satuan_input' => 'kg',
                'catatan' => 'Supplier Buah Segar',
            ])
            ->assertRedirect();

        $this->assertSame(600.0, (float) $bahan->fresh()->stok);
        $this->assertSame(15000.0, (float) DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->value('nilai'));
    }

    #[Test]
    public function audit_bahan_mengonversi_stok_fisik_dengan_rendemen_bahan(): void
    {
        $staf = $this->staf();
        $bahan = $this->bahan(rendemen: 60);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.audit', $bahan->id), [
                'stok_fisik' => 1,
                'satuan_input' => 'kg',
                'catatan' => 'Opname semangka utuh',
            ])
            ->assertRedirect();

        $bahan->refresh();

        $this->assertSame(600.0, (float) $bahan->stok, 'Audit 1 kg fisik dengan rendemen 60% harus menjadi 600 g siap pakai.');
        $this->assertSame(600.0, (float) DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->value('jumlah'));
    }

    #[Test]
    public function pembuangan_bahan_mengurangi_stok_siap_pakai_setelah_rendemen(): void
    {
        $staf = $this->staf();
        $bahan = $this->bahan(rendemen: 60, stok: 1000);

        $this->actingAs($staf)
            ->post(route('panel.staf.stok.pembuangan'), [
                'bahan_id' => $bahan->id,
                'jumlah_buang' => 1,
                'satuan_input' => 'kg',
                'alasan' => 'Buah berjamur',
            ])
            ->assertRedirect();

        $bahan->refresh();

        $this->assertSame(400.0, (float) $bahan->stok, 'Membuang 1 kg fisik dengan rendemen 60% harus mengurangi 600 g stok siap pakai.');
        $this->assertSame(-600.0, (float) DB::table('pergerakan_stok')->where('bahan_id', $bahan->id)->value('jumlah'));
    }

    #[Test]
    public function stok_fisik_setara_mengembalikan_berat_utuh_dari_stok_siap_pakai(): void
    {
        $bahan = $this->bahan(rendemen: 60, stok: 600);

        $this->assertSame(1000.0, (float) $bahan->stok_fisik_setara);
    }

    private function bahan(int $rendemen = 60, float $biayaRataRata = 15, float $stok = 0): Bahan
    {
        Bahan::query()->update(['aktif' => 0]);

        return Bahan::create([
            'nama' => 'Bahan Rendemen '.Str::upper(Str::random(6)),
            'jenis' => 'buah',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => $rendemen,
            'batas_minimum' => 0,
            'stok' => $stok,
            'biaya_rata_rata' => $biayaRataRata,
            'aktif' => true,
        ]);
    }

    private function staf(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Rendemen '.Str::upper(Str::random(5)),
            'email' => 'staf-rendemen-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'karyawan',
            'aktif' => true,
            'bisa_lihat_hpp' => false,
        ]);
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Rendemen '.Str::upper(Str::random(5)),
            'email' => 'admin-rendemen-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
            'bisa_lihat_hpp' => true,
        ]);
    }
}
