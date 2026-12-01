<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\NilaiDiberikanNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * PUT /api/v1/submissions/{id}/grade menurut kontrak hanya mengirim score + feedback.
 * Nilai yang dibuat lewat kontrak itu harus langsung terlihat mahasiswa dan memicu
 * notifikasi (F7 dan F9); draft hanya bila klien mengirim is_published = false.
 */
class GradeApiPublishTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Course, 1: Submission, 2: User} */
    private function skenario(): array
    {
        $course = Course::factory()->create();
        $assignment = Assignment::factory()->for($course)->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $course->students()->attach($mahasiswa->id, ['enrolled_at' => now()]);

        $submission = Submission::factory()->create([
            'assignment_id' => $assignment->id,
            'user_id' => $mahasiswa->id,
        ]);

        return [$course, $submission, $mahasiswa];
    }

    public function test_nilai_baru_dari_kontrak_langsung_tampil_dan_memicu_notifikasi(): void
    {
        [$course, $submission, $mahasiswa] = $this->skenario();
        Notification::fake();
        Sanctum::actingAs($course->lecturer);

        $this->putJson("/api/v1/submissions/{$submission->id}/grade", [
            'score' => 88,
            'feedback' => 'CATATAN-KONTRAK-API',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_published', true);

        $this->assertTrue((bool) Grade::where('submission_id', $submission->id)->firstOrFail()->is_published);
        Notification::assertSentTo($mahasiswa, NilaiDiberikanNotification::class);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.nilai'))
            ->assertOk()
            ->assertSee('CATATAN-KONTRAK-API');
    }

    public function test_penilaian_ulang_lewat_kontrak_memperbarui_tanpa_notifikasi_ganda(): void
    {
        [$course, $submission, $mahasiswa] = $this->skenario();
        Notification::fake();
        Sanctum::actingAs($course->lecturer);

        $this->putJson("/api/v1/submissions/{$submission->id}/grade", ['score' => 70])->assertCreated();
        $this->putJson("/api/v1/submissions/{$submission->id}/grade", ['score' => 95])
            ->assertOk()
            ->assertJsonPath('data.is_published', true);

        $this->assertSame(1, Grade::where('submission_id', $submission->id)->count());
        Notification::assertSentToTimes($mahasiswa, NilaiDiberikanNotification::class, 1);
    }

    public function test_draft_eksplisit_tetap_tersembunyi_dan_tanpa_notifikasi(): void
    {
        [$course, $submission, $mahasiswa] = $this->skenario();
        Notification::fake();
        Sanctum::actingAs($course->lecturer);

        $this->putJson("/api/v1/submissions/{$submission->id}/grade", [
            'score' => 80,
            'feedback' => 'CATATAN-DRAF-API',
            'is_published' => false,
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_published', false);

        Notification::assertNothingSent();

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.nilai'))
            ->assertOk()
            ->assertDontSee('CATATAN-DRAF-API');
    }

    public function test_status_draft_yang_sudah_ada_tidak_diubah_oleh_penilaian_ulang_tanpa_is_published(): void
    {
        [$course, $submission] = $this->skenario();
        Notification::fake();
        Grade::factory()->create(['submission_id' => $submission->id, 'is_published' => false]);
        Sanctum::actingAs($course->lecturer);

        $this->putJson("/api/v1/submissions/{$submission->id}/grade", ['score' => 91])
            ->assertOk()
            ->assertJsonPath('data.is_published', false);

        Notification::assertNothingSent();
    }

    public function test_form_web_tanpa_is_published_berperilaku_sama_dengan_api(): void
    {
        [$course, $submission, $mahasiswa] = $this->skenario();
        Notification::fake();

        $this->actingAs($course->lecturer)
            ->put(route('dosen.pengumpulan.nilai', $submission), ['score' => 85]);

        $this->assertTrue((bool) Grade::where('submission_id', $submission->id)->firstOrFail()->is_published);
        Notification::assertSentTo($mahasiswa, NilaiDiberikanNotification::class);
    }
}
