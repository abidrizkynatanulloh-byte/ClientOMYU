<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class ValidasiBahanTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function nama_bahan_kembar_menampilkan_pesan_indonesia_saat_menambah(): void
    {
        $admin = $this->admin();
        $nama = 'Bahan Kembar '.Str::upper(Str::random(6));

        Bahan::create($this->atributBahan($nama));

        $this->actingAs($admin)
            ->post(route('panel.admin.bahan.store'), $this->atributBahan($nama) + [
                'stok_awal' => 0,
                'harga_beli' => 0,
            ])
            ->assertSessionHasErrors([
                'nama' => 'Nama bahan sudah terdaftar. Gunakan nama lain.',
            ])
            ->assertRedirect();

        $this->assertSame(1, Bahan::where('nama', $nama)->count(), 'Nama kembar tidak boleh menambah baris baru.');
    }

    #[Test]
    public function nama_bahan_kembar_menampilkan_pesan_indonesia_saat_mengubah(): void
    {
        $admin = $this->admin();
        $namaLama = 'Bahan Lama '.Str::upper(Str::random(6));
        $namaBaru = 'Bahan Baru '.Str::upper(Str::random(6));

        Bahan::create($this->atributBahan($namaLama));
        $bahan = Bahan::create($this->atributBahan($namaBaru));

        $this->actingAs($admin)
            ->put(route('panel.admin.bahan.update', $bahan->id), $this->atributBahan($namaLama) + [
                'aktif' => 1,
                'harga_beli' => 0,
            ])
            ->assertSessionHasErrors([
                'nama' => 'Nama bahan sudah terdaftar. Gunakan nama lain.',
            ])
            ->assertRedirect();

        $this->assertSame($namaBaru, $bahan->fresh()->nama);
    }

    #[Test]
    public function nama_bahan_yang_sudah_dihapus_bisa_dipakai_lagi_tanpa_menghapus_riwayat(): void
    {
        $admin = $this->admin();
        $nama = 'Belimbing '.Str::upper(Str::random(6));
        $bahanLama = Bahan::create($this->atributBahan($nama));

        $this->actingAs($admin)
            ->delete(route('panel.admin.bahan.destroy', $bahanLama->id))
            ->assertRedirect();

        // Baris lama tetap ada untuk riwayat, tetapi tidak tampil di daftar.
        $this->assertSoftDeleted('bahan', ['id' => $bahanLama->id]);
        $this->assertSame(0, Bahan::where('nama', $nama)->count());
        $this->assertSame(1, Bahan::withTrashed()->where('nama', $nama)->count());

        // Nama yang sama boleh didaftarkan lagi sebagai bahan baru.
        $this->actingAs($admin)
            ->post(route('panel.admin.bahan.store'), $this->atributBahan($nama) + [
                'stok_awal' => 0,
                'harga_beli' => 0,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.admin.bahan.index'));

        $this->assertSame(1, Bahan::where('nama', $nama)->count(), 'Bahan baru dengan nama sama harus aktif.');
        $this->assertSame(2, Bahan::withTrashed()->where('nama', $nama)->count(), 'Baris lama tetap disimpan untuk riwayat.');
    }

    #[Test]
    public function mengubah_bahan_boleh_memakai_nama_bahan_yang_sudah_dihapus(): void
    {
        $admin = $this->admin();
        $namaDihapus = 'Nama Dihapus '.Str::upper(Str::random(6));
        $namaBaru = 'Nama Baru '.Str::upper(Str::random(6));

        $bahanDihapus = Bahan::create($this->atributBahan($namaDihapus));
        $bahanDihapus->delete();

        $bahan = Bahan::create($this->atributBahan($namaBaru));

        $this->actingAs($admin)
            ->put(route('panel.admin.bahan.update', $bahan->id), $this->atributBahan($namaDihapus) + [
                'aktif' => 1,
                'harga_beli' => 0,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.admin.bahan.index'));

        $this->assertSame($namaDihapus, $bahan->fresh()->nama);
    }

    /**
     * @return array<string, mixed>
     */
    private function atributBahan(string $nama): array
    {
        return [
            'nama' => $nama,
            'jenis' => 'buah',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 0,
            'stok' => 0,
            'stok_dicadangkan' => 0,
            'biaya_rata_rata' => 0,
            'aktif' => true,
        ];
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Validasi '.Str::upper(Str::random(5)),
            'email' => 'admin-validasi-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
            'bisa_lihat_hpp' => true,
        ]);
    }
}
