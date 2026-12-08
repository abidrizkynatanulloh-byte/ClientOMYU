<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class ProfilStafTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function staf_dapat_membuka_halaman_profil_aktivitas_dan_bantuan(): void
    {
        $staf = $this->staf('passwordlama123');

        $this->actingAs($staf)
            ->get(route('panel.staf.profil.index'))
            ->assertOk()
            ->assertSee($staf->nama)
            ->assertSee($staf->email);

        $this->actingAs($staf)
            ->get(route('panel.staf.aktivitas.index'))
            ->assertOk()
            ->assertSee('Riwayat Aktivitas');

        $this->actingAs($staf)
            ->get(route('panel.staf.bantuan.index'))
            ->assertOk();
    }

    #[Test]
    public function staf_dapat_mengubah_password_dengan_password_lama_yang_benar_dan_tercatat_di_log(): void
    {
        $staf = $this->staf('passwordlama123');

        $response = $this->actingAs($staf)
            ->from(route('panel.staf.profil.index'))
            ->post(route('panel.staf.profil.password'), [
                'password_lama' => 'passwordlama123',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ]);

        $response->assertRedirect(route('panel.staf.profil.index'))
            ->assertSessionHas('sukses');

        $this->assertTrue(Hash::check('passwordbaru123', $staf->fresh()->password));
        $this->assertDatabaseHas('log_aktivitas', [
            'pengguna_id' => $staf->id,
            'aksi' => 'ubah_password',
            'tipe_objek' => 'pengguna',
            'id_objek' => $staf->id,
        ]);
    }

    #[Test]
    public function ubah_password_ditolak_jika_password_lama_salah_atau_password_baru_terlalu_pendek(): void
    {
        $staf = $this->staf('passwordlama123');

        $this->actingAs($staf)
            ->from(route('panel.staf.profil.index'))
            ->post(route('panel.staf.profil.password'), [
                'password_lama' => 'bukan-password-lama',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('panel.staf.profil.index'))
            ->assertSessionHas('error');

        $this->actingAs($staf)
            ->from(route('panel.staf.profil.index'))
            ->post(route('panel.staf.profil.password'), [
                'password_lama' => 'passwordlama123',
                'password' => 'pendek',
                'password_confirmation' => 'pendek',
            ])
            ->assertRedirect(route('panel.staf.profil.index'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('passwordlama123', $staf->fresh()->password));
    }

    #[Test]
    public function staf_dapat_mengunggah_dan_menghapus_foto_profil(): void
    {
        Storage::fake('public');
        $staf = $this->staf('passwordlama123');
        $foto = UploadedFile::fake()->image('profil.jpg', 200, 200);

        $this->actingAs($staf)
            ->from(route('panel.staf.profil.index'))
            ->post(route('panel.staf.profil.foto'), [
                'foto' => $foto,
            ])
            ->assertRedirect(route('panel.staf.profil.index'))
            ->assertSessionHas('sukses');

        $pathTersimpan = $staf->fresh()->foto;
        $this->assertNotNull($pathTersimpan);
        Storage::disk('public')->assertExists($pathTersimpan);
        $this->assertDatabaseHas('log_aktivitas', [
            'pengguna_id' => $staf->id,
            'aksi' => 'ubah_foto_profil',
        ]);

        $this->actingAs($staf)
            ->from(route('panel.staf.profil.index'))
            ->post(route('panel.staf.profil.foto'), [
                'hapus_foto' => '1',
            ])
            ->assertRedirect(route('panel.staf.profil.index'))
            ->assertSessionHas('sukses');

        $this->assertNull($staf->fresh()->foto);
        Storage::disk('public')->assertMissing($pathTersimpan);
        $this->assertDatabaseHas('log_aktivitas', [
            'pengguna_id' => $staf->id,
            'aksi' => 'hapus_foto_profil',
        ]);
    }

    #[Test]
    public function halaman_aktivitas_memfilter_log_berdasarkan_aksi_tanggal_dan_kata_kunci(): void
    {
        $staf = $this->staf('passwordlama123');
        $kataKunciUnik = 'AUDIT-'.Str::upper(Str::random(6));

        LogAktivitas::create([
            'pengguna_id' => $staf->id,
            'aksi' => 'audit_stok_bahan',
            'tipe_objek' => 'bahan',
            'id_objek' => 1,
            'deskripsi' => 'Log cocok '.$kataKunciUnik,
            'alasan' => 'Cek stok harian',
        ]);

        LogAktivitas::create([
            'pengguna_id' => $staf->id,
            'aksi' => 'penjualan_langsung',
            'tipe_objek' => 'pesanan',
            'id_objek' => 2,
            'deskripsi' => 'Log tidak cocok '.Str::random(6),
            'alasan' => 'Transaksi kasir',
        ]);

        $this->actingAs($staf)
            ->get(route('panel.staf.aktivitas.index', [
                'tanggal' => now()->toDateString(),
                'aksi' => 'audit_stok_bahan',
                'cari' => $kataKunciUnik,
            ]))
            ->assertOk()
            ->assertSee($kataKunciUnik)
            ->assertDontSee('Log tidak cocok');
    }

    private function staf(string $password): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Staf Profil '.Str::random(5),
            'email' => 'profil.'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => Hash::make($password),
            'peran' => 'karyawan',
            'aktif' => true,
        ]);
    }
}
