<?php

namespace App\Listeners;

use App\Events\MateriDiunggah;
use App\Notifications\MateriBaruNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Kirim notifikasi "materi baru" ke semua mahasiswa yang terdaftar di mata kuliahnya.
 *
 * Listener ini masuk antrean (satu job), lalu Notification-nya juga masuk antrean
 * (satu job per mahasiswa). Terdaftar otomatis lewat event discovery karena
 * handle() meng-type-hint event-nya (cek: php artisan event:list).
 */
class KirimNotifikasiMateriBaru implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** Jeda (detik) sebelum percobaan ke-2 dan ke-3. */
    public array $backoff = [10, 60];

    /** Materi dihapus sebelum worker jalan: buang job, jangan dianggap gagal. */
    public bool $deleteWhenMissingModels = true;

    public function handle(MateriDiunggah $event): void
    {
        // loadMissing (eksplisit), bukan lazy loading, supaya aman di lingkungan
        // yang memakai Model::preventLazyLoading().
        $material = $event->material->loadMissing('course');
        $course = $material->course;

        // Mahasiswa hanya boleh membuka materi dari mata kuliah yang active
        // (MaterialPolicy::view), jadi notifikasinya pun hanya untuk itu.
        if (! $course || $course->status !== 'active') {
            return;
        }

        $mahasiswa = $course->students()->get();

        if ($mahasiswa->isEmpty()) {
            return;
        }

        Notification::send($mahasiswa, new MateriBaruNotification($material));
    }

    public function failed(MateriDiunggah $event, Throwable $e): void
    {
        Log::error('Listener notifikasi materi baru gagal.', [
            'material_id' => $event->material->id,
            'error' => $e->getMessage(),
        ]);
    }
}
