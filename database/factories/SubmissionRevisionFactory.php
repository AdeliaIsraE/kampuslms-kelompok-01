<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionRevision;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;

/**
 * @extends Factory<SubmissionRevision>
 *
 * Default: satu versi (v1) tepat waktu milik sebuah pengumpulan.
 *
 * Aturan data yang dijaga SubmitAssignment dan perlu ditiru bila membuat data
 * revisi sendiri:
 *   - baris `submissions` selalu menunjuk versi TERBARU, jadi versi terbaru
 *     harus berisi data yang sama dengan baris submission-nya;
 *   - nomor versi berurutan (1, 2, 3, ...) dan unik per submission.
 *
 * Contoh:
 *   SubmissionRevision::factory()->create(['submission_id' => $submission->id]);
 *   SubmissionRevision::factory()->version(2)->late()->create([...]);
 *   // salin isi submission sebagai versi terbarunya:
 *   SubmissionRevision::factory()->fromSubmission($submission)->version(3)->create();
 *
 * Catatan: seperti SubmissionFactory, berkasnya TIDAK ikut dibuat di disk kecuali
 * memakai withStoredFile() (wajib didahului Storage::fake('local') di test).
 */
class SubmissionRevisionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'version_number' => 1,
            // Pola path sama dengan SubmitAssignment: submissions/{assignment_id}/{nama-acak}
            // Urutan kunci penting: setelah 'submission_id'.
            'file_path' => fn (array $attrs) => 'submissions/'
                . Submission::findOrFail($attrs['submission_id'])->assignment_id
                . '/' . fake()->uuid() . '.pdf',
            'original_name' => 'tugas_' . fake()->word() . '.pdf',
            'file_size' => fake()->numberBetween(50_000, 3_000_000),
            'note' => fake()->boolean(30) ? fake('id_ID')->sentence() : null,
            'submitted_at' => now(),
            'is_late' => false,
        ];
    }

    /** Nomor versi (v1, v2, ...). */
    public function version(int $number): static
    {
        return $this->state(fn () => ['version_number' => $number]);
    }

    /** Ditandai terlambat. */
    public function late(): static
    {
        return $this->state(fn () => ['is_late' => true]);
    }

    /**
     * Salin isi sebuah pengumpulan (berkas, catatan, waktu, status terlambat)
     * sebagai satu versi. Dipakai untuk versi TERBARU, yang harus sama dengan
     * baris submission-nya.
     */
    public function fromSubmission(Submission $submission): static
    {
        return $this->state(fn () => [
            'submission_id' => $submission->id,
            'file_path' => $submission->file_path,
            'original_name' => $submission->original_name,
            'file_size' => $submission->file_size,
            'note' => $submission->note,
            'submitted_at' => $submission->submitted_at,
            'is_late' => $submission->is_late,
        ]);
    }

    /**
     * Tulis berkas sungguhan ke disk 'local' setelah revisi dibuat.
     * WAJIB didahului Storage::fake('local') di test, kalau tidak berkas
     * akan tertulis ke storage/app/private yang asli.
     */
    public function withStoredFile(): static
    {
        return $this->afterCreating(function (SubmissionRevision $revision) {
            Storage::disk('local')->put($revision->file_path, 'isi berkas uji');
        });
    }
}