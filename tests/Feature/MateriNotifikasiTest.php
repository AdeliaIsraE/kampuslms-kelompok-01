<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Material;
use App\Models\User;
use App\Notifications\MateriBaruNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Antrean memakai QUEUE_CONNECTION=sync (phpunit.xml), jadi listener langsung
 * berjalan. Jangan pakai Queue::fake() di sini: listener-nya ikut tertahan.
 */
class MateriNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function dataLink(): array
    {
        return [
            'title' => 'Slide Pertemuan 1',
            'type' => 'link',
            'external_url' => 'https://example.com/slide',
        ];
    }

    /** @return array{0: Course, 1: User} course dengan satu mahasiswa terdaftar */
    private function courseDenganMahasiswa(array $courseAttrs = []): array
    {
        $course = Course::factory()->create($courseAttrs);
        $mahasiswa = User::factory()->mahasiswa()->create();
        $course->students()->attach($mahasiswa->id, ['enrolled_at' => now()]);

        return [$course, $mahasiswa];
    }

    public function test_materi_baru_mengirim_notifikasi_ke_mahasiswa_terdaftar_saja(): void
    {
        [$course, $terdaftar] = $this->courseDenganMahasiswa();
        $orangLuar = User::factory()->mahasiswa()->create();
        Notification::fake();

        $this->actingAs($course->lecturer)
            ->post(route('dosen.mata-kuliah.materi.store', $course), $this->dataLink())
            ->assertRedirect();

        Notification::assertSentTo($terdaftar, MateriBaruNotification::class);
        Notification::assertNotSentTo($orangLuar, MateriBaruNotification::class);
    }

    public function test_payload_hanya_berisi_jenis_id_dan_judul(): void
    {
        [$course, $mahasiswa] = $this->courseDenganMahasiswa();

        $material = Material::factory()->for($course)->create(['title' => 'Modul Basis Data']);

        $data = $mahasiswa->notifications()->firstOrFail()->data;

        $this->assertSame([
            'jenis' => 'materi_baru',
            'material_id' => $material->id,
            'judul' => 'Modul Basis Data',
        ], $data);
    }

    public function test_mata_kuliah_tidak_active_tidak_mengirim_notifikasi(): void
    {
        [$course] = $this->courseDenganMahasiswa(['status' => 'archived']);
        Notification::fake();

        Material::factory()->for($course)->create();

        Notification::assertNothingSent();
    }

    public function test_memperbarui_materi_tidak_mengirim_notifikasi_lagi(): void
    {
        [$course, $mahasiswa] = $this->courseDenganMahasiswa();
        $material = Material::factory()->for($course)->create();

        $material->update(['title' => 'Judul Baru']);

        $this->assertSame(1, $mahasiswa->notifications()->count());
    }

    public function test_notifikasi_materi_tampil_di_pusat_notifikasi_mahasiswa(): void
    {
        [$course, $mahasiswa] = $this->courseDenganMahasiswa();
        $material = Material::factory()->for($course)->create(['title' => 'Slide Minggu 3']);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.notifikasi', ['tab' => 'materi']))
            ->assertOk()
            ->assertSee('Slide Minggu 3')
            ->assertSee('Materi baru')
            ->assertSee(route('mahasiswa.materi.show', $material), false);
    }
}
