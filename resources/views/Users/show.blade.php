<x-layout title="Detail Pengguna">

    <div class="admin-form-page">

        <header class="admin-form-heading">
            <p class="admin-form-eyebrow">ADMINISTRATOR / KELOLA PENGGUNA</p>
            <h1>Detail Pengguna</h1>
            <p>Lihat informasi akun pengguna di dalam sistem KampusLMS.</p>
        </header>

        <section class="form-card admin-form-card">

            <div class="admin-form-card__heading">
                <div>
                    <h2>Informasi Pengguna</h2>
                    <p>Berikut informasi yang tersimpan untuk akun ini.</p>
                </div>
                <span class="admin-form-tag">DETAIL PENGGUNA</span>
            </div>

            <dl class="admin-form-grid admin-detail-grid">

                {{-- Nama --}}
                <div class="form-group">
                    <dt class="form-label">Nama Lengkap</dt>
                    <dd class="admin-detail-value">
                        {{ $user->name }}
                        @if ($user->is(auth()->user()))
                            <span class="users-self">Anda</span>
                        @endif
                    </dd>
                </div>

                {{-- Email --}}
                <div class="form-group">
                    <dt class="form-label">Email</dt>
                    <dd class="admin-detail-value">{{ $user->email }}</dd>
                </div>

                {{-- Peran --}}
                <div class="form-group">
                    <dt class="form-label">Peran</dt>
                    <dd class="admin-detail-value">
                        <span class="badge badge--{{ $user->role }}">{{ ucfirst($user->role) }}</span>
                    </dd>
                </div>

                {{-- Mata kuliah (hanya dosen / mahasiswa) --}}
                @if ($user->role === 'dosen')
                    <div class="form-group">
                        <dt class="form-label">Mata Kuliah Diampu</dt>
                        <dd class="admin-detail-value">{{ $user->taught_courses_count }}</dd>
                    </div>
                @elseif ($user->role === 'mahasiswa')
                    <div class="form-group">
                        <dt class="form-label">Mata Kuliah Diikuti</dt>
                        <dd class="admin-detail-value">{{ $user->courses_count }}</dd>
                    </div>
                @endif

                {{-- NIM / NIP --}}
                <div class="form-group">
                    <dt class="form-label">NIM / NIP</dt>
                    <dd class="admin-detail-value">{{ $user->nim_nip ?? '—' }}</dd>
                </div>

                {{-- Terdaftar sejak --}}
                <div class="form-group">
                    <dt class="form-label">Terdaftar Sejak</dt>
                    <dd class="admin-detail-value">
                        {{ \App\Support\FormatTanggal::panjang($user->created_at) ?? '—' }}
                    </dd>
                </div>

            </dl>

            <div class="form-actions admin-form-actions admin-detail-actions">
                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">
                    Ubah
                </a>

                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </section>

    </div>

</x-layout>