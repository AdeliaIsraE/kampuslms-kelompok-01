<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fitur diferensiasi #11: riwayat revisi pengumpulan + perbandingan antarversi.
 */
class SubmissionRevisionTest extends TestCase
{
    use RefreshDatabase;

    /** Dosen pengampu + mata kuliah + tugas + mahasiswa yang SUDAH terdaftar. */
    private function skenario(array $tugas = []): array
    {
        Storage::fake('local');

        $dosen = User::factory()->dosen()->create();
        $course = Course::factory()->create(['lecturer_id' => $dosen->id]);
        $assignment = Assignment::factory()->for($course)->create($tugas);
        $mahasiswa = User::factory()->mahasiswa()->create();
        $course->students()->attach($mahasiswa->id, ['enrolled_at' => now()]);

        return [$dosen, $course, $assignment, $mahasiswa];
    }

    private function kumpul(User $mahasiswa, Assignment $assignment, string $nama = 'tugas.pdf', int $kb = 100, ?string $catatan = null)
    {
        return $this->actingAs($mahasiswa)->post(
            route('mahasiswa.tugas.kumpul', $assignment),
            [
                'file' => UploadedFile::fake()->create($nama, $kb, 'application/pdf'),
                'note' => $catatan,
            ]
        );
    }

    private function submissionDari(User $mahasiswa, Assignment $assignment): Submission
    {
        return Submission::where('assignment_id', $assignment->id)
            ->where('user_id', $mahasiswa->id)
            ->firstOrFail();
    }

    // ---------------------------------------------------------------
    // Riwayat revisi
    // ---------------------------------------------------------------

    public function test_kumpul_ulang_tiga_kali_menghasilkan_v1_v2_v3_dan_berkas_lama_tetap_ada(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf')->assertRedirect();
        $this->kumpul($mahasiswa, $assignment, 'b.pdf')->assertRedirect();
        $this->kumpul($mahasiswa, $assignment, 'c.pdf')->assertRedirect();

        // submissions tetap satu baris per mahasiswa dan menunjuk versi terbaru.
        $this->assertDatabaseCount('submissions', 1);
        $submission = $this->submissionDari($mahasiswa, $assignment);
        $this->assertSame('c.pdf', $submission->original_name);

        $revisions = $submission->revisions()->orderBy('version_number')->get();
        $this->assertSame([1, 2, 3], $revisions->pluck('version_number')->all());
        $this->assertSame(['a.pdf', 'b.pdf', 'c.pdf'], $revisions->pluck('original_name')->all());

        // Berkas semua versi masih tersimpan di disk.
        foreach ($revisions as $revision) {
            Storage::disk('local')->assertExists($revision->file_path);
        }
    }

    public function test_kumpul_ulang_setelah_deadline_ditolak_bila_allow_late_false(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario(['allow_late' => false]);

        // Pengumpulan pertama masih sebelum deadline.
        $this->kumpul($mahasiswa, $assignment, 'awal.pdf')->assertRedirect();

        // Deadline lewat, lalu mahasiswa mencoba kumpul ulang.
        $assignment->update(['due_at' => now()->subDay()]);

        $this->kumpul($mahasiswa, $assignment, 'telat.pdf')->assertForbidden();

        $submission = $this->submissionDari($mahasiswa, $assignment);
        $this->assertSame(1, $submission->revisions()->count());
        $this->assertSame('awal.pdf', $submission->original_name);
    }

    public function test_berkas_tidak_valid_tidak_menambah_versi(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'awal.pdf');

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.tugas.kumpul', $assignment), [
                'file' => UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors('file');

