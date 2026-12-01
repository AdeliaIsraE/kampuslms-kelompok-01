<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder ini membuat data ACAK baru di setiap jalan. docker/start.sh memanggilnya
        // pada setiap container start (setiap deploy), jadi tanpa pemeriksaan ini mahasiswa,
        // mata kuliah, tugas, pengumpulan, dan notifikasi dosen menumpuk tiap kali deploy.
        // Database yang sudah berisi akun demo dianggap sudah di-seed: lewati.
        // (migrate:fresh --seed tetap bekerja karena database-nya kosong.)
        if (User::withTrashed()->where('email', 'admin@kampuslms.test')->exists()) {
            $this->command?->warn('Database sudah pernah di-seed, dilewati agar data tidak menumpuk. '
                . 'Untuk mengulang dari nol: php artisan migrate:fresh --seed');

            return;
        }

        // Kata sandi demo: default "password" untuk lokal/CI.
        // WAJIB diganti di produksi lewat env DEMO_PASSWORD saat deployment.
        $demoPassword = config('demo.password');
        
        // Izinkan mass assignment (role, nim_nip) selama seeding saja.
        User::unguard();

        // --- 1 admin ---
        $admin = User::updateOrCreate(
            ['email' => 'admin@kampuslms.test'],
            [
                'name'     => 'Admin KampusLMS',
                'nim_nip'  => '198001012005011001',
                'role'     => 'admin',
                'password' => $demoPassword,
            ]
        );

        // --- 3 dosen (1 akun demo + 2 acak) ---
        $dosenDemo = User::updateOrCreate(
            ['email' => 'dosen@kampuslms.test'],
            [
                'name'     => 'Dosen Demo',
                'nim_nip'  => '198505052010011002',
                'role'     => 'dosen',
                'password' => $demoPassword,
            ]
        );
        $dosens = collect([$dosenDemo])->merge(
            User::factory()->dosen()->count(2)->create()
        );

        // --- 30 mahasiswa (1 akun demo + 29 acak) ---
        $mahasiswaDemo = User::updateOrCreate(
            ['email' => 'mahasiswa@kampuslms.test'],
            [
                'name'     => 'Mahasiswa Demo',
                'nim_nip'  => '10241999',
                'role'     => 'mahasiswa',
                'password' => $demoPassword,
            ]
        );
        $mahasiswas = collect([$mahasiswaDemo])->merge(
            User::factory()->mahasiswa()->count(29)->create()
        );

        // --- 5 mata kuliah, tiap MK ≥15 mahasiswa terdaftar ---
        $courses = collect();
        for ($i = 0; $i < 5; $i++) {
            $course = Course::factory()->create([
                'lecturer_id' => $dosens->random()->id,
            ]);
            $courses->push($course);

            // enroll 20 mahasiswa acak (≥15) ke MK ini
            $enrolled = $mahasiswas->random(min(20, $mahasiswas->count()));
            foreach ($enrolled as $mhs) {
                $course->students()->attach($mhs->id, [
                    'enrolled_at' => now()->subDays(rand(1, 60)),
                ]);
            }
        }

        // --- 3 tugas per MK: campuran lewat deadline, aktif, draft ---
        foreach ($courses as $course) {
            $assignments = collect([
                Assignment::factory()->past()->create([
                    'course_id'  => $course->id,
                    'created_by' => $course->lecturer_id,
                ]),
                Assignment::factory()->create([
                    'course_id'  => $course->id,
                    'created_by' => $course->lecturer_id,
                ]),
                Assignment::factory()->draft()->create([
                    'course_id'  => $course->id,
                    'created_by' => $course->lecturer_id,
                ]),
            ]);

            $enrolledStudents = $course->students;

            foreach ($assignments as $assignment) {
                if ($assignment->status !== 'published') {
                    continue; // tugas draft tidak menerima submission
                }

                // ~70% mahasiswa terdaftar mengumpulkan
                $submitters = $enrolledStudents->random(
                    max(1, (int) ($enrolledStudents->count() * 0.7))
                );

                foreach ($submitters as $student) {
                    $isLate = $assignment->due_at < now() && fake()->boolean(30);

                    $submittedAt = $isLate
                        ? Carbon::parse($assignment->due_at)->addHours(rand(1, 72))
                        : Carbon::parse($assignment->due_at)->subHours(rand(1, 72));

                    // Pengumpulan tidak boleh bertanggal di masa depan. Tanpa batas ini,
                    // submission pada tugas yang tenggatnya masih jauh (atau yang terlambat
                    // melewati "sekarang") akan selalu lebih baru dari notifications_read_at
                    // sehingga tidak pernah ikut tercentang oleh "Tandai semua dibaca".
                    if ($submittedAt->greaterThan(now())) {
                        $submittedAt = now()->subMinutes(rand(1, 120));
                    }

                    $submission = Submission::factory()->create([
                        'assignment_id' => $assignment->id,
                        'user_id'       => $student->id,
                        'submitted_at'  => $submittedAt,
                        'is_late'       => $isLate,
                    ]);

                    // Riwayat revisi: tiap pengumpulan punya minimal v1. Akun mahasiswa
                    // demo selalu 3 versi supaya fitur riwayat & perbandingan langsung
                    // terlihat; yang lain acak (sekitar separuhnya lebih dari satu versi).
                    $jumlahVersi = $student->is($mahasiswaDemo)
                        ? 3
                        : fake()->randomElement([1, 1, 1, 2, 2, 3]);

                    $this->buatRiwayatRevisi($submission, $assignment, $jumlahVersi);

                    // ~60% submission sudah dinilai
                    if (fake()->boolean(60)) {
                        Grade::factory()->create([
                            'submission_id' => $submission->id,
                            'graded_by'     => $assignment->created_by,
                        ]);
                    }
                }
            }
        }

        User::reguard();
    }

    /**
     * Buat riwayat v1..vN untuk sebuah pengumpulan, meniru SubmitAssignment:
     * versi TERBARU (vN) berisi data yang sama dengan baris submission-nya,
     * versi sebelumnya lebih awal dengan berkas sendiri. Status terlambat versi
     * lama dihitung dari waktunya terhadap tenggat tugas.
     */
    private function buatRiwayatRevisi(Submission $submission, Assignment $assignment, int $jumlahVersi): void
    {
        // Mundur dari versi terbaru: tiap versi sebelumnya lebih awal dari versi
        // di atasnya, jadi urutan waktu selalu naik mengikuti nomor versi.
        $waktu = Carbon::parse($submission->submitted_at);

        for ($versi = $jumlahVersi - 1; $versi >= 1; $versi--) {
            $waktu = $waktu->copy()->subHours(rand(2, 36));

            SubmissionRevision::factory()
                ->version($versi)
                ->create([
                    'submission_id' => $submission->id,
                    'submitted_at'  => $waktu,
                    'is_late'       => $assignment->isLateAt($waktu),
                ]);
        }

        SubmissionRevision::factory()
            ->fromSubmission($submission)
            ->version($jumlahVersi)
            ->create();
    }
}