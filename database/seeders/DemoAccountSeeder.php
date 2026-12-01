<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Menyiapkan HANYA tiga akun demo untuk penguji (admin, dosen, mahasiswa).
 *
 *   php artisan db:seed --class=DemoAccountSeeder --force
 *
 * Dibuat terpisah dari DatabaseSeeder untuk dijalankan di server produksi
 * (spesifikasi 4.4): alamat surel tetap sama supaya penguji dan CI tidak perlu
 * menebak, tetapi kata sandinya diambil dari DEMO_PASSWORD (config/demo.php).
 *
 * Aman dijalankan berulang (idempotent) dan TIDAK membuat atau menghapus data
 * lain: tidak ada mata kuliah, tugas, atau pengumpulan acak, dan pengguna selain
 * ketiga akun ini tidak disentuh. Bila akunnya sudah ada, hanya kata sandinya
 * yang diperbarui (data dan relasinya tetap).
 *
 * Kata sandi tidak pernah ditampilkan di keluaran perintah. Di produksi, seeder
 * menolak berjalan selama DEMO_PASSWORD kosong atau masih "password".
 */
class DemoAccountSeeder extends Seeder
{
    /** Kata sandi bawaan lokal/CI yang dilarang di produksi. */
    private const DEFAULT_PASSWORD = 'password';

    /** Panjang minimum kata sandi di produksi. */
    private const MIN_LENGTH_PRODUCTION = 12;

    /**
     * Sama dengan akun demo di DatabaseSeeder (email, nama, NIM/NIP, role).
     *
     * @var array<string, array{name: string, nim_nip: string, role: string}>
     */
    private const ACCOUNTS = [
        'admin@kampuslms.test' => [
            'name'    => 'Admin KampusLMS',
            'nim_nip' => '198001012005011001',
            'role'    => 'admin',
        ],
        'dosen@kampuslms.test' => [
            'name'    => 'Dosen Demo',
            'nim_nip' => '198505052010011002',
            'role'    => 'dosen',
        ],
        'mahasiswa@kampuslms.test' => [
            'name'    => 'Mahasiswa Demo',
            'nim_nip' => '10241999',
            'role'    => 'mahasiswa',
        ],
    ];

    public function run(): void
    {
        $password = (string) config('demo.password');

        $this->pastikanKataSandiAman($password);

        // role dan nim_nip tidak ada di User::$fillable; izinkan hanya selama seeding.
        User::unguarded(function () use ($password) {
            foreach (self::ACCOUNTS as $email => $data) {
                $user = User::withTrashed()->firstOrNew(['email' => $email]);

                // Akun demo yang pernah dihapus (soft delete) dipulihkan.
                if ($user->trashed()) {
                    $user->restore();
                }

                $user->fill($data + [
                    'password'          => $password, // di-hash otomatis oleh casts()
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ]);
                $user->remember_token = Str::random(10);
                $user->save();

                // Kata sandi berganti: token API lama tidak boleh tetap berlaku.
                $user->tokens()->delete();

                $this->command?->info("Akun demo siap: {$email} ({$data['role']})");
            }
        });
    }

    /**
     * Di produksi, kata sandi bawaan "password" dan kata sandi pendek ditolak,
     * karena spesifikasi mewajibkan kata sandi akun demo diganti saat deployment.
     */
    private function pastikanKataSandiAman(string $password): void
    {
        if (! app()->environment('production')) {
            return;
        }

        if ($password === '' || $password === self::DEFAULT_PASSWORD) {
            throw new RuntimeException(
                'DEMO_PASSWORD belum diatur (masih kosong atau "password"). '
                . 'Atur DEMO_PASSWORD di environment produksi sebelum menjalankan DemoAccountSeeder.'
            );
        }

        if (mb_strlen($password) < self::MIN_LENGTH_PRODUCTION) {
            throw new RuntimeException(
                'DEMO_PASSWORD terlalu pendek untuk produksi (minimal ' . self::MIN_LENGTH_PRODUCTION . ' karakter).'
            );
        }
    }
}