<?php

namespace App\Notifications;

use App\Models\Material;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi database untuk mahasiswa: ada materi baru di mata kuliahnya.
 *
 * Payload HANYA berisi jenis, ID, dan judul (sama seperti TugasBaruNotification).
 * Nama mata kuliah dan tautan dibaca halaman Pusat Notifikasi dari ID materi.
 */
class MateriBaruNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Jeda (detik) sebelum percobaan ke-2 dan ke-3. */
    public array $backoff = [10, 60];

    /** Materi dihapus sebelum worker jalan: buang job, jangan dianggap gagal. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Material $material) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'jenis' => 'materi_baru',
            'material_id' => $this->material->id,
            'judul' => $this->material->title,
        ];
    }

    public function failed(Throwable $e): void
    {
        Log::error('Notifikasi materi baru gagal dikirim.', [
            'material_id' => $this->material->id,
            'error' => $e->getMessage(),
        ]);
    }
}
