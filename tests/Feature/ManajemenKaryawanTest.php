<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class ManajemenKaryawanTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function admin_dapat_melihat_dan_memfilter_daftar_karyawan(): void
    {
        $admin = $this->pengguna('admin', true);
        $tag = Str::upper(Str::random(6));
        $kasirCocok = $this->pengguna('karyawan', true, 'Kasir '.$tag);
        $kasirLain = $this->pengguna('karyawan', false, 'Kasir Lain '.Str::random(5));

        $this->actingAs($admin)
            ->get(route('panel.admin.karyawan.index', ['cari' => $tag, 'peran' => 'karyawan', 'status' => '1']))
            ->assertOk()
            ->assertSee($kasirCocok->nama)
            ->assertDontSee($kasirLain->nama);
    }

    #[Test]
    public function admin_dapat_menambah_akun_karyawan_baru(): void
    {
        $admin = $this->pengguna('admin', true);
        $email = 'baru.'.Str::lower(Str::random(8)).'@omyu.test';

        $response = $this->actingAs($admin)
            ->post(route('panel.admin.karyawan.store'), [
                'nama' => 'Rina Kasir Baru',
                'email' => $email,
                'password' => 'rahasia123',
                'peran' => 'karyawan',
                'telepon' => '081234567890',
                'bisa_lihat_hpp' => '1',
            ]);

        $response->assertRedirect(route('panel.admin.karyawan.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pengguna', [
            'nama' => 'Rina Kasir Baru',
            'email' => $email,
            'peran' => 'karyawan',
            'telepon' => '081234567890',
            'aktif' => 1,
            'bisa_lihat_hpp' => 1,
        ]);

        $karyawanBaru = Pengguna::where('email', $email)->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $karyawanBaru->password));
    }

    #[Test]
    public function penambahan_karyawan_menolak_email_duplikat_dan_peran_tidak_valid(): void
    {
        $admin = $this->pengguna('admin', true);
        $sudahAda = $this->pengguna('karyawan', true);

        $this->actingAs($admin)
            ->from(route('panel.admin.karyawan.create'))
            ->post(route('panel.admin.karyawan.store'), [
                'nama' => 'Duplikat',
                'email' => $sudahAda->email,
                'password' => 'rahasia123',
                'peran' => 'superadmin',
            ])
            ->assertRedirect(route('panel.admin.karyawan.create'))
            ->assertSessionHasErrors(['email', 'peran']);
    }

    #[Test]
    public function admin_dapat_mengubah_data_dan_password_karyawan(): void
    {
        $admin = $this->pengguna('admin', true);
        $karyawan = $this->pengguna('karyawan', true);
        $emailBaru = 'updated.'.Str::lower(Str::random(8)).'@omyu.test';

        $response = $this->actingAs($admin)
            ->put(route('panel.admin.karyawan.update', $karyawan->id), [
                'nama' => 'Nama Staf Diubah',
                'email' => $emailBaru,
                'password' => 'passwordbaru99',
                'peran' => 'admin',
                'telepon' => '089911223344',
                'aktif' => '1',
                'bisa_lihat_hpp' => '1',
            ]);

        $response->assertRedirect(route('panel.admin.karyawan.index'))
            ->assertSessionHas('sukses');

        $karyawan->refresh();
        $this->assertSame('Nama Staf Diubah', $karyawan->nama);
        $this->assertSame($emailBaru, $karyawan->email);
        $this->assertSame('admin', $karyawan->peran);
        $this->assertTrue($karyawan->bisa_lihat_hpp);
        $this->assertTrue(Hash::check('passwordbaru99', $karyawan->password));
    }

    #[Test]
    public function admin_tidak_dapat_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = $this->pengguna('admin', true);

        $this->actingAs($admin)
            ->from(route('panel.admin.karyawan.edit', $admin->id))
            ->put(route('panel.admin.karyawan.update', $admin->id), [
                'nama' => $admin->nama,
                'email' => $admin->email,
                'peran' => 'admin',
                'aktif' => '0',
            ])
            ->assertRedirect(route('panel.admin.karyawan.edit', $admin->id))
            ->assertSessionHas('galat');

        $this->actingAs($admin)
            ->from(route('panel.admin.karyawan.index'))
            ->patch(route('panel.admin.karyawan.toggle_status', $admin->id))
            ->assertRedirect(route('panel.admin.karyawan.index'))
            ->assertSessionHas('galat');

        $this->assertTrue($admin->fresh()->aktif);
    }

    #[Test]
    public function admin_dapat_mengaktifkan_dan_menonaktifkan_akun_karyawan_lain(): void
    {
        $admin = $this->pengguna('admin', true);
        $karyawan = $this->pengguna('karyawan', true);

        $this->actingAs($admin)
            ->from(route('panel.admin.karyawan.index'))
            ->patch(route('panel.admin.karyawan.toggle_status', $karyawan->id))
            ->assertRedirect(route('panel.admin.karyawan.index'))
            ->assertSessionHas('sukses');

        $this->assertFalse($karyawan->fresh()->aktif);

        $this->actingAs($admin)
            ->from(route('panel.admin.karyawan.index'))
            ->patch(route('panel.admin.karyawan.toggle_status', $karyawan->id))
            ->assertRedirect(route('panel.admin.karyawan.index'))
            ->assertSessionHas('sukses');

        $this->assertTrue($karyawan->fresh()->aktif);
    }

    #[Test]
    public function karyawan_tidak_dapat_mengakses_manajemen_karyawan(): void
    {
        $karyawan = $this->pengguna('karyawan', true);

        $this->actingAs($karyawan)
            ->get(route('panel.admin.karyawan.index'))
            ->assertForbidden();

        $this->actingAs($karyawan)
            ->post(route('panel.admin.karyawan.store'), [
                'nama' => 'Ilegal',
                'email' => 'ilegal.'.Str::lower(Str::random(6)).'@omyu.test',
                'password' => 'rahasia123',
                'peran' => 'karyawan',
            ])
            ->assertForbidden();
    }

    private function pengguna(string $peran, bool $aktif, ?string $nama = null): Pengguna
    {
        return Pengguna::create([
            'nama' => $nama ?? 'Staf '.Str::random(6),
            'email' => 'karyawan.'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
            'aktif' => $aktif,
        ]);
    }
}
