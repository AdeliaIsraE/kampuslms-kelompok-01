{{-- Variabel dari MaterialController@show: $material, $course, $role --}}
<x-layout :title="$material->title">

    @php
        $user      = auth()->user();
        $canEdit   = Route::has($role . '.materi.edit') && $user->can('update', $material);
        $canDelete = Route::has($role . '.materi.destroy') && $user->can('delete', $material);
    @endphp

    <a href="{{ route($role . '.mata-kuliah.materi.index', $course) }}" class="mk-back-link">
        &larr; Kembali ke Daftar Materi
    </a>

    <article class="mk-card">
        <div class="mk-body">
            <h1 class="mk-title">{{ $material->title }}</h1>

            <div class="mk-meta-row">
                <div class="mk-meta-item">
                    <span class="mk-meta-label">Mata Kuliah</span>
                    <span class="mk-meta-value">{{ $course->name }}</span>
                </div>
                <div class="mk-meta-item">
                    <span class="mk-meta-label">Tipe</span>
                    <span class="mk-meta-value">{{ $material->type === 'file' ? 'Berkas' : 'Tautan' }}</span>
                </div>
                <div class="mk-meta-item">
                    <span class="mk-meta-label">Diunggah oleh</span>
                    <span class="mk-meta-value">{{ $material->uploader->name ?? '—' }}</span>
                </div>
                <div class="mk-meta-item">
                    <span class="mk-meta-label">Tanggal</span>
                    <span class="mk-meta-value">{{ \App\Support\FormatTanggal::tanggal($material->created_at) }}</span>
                </div>
            </div>

            <h2 class="mk-desc-label">Deskripsi</h2>
            @if (filled($material->description))
                <p class="mk-desc-text">{!! nl2br(e($material->description)) !!}</p>
            @else
                <p class="mk-desc-text">Tidak ada deskripsi.</p>
            @endif

            <div class="mk-form-actions">
                @if ($material->url)
                    {{--
                        type=file : $material->url = route unduh (materi.unduh), berkas
                                    dikirim sebagai lampiran, jadi TIDAK perlu tab baru.
                        type=link : tautan luar, buka di tab baru dengan rel aman.
                    --}}
                    <a href="{{ $material->url }}"
                       @if ($material->type === 'link') target="_blank" rel="noopener noreferrer" @endif
                       class="mk-btn-primary">
                        {{ $material->type === 'file' ? 'Unduh Berkas' : 'Buka Tautan' }}
                    </a>
                @endif

                @if ($canEdit)
                    <a href="{{ route($role . '.materi.edit', $material) }}" class="mk-btn-ghost">Ubah</a>
                @endif

                @if ($canDelete)
                    <form action="{{ route($role . '.materi.destroy', $material) }}" method="POST"
                          onsubmit="return confirm('Yakin ingin menghapus materi ini? Berkas materi ikut terhapus permanen.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="mk-btn-danger">Hapus</button>
                    </form>
                @endif
            </div>

            @if ($material->type === 'file' && $material->original_name)
                <p class="mk-hint">
                    {{ $material->original_name }}
                    @if ($material->file_size_human)
                        ({{ $material->file_size_human }})
                    @endif
                </p>
            @endif
        </div>
    </article>

</x-layout>