<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\SubmissionRevision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * docker/start.sh menjalankan db:seed di setiap deploy. Data tidak boleh menumpuk.
 */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, int> */
    private function hitung(): array
    {
        return [
            'users'       => User::count(),
            'courses'     => Course::count(),
            'assignments' => Assignment::count(),
            'submissions' => Submission::count(),
            'revisions'   => SubmissionRevision::count(),
            'grades'      => Grade::count(),
            'notifications' => DB::table('notifications')->count(),
        ];
    }

    public function test_seed_pertama_mengisi_data_sesuai_spesifikasi(): void
    {
        $this->seed();

        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(3, User::where('role', 'dosen')->count());
        $this->assertSame(30, User::where('role', 'mahasiswa')->count());
        $this->assertSame(5, Course::count());
        $this->assertGreaterThanOrEqual(100, Submission::count());
    }

    public function test_seed_berulang_seperti_setiap_deploy_tidak_menumpuk_data(): void
    {
        $this->seed();
        $setelahPertama = $this->hitung();

        // Tiga kali deploy ulang berikutnya.
        $this->seed();
        $this->seed();
        $this->seed();

        $this->assertSame($setelahPertama, $this->hitung());
    }

    public function test_akun_demo_tetap_satu_setelah_seed_berulang(): void
    {
        $this->seed();
        $this->seed();

        foreach (['admin', 'dosen', 'mahasiswa'] as $nama) {
            $this->assertSame(1, User::where('email', "{$nama}@kampuslms.test")->count());
        }
    }
}