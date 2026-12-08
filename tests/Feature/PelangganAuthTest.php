<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PelangganAuthTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function halaman_login_pelanggan_dapat_diakses_tamu(): void
    {
        $this->get(route('pelanggan.login'))
            ->assertOk()
            ->assertSee('Masuk Pelanggan')
            ->assertSee('NOMOR HP');
    }

    #[Test]
    public function pelanggan_yang_sudah_login_diarahkan_ke_katalog_saat_buka_login(): void
    {
        $pelanggan = $this->pelanggan('081200001111', 'rahasia123');

        $this->actingAs($pelanggan, 'pelanggan')
            ->get(route('pelanggan.login'))
            ->assertRedirect(route('pelanggan.katalog'));
    }

    #[Test]
    public function cek_telepon_mengarahkan_ke_mode_daftar_untuk_nomor_baru_dan_mode_login_untuk_nomor_terdaftar(): void
    {
        $nomorBaru = '0812'.random_int(10000000, 99999999);
        $pelanggan = $this->pelanggan('0813'.random_int(10000000, 99999999), 'rahasia123');

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.1'])
            ->post(route('pelanggan.login.cek'), ['telepon' => $nomorBaru])
            ->assertRedirect(route('pelanggan.login', [
                'telepon' => $nomorBaru,
                'mode' => 'daftar',
            ]));

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.2'])
            ->post(route('pelanggan.login.cek'), ['telepon' => $pelanggan->telepon])
            ->assertRedirect(route('pelanggan.login', [
                'telepon' => $pelanggan->telepon,
                'mode' => 'login',
            ]));
    }

    #[Test]
    public function pelanggan_baru_dapat_mendaftar_dan_langsung_masuk(): void
    {
        $telepon = '0851'.random_int(10000000, 99999999);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.3'])
            ->post(route('pelanggan.daftar.proses'), [
                'nama' => '  Budi Pembeli  ',
                'telepon' => $telepon,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ]);

        $response->assertRedirect(route('pelanggan.katalog'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pelanggan', [
            'nama' => 'Budi Pembeli',
            'telepon' => $telepon,
        ]);

        $pelanggan = Pelanggan::where('telepon', $telepon)->firstOrFail();
        $this->assertAuthenticatedAs($pelanggan, 'pelanggan');
    }

    #[Test]
    public function pelanggan_lama_tanpa_password_dapat_melengkapi_akun_saat_daftar(): void
    {
        $telepon = '0852'.random_int(10000000, 99999999);
        $pelangganLama = Pelanggan::create([
            'nama' => 'Nama Lama',
            'telepon' => $telepon,
            'password' => null,
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.4'])
            ->post(route('pelanggan.daftar.proses'), [
                'nama' => 'Nama Baru',
                'telepon' => $telepon,
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ]);

        $response->assertRedirect(route('pelanggan.katalog'));
        $pelangganLama->refresh();
        $this->assertSame('Nama Baru', $pelangganLama->nama);
        $this->assertTrue(Hash::check('sandibaru123', (string) $pelangganLama->password));
        $this->assertAuthenticatedAs($pelangganLama, 'pelanggan');
    }

    #[Test]
    public function pendaftaran_ditolak_jika_nomor_sudah_memiliki_password(): void
    {
        $pelanggan = $this->pelanggan('0853'.random_int(10000000, 99999999), 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.5'])
            ->from(route('pelanggan.login', ['mode' => 'daftar']))
            ->post(route('pelanggan.daftar.proses'), [
                'nama' => 'Duplikat',
                'telepon' => $pelanggan->telepon,
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ]);

        $response->assertRedirect(route('pelanggan.login', ['mode' => 'daftar']))
            ->assertSessionHasErrors(['telepon' => 'Nomor HP sudah terdaftar. Silakan login.']);
        $this->assertGuest('pelanggan');
    }

    #[Test]
    #[DataProvider('dataDaftarTidakValid')]
    public function validasi_pendaftaran_pelanggan_menolak_input_tidak_valid(array $override, string $kolom): void
    {
        $payload = array_merge([
            'nama' => 'Siti Pelanggan',
            'telepon' => '0856'.random_int(10000000, 99999999),
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.6'])
            ->from(route('pelanggan.login', ['mode' => 'daftar']))
            ->post(route('pelanggan.daftar.proses'), $payload);

        $response->assertRedirect(route('pelanggan.login', ['mode' => 'daftar']))
            ->assertSessionHasErrors($kolom);
        $this->assertGuest('pelanggan');
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function dataDaftarTidakValid(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'telepon tidak valid' => [['telepon' => 'abc123'], 'telepon'],
            'password kurang dari 6 karakter' => [['password' => '12345', 'password_confirmation' => '12345'], 'password'],
            'konfirmasi password tidak sama' => [['password' => 'rahasia123', 'password_confirmation' => 'berbeda123'], 'password'],
        ];
    }

    #[Test]
    public function pelanggan_dapat_masuk_dengan_nomor_hp_yang_terformat_spasi_atau_strip(): void
    {
        $angka = '0819'.random_int(10000000, 99999999);
        $pelanggan = $this->pelanggan($angka, 'rahasia123');
        $terformat = substr($angka, 0, 4).'-'.substr($angka, 4, 4).' '.substr($angka, 8);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.7'])
            ->post(route('pelanggan.login.proses'), [
                'telepon' => $terformat,
                'password' => 'rahasia123',
            ]);

        $response->assertRedirect(route('pelanggan.katalog'))
            ->assertSessionHas('sukses');
        $this->assertAuthenticatedAs($pelanggan, 'pelanggan');
    }

    #[Test]
    public function pelanggan_ditolak_jika_password_salah(): void
    {
        $pelanggan = $this->pelanggan('0877'.random_int(10000000, 99999999), 'rahasia123');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.1.8'])
            ->from(route('pelanggan.login', ['mode' => 'login']))
            ->post(route('pelanggan.login.proses'), [
                'telepon' => $pelanggan->telepon,
                'password' => 'salah-total',
            ]);

        $response->assertRedirect(route('pelanggan.login', ['mode' => 'login']))
            ->assertSessionHasErrors(['telepon' => 'Nomor HP atau password salah.']);
        $this->assertGuest('pelanggan');
    }

    #[Test]
    public function pelanggan_dapat_keluar_dari_sesi(): void
    {
        $pelanggan = $this->pelanggan('0878'.random_int(10000000, 99999999), 'rahasia123');

        $response = $this->actingAs($pelanggan, 'pelanggan')
            ->post(route('pelanggan.logout'));

        $response->assertRedirect(route('pelanggan.katalog'))
            ->assertSessionHas('sukses');
        $this->assertGuest('pelanggan');
    }

    private function pelanggan(string $telepon, string $password): Pelanggan
    {
        return Pelanggan::create([
            'nama' => 'Pelanggan Uji',
            'telepon' => $telepon,
            'password' => $password,
        ]);
    }
}
