<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class AuthPenggunaTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function halaman_login_staf_dapat_diakses_tamu(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Staf')
            ->assertSee('email')
            ->assertSee('password');
    }

    #[Test]
    public function admin_aktif_dapat_masuk_dan_diarahkan_ke_panel_admin(): void
    {
        $admin = $this->pengguna('admin', true, 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.1'])
            ->post(route('login.proses'), [
                'email' => $admin->email,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect('/panel/admin');
        $this->assertAuthenticatedAs($admin);
    }

    #[Test]
    public function karyawan_aktif_dapat_masuk_dan_diarahkan_ke_panel_staf(): void
    {
        $karyawan = $this->pengguna('karyawan', true, 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.2'])
            ->post(route('login.proses'), [
                'email' => $karyawan->email,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect('/panel');
        $this->assertAuthenticatedAs($karyawan);
    }

    #[Test]
    public function pengguna_nonaktif_ditolak_saat_masuk(): void
    {
        $nonaktif = $this->pengguna('karyawan', false, 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.3'])
            ->from(route('login'))
            ->post(route('login.proses'), [
                'email' => $nonaktif->email,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function password_salah_ditolak_dan_menampilkan_error(): void
    {
        $staf = $this->pengguna('karyawan', true, 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.4'])
            ->from(route('login'))
            ->post(route('login.proses'), [
                'email' => $staf->email,
                'password' => 'password-salah',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email atau password salah, atau akun tidak aktif.']);
        $this->assertGuest();
    }

    #[Test]
    public function validasi_login_menolak_email_kosong_atau_tidak_valid(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.10.1.5'])
            ->from(route('login'))
            ->post(route('login.proses'), [
                'email' => 'bukan-email',
                'password' => '',
            ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    #[Test]
    public function pengguna_yang_sudah_masuk_dapat_keluar(): void
    {
        $staf = $this->pengguna('karyawan', true, 'rahasia123');

        $response = $this->actingAs($staf)
            ->post(route('keluar'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    #[Test]
    public function tamu_tidak_dapat_mengakses_panel_staf_atau_admin(): void
    {
        $this->get(route('panel.beranda'))->assertRedirect(route('login'));
        $this->get(route('panel.admin.beranda'))->assertRedirect(route('login'));
    }

    #[Test]
    public function karyawan_tidak_dapat_mengakses_rute_khusus_admin(): void
    {
        $karyawan = $this->pengguna('karyawan', true, 'rahasia123');

        $this->actingAs($karyawan)
            ->get(route('panel.admin.beranda'))
            ->assertForbidden();

        $this->actingAs($karyawan)
            ->get(route('panel.admin.karyawan.index'))
            ->assertForbidden();
    }

    #[Test]
    public function admin_yang_mengakses_panel_beranda_diarahkan_ke_panel_admin(): void
    {
        $admin = $this->pengguna('admin', true, 'rahasia123');

        $this->actingAs($admin)
            ->get(route('panel.beranda'))
            ->assertRedirect(route('panel.admin.beranda'));
    }

    private function pengguna(string $peran, bool $aktif, string $password): Pengguna
    {
        return Pengguna::create([
            'nama' => 'Test '.ucfirst($peran).' '.Str::random(4),
            'email' => 'auth.'.Str::lower(Str::random(8)).'@omyu.test',
            'password' => Hash::make($password),
            'peran' => $peran,
            'aktif' => $aktif,
        ]);
    }
}
