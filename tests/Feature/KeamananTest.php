<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\UbahPassword;
use App\Filament\Resources\Antreans\Pages\CreateAntrean;
use App\Models\Jadwal;
use App\Models\Pasien;
use App\Models\Pengguna;
use Database\Seeders\PenggunaSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        Filament::setCurrentPanel(Filament::getPanel('panel'));
    }

    private function petugas(): Pengguna
    {
        return Pengguna::where('Username', 'petugas')->firstOrFail();
    }

    private function dataRegistrasi(array $tambahan = []): array
    {
        return array_merge([
            'Nama_Lengkap' => 'Pasien Baru',
            'Nama_Ibu_Kandung' => 'Ibu Pasien',
            'Tempat_Lahir' => 'Gresik',
            'Tgl_Lahir' => '1995-01-01',
            'Jenis_Kelamin' => 'Laki-laki',
            'NIK' => (string) random_int(1000000000000000, 9999999999999999),
            'Alamat' => 'Jl. Raya Menganti',
            'Alamat_Domisili' => 'Jl. Raya Menganti',
            'No_Telepon' => '0812'.random_int(1000000, 9999999),
            'Jenis_Pasien' => 'UMUM',
            'Agama' => 'Islam',
            'Pekerjaan' => 'Karyawan',
            'Penanggung_Jawab' => 'Siti Aminah',
            'Hubungan_Penanggung_Jawab' => 'Suami/Istri',
            'No_Telepon_Penanggung_Jawab' => '0813'.random_int(1000000, 9999999),
            'Persetujuan_Privasi' => '1',
        ], $tambahan);
    }

    public function test_status_publik_tidak_menampilkan_nama_dan_rm(): void
    {
        $pasien = $this->buatPasien(['Nama_Lengkap' => 'Budi Santoso']);
        $antrean = $this->daftarkanAntrean($pasien);

        $this->get(route('pendaftaran.status', $antrean->No_Antrean))
            ->assertOk()
            ->assertSee($antrean->No_Antrean)
            ->assertDontSee('Budi Santoso')
            ->assertDontSee($pasien->No_RM);

        $this->actingAs($pasien, 'pasien')
            ->get(route('pendaftaran.status', $antrean->No_Antrean))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($pasien->No_RM);
    }

    public function test_status_publik_non_pemilik_tidak_melihat_aksi_pembatalan(): void
    {
        $pemilik = $this->buatPasien(['Nama_Lengkap' => 'Pemilik Antrean']);
        $antrean = $this->daftarkanAntrean($pemilik);

        $lain = $this->buatPasien(['Nama_Lengkap' => 'Pasien Lain']);

        $this->actingAs($lain, 'pasien')
            ->get(route('pendaftaran.status', $antrean->No_Antrean))
            ->assertOk()
            ->assertDontSee('Batalkan Pendaftaran')
            ->assertDontSee('Pemilik Antrean');

        $this->actingAs($pemilik, 'pasien')
            ->get(route('pendaftaran.status', $antrean->No_Antrean))
            ->assertOk()
            ->assertSee('Batalkan Pendaftaran');
    }

    public function test_halaman_status_dibatasi_setelah_batas_per_menit(): void
    {
        config()->set('sipat.throttle.status_halaman', 2);

        $pasien = $this->buatPasien();
        $antrean = $this->daftarkanAntrean($pasien);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10']);

        $this->get(route('pendaftaran.status', $antrean->No_Antrean))->assertOk();
        $this->get(route('pendaftaran.status', $antrean->No_Antrean))->assertOk();
        $this->get(route('pendaftaran.status', $antrean->No_Antrean))->assertStatus(429);
    }

    public function test_registrasi_wajib_menyetujui_kebijakan_privasi(): void
    {
        $data = $this->dataRegistrasi();
        unset($data['Persetujuan_Privasi']);

        $this->post(route('pasien.register.simpan'), $data)
            ->assertSessionHasErrors('Persetujuan_Privasi');

        $this->assertSame(0, Pasien::count());

        $this->post(route('pasien.register.simpan'), $this->dataRegistrasi())
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Pasien::count());
    }

    public function test_registrasi_menolak_honeypot(): void
    {
        $this->post(route('pasien.register.simpan'), $this->dataRegistrasi(['website' => 'spam']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Pasien::count());
    }

    public function test_pasien_tidak_bisa_memiliki_dua_antrean_aktif_pada_hari_yang_sama(): void
    {
        $pasien = $this->buatPasien();
        $sisaAwal = Jadwal::find('JDW-02')->Sisa_Kuota;

        $this->actingAs($pasien, 'pasien')
            ->post(route('pasien.daftar.simpan'), ['ID_Jadwal' => 'JDW-01'])
            ->assertRedirect(route('pendaftaran.status', 'A-001'));

        $this->actingAs($pasien, 'pasien')
            ->post(route('pasien.daftar.simpan'), ['ID_Jadwal' => 'JDW-02'])
            ->assertSessionHasErrors('ID_Jadwal');

        $this->assertDatabaseCount('ANTREAN', 1);
        $this->assertSame($sisaAwal, Jadwal::find('JDW-02')->Sisa_Kuota);
    }

    public function test_booking_dibatasi_setelah_batas_per_menit(): void
    {
        config()->set('sipat.throttle.booking', 1);

        $pasien = $this->buatPasien();

        $this->actingAs($pasien, 'pasien')
            ->post(route('pasien.daftar.simpan'), ['ID_Jadwal' => 'JDW-01'])
            ->assertSessionHasNoErrors();

        $this->actingAs($pasien, 'pasien')
            ->post(route('pasien.daftar.simpan'), ['ID_Jadwal' => 'JDW-02'])
            ->assertStatus(429);
    }

    public function test_header_keamanan_terpasang_di_halaman_publik_dan_panel(): void
    {
        foreach (['/', '/panel/login'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('X-Powered-By');
        }
    }

    public function test_x_forwarded_for_tidak_mem_bypass_rate_limit_login(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20']);

        for ($i = 1; $i <= 10; $i++) {
            $this->withHeader('X-Forwarded-For', '203.0.113.'.$i)
                ->post(route('pasien.login.proses'), [
                    'No_RM' => 'RM-2026-9999',
                    'Tgl_Lahir' => '1990-01-01',
                ])
                ->assertRedirect();
        }

        $this->withHeader('X-Forwarded-For', '203.0.113.11')
            ->post(route('pasien.login.proses'), [
                'No_RM' => 'RM-2026-9999',
                'Tgl_Lahir' => '1990-01-01',
            ])
            ->assertStatus(429);
    }

    public function test_aksi_pasien_tetap_tanpa_id_pengguna_saat_sesi_staf_aktif(): void
    {
        $pasien = $this->buatPasien();
        $petugas = $this->petugas();

        $this->actingAs($petugas, 'web');
        $this->actingAs($pasien, 'pasien');

        $this->post(route('pasien.logout'))->assertRedirect(route('beranda'));

        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Deskripsi_Aksi' => "Logout pasien: {$pasien->No_RM}",
            'ID_Pengguna' => null,
        ]);
    }

    public function test_login_staf_sukses_dan_logout_tercatat_di_audit(): void
    {
        $petugas = $this->petugas();

        Livewire::test(Login::class)
            ->fillForm(['Username' => 'petugas', 'password' => 'password'])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Entitas_Terdampak' => 'Akun',
            'Deskripsi_Aksi' => 'Login staf: petugas',
            'ID_Pengguna' => $petugas->ID_Pengguna,
        ]);

        $this->post('/panel/logout')->assertRedirect();

        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Entitas_Terdampak' => 'Akun',
            'Deskripsi_Aksi' => 'Logout staf: petugas',
        ]);
    }

    public function test_login_staf_gagal_tercatat_di_audit(): void
    {
        Livewire::test(Login::class)
            ->fillForm(['Username' => 'petugas', 'password' => 'salah'])
            ->call('authenticate')
            ->assertHasFormErrors(['Username']);

        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Entitas_Terdampak' => 'Akun',
            'Deskripsi_Aksi' => 'Login staf gagal: petugas',
        ]);
    }

    public function test_pembuatan_antrean_oleh_staf_tercatat_di_audit(): void
    {
        $this->actingAs($this->petugas());

        Livewire::test(CreateAntrean::class)
            ->fillForm([
                'ID_Jadwal' => 'JDW-01',
                'jenis' => 'BPJS',
                'No_BPJS' => '0001234567890',
                'Nama_Lengkap' => 'Wati Rahayu',
                'Tgl_Lahir' => '1970-01-01',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Entitas_Terdampak' => 'Antrean',
            'Deskripsi_Aksi' => 'Buat antrean A-001 (Wati Rahayu)',
        ]);
    }

    #[DataProvider('peranAuditProvider')]
    public function test_akses_audit_trail_sesuai_peran(string $username, int $status): void
    {
        $this->actingAs(Pengguna::where('Username', $username)->firstOrFail())
            ->get('/panel/audit-trails')
            ->assertStatus($status);
    }

    public static function peranAuditProvider(): array
    {
        return [
            ['admin', 200],
            ['manajemen', 200],
            ['petugas', 403],
            ['dokter', 403],
        ];
    }

    public function test_staf_bisa_mengubah_password_dan_audit_tercatat(): void
    {
        $petugas = $this->petugas();

        $this->actingAs($petugas);

        Livewire::test(UbahPassword::class)
            ->fillForm([
                'password_lama' => 'password',
                'password_baru' => 'PasswordBaru123!',
                'password_baru_confirmation' => 'PasswordBaru123!',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('PasswordBaru123!', $petugas->fresh()->Password));
        $this->assertDatabaseHas('AUDIT_TRAIL', [
            'Entitas_Terdampak' => 'Akun',
            'Deskripsi_Aksi' => 'Ubah password staf: petugas',
        ]);
    }

    public function test_password_lama_salah_ditolak(): void
    {
        $petugas = $this->petugas();

        $this->actingAs($petugas);

        Livewire::test(UbahPassword::class)
            ->fillForm([
                'password_lama' => 'salah',
                'password_baru' => 'PasswordBaru123!',
                'password_baru_confirmation' => 'PasswordBaru123!',
            ])
            ->call('simpan')
            ->assertHasFormErrors(['password_lama']);

        $this->assertTrue(Hash::check('password', $petugas->fresh()->Password));
    }

    public function test_command_ganti_password_bisa_digunakan(): void
    {
        $petugas = $this->petugas();

        $this->artisan('sipat:ganti-password', [
            'username' => 'petugas',
            '--password' => 'PasswordBaru123!',
        ])->assertSuccessful();

        $this->assertTrue(Hash::check('PasswordBaru123!', $petugas->fresh()->Password));
    }

    public function test_halaman_kebijakan_privasi_dapat_dibuka(): void
    {
        $this->get('/kebijakan-privasi')
            ->assertOk()
            ->assertSee('Kebijakan Privasi Pasien');
    }

    public function test_seeder_tidak_menimpa_password_yang_sudah_diubah(): void
    {
        $petugas = $this->petugas();
        $petugas->Password = 'PasswordBaru123!';
        $petugas->save();

        $this->seed(PenggunaSeeder::class);

        $this->assertTrue(Hash::check('PasswordBaru123!', $petugas->fresh()->Password));
        $this->assertFalse(Hash::check('password', $petugas->fresh()->Password));
    }
}
