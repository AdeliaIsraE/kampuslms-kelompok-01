{{-- Variabel dari SubmissionController@compareRevisions:
     $submission, $assignment, $revisions, $a, $b, $bisaDibandingkan, $beda, $selisihUkuran, $selang, $role --}}
<x-layout :title="'Bandingkan Versi — ' . $assignment->title">

    <a href="{{ route($role . '.tugas.show', $assignment) }}" class="mk-back-link">
        &larr; Kembali ke Tugas
    </a>

    <article class="mk-card as-card">
        <div class="mk-body">

            <div class="as-head">
                <span class="as-head__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3"></path><path d="M16 3h3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-3"></path><path d="M12 3v18"></path></svg>
                </span>
                <div class="as-head__text">
                    <p class="as-eyebrow">Perbandingan Versi</p>
                    <h1 class="mk-title as-title">{{ $assignment->title }}</h1>
                </div>
            </div>

            <p class="as-compare-owner">
                Pengumpulan oleh <strong>{{ $submission->student->name }}</strong>
                &middot; {{ $revisions->count() }} versi tersimpan
            </p>

            @if ($revisions->count() < 2)
                <p class="as-compare-note">
                    Belum ada yang bisa dibandingkan. Perbandingan tersedia setelah pengumpulan dilakukan minimal dua kali.
                </p>
            @else
                @include('assignments._revision_compare_form', [
                    'submission'  => $submission,
                    'revisions'   => $revisions,
                    'selectedA'   => $a?->version_number,
                    'selectedB'   => $b?->version_number,
                ])

                @if (! $bisaDibandingkan)
                    <p class="as-compare-note">
                        Pilih dua versi yang berbeda untuk dibandingkan.
                    </p>
                @else
                    <p class="as-compare-summary">
                        Selang waktu antara kedua versi: {{ $selang }}.
                        @if ($selisihUkuran)
                            Ukuran versi {{ $b->version_number }} dibanding versi {{ $a->version_number }}: {{ $selisihUkuran }}.
                        @endif
                    </p>

                    <div class="as-compare-wrap">
                        <table class="as-compare">
                            <thead>
                                <tr>
                                    <th scope="col"><span class="as-sr-only">Aspek</span></th>
                                    <th scope="col">Versi {{ $a->version_number }}</th>
                                    <th scope="col">Versi {{ $b->version_number }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th scope="row">Waktu dikumpulkan</th>
                                    <td>{{ \App\Support\FormatTanggal::panjang($a->submitted_at) }}</td>
                                    <td>{{ \App\Support\FormatTanggal::panjang($b->submitted_at) }}</td>
                                </tr>

                                <tr @class(['as-compare__diff' => $beda['status']])>
                                    <th scope="row">
                                        Status
                                        @if ($beda['status'])<span class="as-compare__tag">Berbeda</span>@endif
                                    </th>
                                    <td>{{ $a->is_late ? 'Terlambat' : 'Tepat waktu' }}</td>
                                    <td>{{ $b->is_late ? 'Terlambat' : 'Tepat waktu' }}</td>
                                </tr>

                                <tr @class(['as-compare__diff' => $beda['ukuran']])>
                                    <th scope="row">
                                        Ukuran berkas
                                        @if ($beda['ukuran'])<span class="as-compare__tag">Berbeda</span>@endif
                                    </th>
                                    <td>{{ $a->file_size_human ?? '—' }}</td>
                                    <td>{{ $b->file_size_human ?? '—' }}</td>
                                </tr>

                                <tr @class(['as-compare__diff' => $beda['nama']])>
                                    <th scope="row">
                                        Berkas
                                        @if ($beda['nama'])<span class="as-compare__tag">Berbeda</span>@endif
                                    </th>
                                    <td>
                                        <a href="{{ route('pengumpulan.revisi.unduh', [$submission, $a]) }}">{{ $a->original_name }}</a>
                                    </td>
                                    <td>
                                        <a href="{{ route('pengumpulan.revisi.unduh', [$submission, $b]) }}">{{ $b->original_name }}</a>
                                    </td>
                                </tr>

                                <tr @class(['as-compare__diff' => $beda['catatan']])>
                                    <th scope="row">
                                        Catatan
                                        @if ($beda['catatan'])<span class="as-compare__tag">Berbeda</span>@endif
                                    </th>
                                    <td>{!! filled($a->note) ? nl2br(e($a->note)) : '<em>Tanpa catatan</em>' !!}</td>
                                    <td>{!! filled($b->note) ? nl2br(e($b->note)) : '<em>Tanpa catatan</em>' !!}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif
        </div>
    </article>

</x-layout>
