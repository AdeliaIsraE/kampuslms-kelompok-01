<?php

namespace App\Events;

use App\Models\Material;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Sebuah materi baru saja ditambahkan ke sebuah mata kuliah. Dipicu dari
 * Material::booted(), jadi berlaku sama untuk web dan tinker.
 *
 * ShouldDispatchAfterCommit: bila terjadi di dalam transaksi, event baru
 * dikirim setelah commit, sehingga worker tidak membaca data yang belum tersimpan.
 */
class MateriDiunggah implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Material $material) {}
}