        $submission = $this->submissionDari($mahasiswa, $assignment);
        $this->assertSame(1, $submission->revisions()->count());
        $this->assertSame('awal.pdf', $submission->original_name);
    }

    public function test_kumpul_ulang_setelah_deadline_ditandai_terlambat_bila_allow_late_true(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario(['allow_late' => true]);

        $this->kumpul($mahasiswa, $assignment, 'awal.pdf');
        $assignment->update(['due_at' => now()->subDay()]);
        $this->kumpul($mahasiswa, $assignment, 'telat.pdf')->assertRedirect();

        $revisions = $this->submissionDari($mahasiswa, $assignment)
            ->revisions()->orderBy('version_number')->get();

        $this->assertFalse($revisions[0]->is_late);
        $this->assertTrue($revisions[1]->is_late);
    }

    // ---------------------------------------------------------------
    // Unduh revisi
    // ---------------------------------------------------------------

    public function test_pemilik_dan_dosen_pengampu_bisa_mengunduh_revisi(): void
    {
        [$dosen, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf');
        $this->kumpul($mahasiswa, $assignment, 'b.pdf');

        $submission = $this->submissionDari($mahasiswa, $assignment);
        $v1 = $submission->revisions()->where('version_number', 1)->firstOrFail();

        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.unduh', [$submission, $v1]))
            ->assertOk();

        $this->actingAs($dosen)
            ->get(route('pengumpulan.revisi.unduh', [$submission, $v1]))
            ->assertOk();
    }

    public function test_revisi_tidak_bisa_diunduh_pihak_lain_atau_lewat_akses_silang(): void
    {
        [, $course, $assignment, $mahasiswa] = $this->skenario();

        $lain = User::factory()->mahasiswa()->create();
        $course->students()->attach($lain->id, ['enrolled_at' => now()]);
        $dosenLain = User::factory()->dosen()->create();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf');
        $this->kumpul($mahasiswa, $assignment, 'b.pdf');
        $this->kumpul($lain, $assignment, 'x.pdf');

        $subA = $this->submissionDari($mahasiswa, $assignment);
        $subB = $this->submissionDari($lain, $assignment);
        $revA = $subA->revisions()->firstOrFail();
        $revB = $subB->revisions()->firstOrFail();

        // Mahasiswa lain dan dosen non-pengampu ditolak.
        $this->actingAs($lain)
            ->get(route('pengumpulan.revisi.unduh', [$subA, $revA]))
            ->assertForbidden();
        $this->actingAs($dosenLain)
            ->get(route('pengumpulan.revisi.unduh', [$subA, $revA]))
            ->assertForbidden();

        // Akses silang: submission A (milik sendiri) dengan revisi milik B.
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.unduh', [$subA, $revB]))
            ->assertNotFound();
    }

    // ---------------------------------------------------------------
    // Perbandingan antarversi
    // ---------------------------------------------------------------

    public function test_perbandingan_menampilkan_dua_versi_berdampingan(): void
    {
        [$dosen, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'draf.pdf', 100, 'draf awal');
        $this->kumpul($mahasiswa, $assignment, 'final.pdf', 300, 'perbaikan bab 2');
        $submission = $this->submissionDari($mahasiswa, $assignment);

        // Tanpa parameter: dua versi terbaru.
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertOk()
            ->assertSee('draf.pdf')
            ->assertSee('final.pdf')
            ->assertSee('draf awal')
            ->assertSee('perbaikan bab 2')
            ->assertSee('100 KB')
            ->assertSee('300 KB')
            ->assertSee('Berbeda');

        // Dosen pengampu bisa membuka, dengan pilihan versi eksplisit.
        $this->actingAs($dosen)
            ->get(route('pengumpulan.revisi.bandingkan', [$submission, 'a' => 2, 'b' => 1]))
            ->assertOk()
            ->assertSee('draf.pdf')
            ->assertSee('final.pdf');
    }

    public function test_perbandingan_menampilkan_status_terlambat(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario(['allow_late' => true]);

        $this->kumpul($mahasiswa, $assignment, 'awal.pdf');
        $assignment->update(['due_at' => now()->subDay()]);
        $this->kumpul($mahasiswa, $assignment, 'telat.pdf');

        $submission = $this->submissionDari($mahasiswa, $assignment);

        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertOk()
            ->assertSee('Tepat waktu')
            ->assertSee('Terlambat');
    }

    public function test_halaman_tugas_memuat_form_bandingkan_setelah_dua_versi(): void
    {
        [$dosen, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf');

        // Satu versi: belum ada yang bisa dibandingkan, form tidak muncul.
        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.tugas.show', $assignment))
            ->assertOk()
            ->assertDontSee('Bandingkan');

        $this->kumpul($mahasiswa, $assignment, 'b.pdf');

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.tugas.show', $assignment))
            ->assertOk()
            ->assertSee('Bandingkan');

        $this->actingAs($dosen)
            ->get(route('dosen.tugas.show', $assignment))
            ->assertOk()
            ->assertSee('Bandingkan');
    }

    public function test_perbandingan_menolak_versi_sama_dan_versi_yang_tidak_ada(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf');
        $submission = $this->submissionDari($mahasiswa, $assignment);

        // Baru satu versi.
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertOk()
            ->assertSee('Belum ada yang bisa dibandingkan');

        $this->kumpul($mahasiswa, $assignment, 'b.pdf');

        // Dua pilihan menunjuk versi yang sama.
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', [$submission, 'a' => 1, 'b' => 1]))
            ->assertOk()
            ->assertSee('Pilih dua versi yang berbeda');

        // Versi tidak ada / parameter tidak valid.
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', [$submission, 'a' => 1, 'b' => 99]))
            ->assertNotFound();
        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', [$submission, 'a' => 'abc', 'b' => 1]))
            ->assertNotFound();
    }

    public function test_perbandingan_ditolak_untuk_pihak_lain_dan_tamu(): void
    {
        [, $course, $assignment, $mahasiswa] = $this->skenario();

        $lain = User::factory()->mahasiswa()->create();
        $course->students()->attach($lain->id, ['enrolled_at' => now()]);
        $dosenLain = User::factory()->dosen()->create();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf');
        $this->kumpul($mahasiswa, $assignment, 'b.pdf');
        $submission = $this->submissionDari($mahasiswa, $assignment);

        $this->actingAs($lain)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertForbidden();

        $this->actingAs($dosenLain)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertRedirect();
    }

    public function test_catatan_pada_perbandingan_di_escape(): void
    {
        [, , $assignment, $mahasiswa] = $this->skenario();

        $this->kumpul($mahasiswa, $assignment, 'a.pdf', 100, '<script>alert(1)</script>');
        $this->kumpul($mahasiswa, $assignment, 'b.pdf');
        $submission = $this->submissionDari($mahasiswa, $assignment);

        $this->actingAs($mahasiswa)
            ->get(route('pengumpulan.revisi.bandingkan', $submission))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
