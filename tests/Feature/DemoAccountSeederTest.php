<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\DemoAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

/**
 * php artisan db:seed --class=DemoAccountSeeder --force  (spesifikasi 4.4)
 */
class DemoAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    private function jalankan(): void
    {
        // Sama dengan perintah di spesifikasi (--force: tanpa konfirmasi di produksi).
        $this->artisan('db:seed', ['--class' => DemoAccountSeeder::class, '--force' => true])->run();
    }

    private function sebagaiProduksi(string $password): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['demo.password' => $password]);
    }

    public function test_membuat_tiga_akun_demo_dengan_peran_dan_kata_sandi_dari_config(): void
    {
        config(['demo.password' => 'rahasia-demo-123']);

        $this->jalankan();

        $this->assertDatabaseCount('users', 3);

        foreach ([
            'admin@kampuslms.test' => 'admin',
            'dosen@kampuslms.test' => 'dosen',
            'mahasiswa@kampuslms.test' => 'mahasiswa',
        ] as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check('rahasia-demo-123', $user->password));
            $this->assertNotNull($user->email_verified_at);
        }
    }

    public function test_akun_demo_bisa_login_dengan_kata_sandi_demo(): void
    {
        config(['demo.password' => 'rahasia-demo-123']);
        $this->jalankan();

        $this->post(route('login.store'), [
            'login' => 'dosen@kampuslms.test',
            'password' => 'rahasia-demo-123',
        ]);

        $this->assertAuthenticated();

        // Login lewat NIM/NIP juga berlaku (panduan deployment memakai NIP admin).
        auth()->logout();
        $this->post(route('login.store'), [
            'login' => '198001012005011001',
            'password' => 'rahasia-demo-123',
        ]);

        $this->assertAuthenticated();
    }

    public function test_dijalankan_berulang_tidak_menggandakan_dan_memperbarui_kata_sandi(): void
    {
        config(['demo.password' => 'sandi-lama-123']);
        $this->jalankan();
        $idDosen = User::where('email', 'dosen@kampuslms.test')->value('id');

        config(['demo.password' => 'sandi-baru-456']);
        $this->jalankan();

        $this->assertDatabaseCount('users', 3);
        $dosen = User::where('email', 'dosen@kampuslms.test')->firstOrFail();
        $this->assertSame($idDosen, $dosen->id);
        $this->assertTrue(Hash::check('sandi-baru-456', $dosen->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $dosen->password));
    }

    public function test_hanya_menyentuh_tiga_akun_dan_tidak_membuat_data_lain(): void
    {
        $lain = User::factory()->mahasiswa()->create(['password' => 'sandi-orang-lain']);
        $course = Course::factory()->create();
        Assignment::factory()->for($course)->create();
        $jumlahUser = User::count();

        $this->jalankan();

        // Hanya 3 akun demo yang bertambah; data lain dan akun lain tetap.
        $this->assertSame($jumlahUser + 3, User::count());
        $this->assertTrue(Hash::check('sandi-orang-lain', $lain->fresh()->password));
        $this->assertDatabaseCount('courses', 1);
        $this->assertDatabaseCount('assignments', 1);
        $this->assertDatabaseCount('submissions', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_akun_demo_yang_dihapus_dipulihkan(): void
    {
        config(['demo.password' => 'rahasia-demo-123']);
        $this->jalankan();
        User::where('email', 'admin@kampuslms.test')->firstOrFail()->delete();

        $this->jalankan();

        $this->assertNotNull(User::where('email', 'admin@kampuslms.test')->first());
    }

    public function test_token_api_lama_dicabut_saat_kata_sandi_diganti(): void
    {
        config(['demo.password' => 'sandi-lama-123']);
        $this->jalankan();
        $dosen = User::where('email', 'dosen@kampuslms.test')->firstOrFail();
        $dosen->createToken('lama');
        $this->assertSame(1, $dosen->tokens()->count());

        config(['demo.password' => 'sandi-baru-456']);
        $this->jalankan();

        $this->assertSame(0, $dosen->tokens()->count());
    }

    public function test_produksi_menolak_kata_sandi_bawaan_dan_tidak_membuat_akun(): void
    {
        $this->sebagaiProduksi('password');

        try {
            $this->jalankan();
            $this->fail('Seharusnya menolak kata sandi bawaan di produksi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('DEMO_PASSWORD', $e->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_produksi_menolak_kata_sandi_kosong_atau_terlalu_pendek(): void
    {
        foreach (['', 'pendek123'] as $password) {
            $this->sebagaiProduksi($password);

            try {
                $this->jalankan();
                $this->fail("Seharusnya menolak kata sandi [{$password}] di produksi.");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('DEMO_PASSWORD', $e->getMessage());
            }
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_produksi_menerima_kata_sandi_yang_sudah_diganti(): void
    {
        $this->sebagaiProduksi('Sandi-Produksi-Kuat-2026');

        $this->jalankan();

        $this->assertDatabaseCount('users', 3);
        $this->assertTrue(Hash::check(
            'Sandi-Produksi-Kuat-2026',
            User::where('email', 'mahasiswa@kampuslms.test')->firstOrFail()->password
        ));
    }
}
