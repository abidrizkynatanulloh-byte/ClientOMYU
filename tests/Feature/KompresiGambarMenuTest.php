<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Pengguna;
use App\Models\Produk;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class KompresiGambarMenuTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function gambar_menu_yang_diupload_otomatis_dikompres_menjadi_webp_di_bawah_200_kb(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $bahan = $this->bahan();
        $nama = 'Jus Kompres '.Str::upper(Str::random(6));
        $pathGambar = $this->gambarBesar();

        $this->assertGreaterThan(200 * 1024, filesize($pathGambar));

        try {
            $this->actingAs($admin)
                ->post(route('panel.admin.menu.store'), [
                    'nama' => $nama,
                    'kategori_nama' => 'Jus Buah',
                    'harga' => 12000,
                    'berat_gram' => 250,
                    'aktif' => 1,
                    'varians' => [
                        ['id' => '', 'nama' => 'Reguler', 'harga' => 12000],
                    ],
                    'resep_bahan' => [
                        ['bahan_id' => $bahan->id, 'takaran' => 100],
                    ],
                    'gambar' => new UploadedFile($pathGambar, 'foto-menu.jpg', 'image/jpeg', null, true),
                ])
                ->assertRedirect(route('panel.admin.menu.index'))
                ->assertSessionHasNoErrors();
        } finally {
            @unlink($pathGambar);
        }

        $produk = Produk::where('nama', $nama)->firstOrFail();

        $this->assertStringEndsWith('.webp', $produk->gambar);
        Storage::disk('public')->assertExists($produk->gambar);
        $this->assertLessThanOrEqual(200 * 1024, Storage::disk('public')->size($produk->gambar));
        $this->assertSame('image/webp', getimagesize(Storage::disk('public')->path($produk->gambar))['mime']);
    }

    private function gambarBesar(int $lebar = 2400, int $tinggi = 1600): string
    {
        $kanvas = imagecreatetruecolor($lebar, $tinggi);

        for ($i = 0; $i < 4000; $i++) {
            $warna = imagecolorallocate($kanvas, random_int(0, 255), random_int(0, 255), random_int(0, 255));
            $x1 = random_int(0, $lebar - 1);
            $y1 = random_int(0, $tinggi - 1);

            imagefilledrectangle(
                $kanvas,
                $x1,
                $y1,
                min($lebar - 1, $x1 + random_int(1, 120)),
                min($tinggi - 1, $y1 + random_int(1, 120)),
                $warna
            );
        }

        $path = tempnam(sys_get_temp_dir(), 'uji-menu-');
        imagejpeg($kanvas, $path, 95);
        imagedestroy($kanvas);

        return $path;
    }

    private function admin(): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Admin Kompres '.Str::upper(Str::random(5)),
            'email' => 'admin-kompres-'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => 'rahasia123',
            'peran' => 'admin',
            'aktif' => true,
            'bisa_lihat_hpp' => true,
        ]);
    }

    private function bahan(): Bahan
    {
        Bahan::query()->update(['aktif' => 0]);

        return Bahan::create([
            'nama' => 'Bahan Kompres '.Str::upper(Str::random(6)),
            'jenis' => 'buah',
            'satuan_dasar' => 'g',
            'satuan_beli' => 'kg',
            'konversi' => 1000,
            'rendemen_standar' => 100,
            'batas_minimum' => 0,
            'stok' => 5000,
            'biaya_rata_rata' => 10,
            'aktif' => true,
        ]);
    }
}
